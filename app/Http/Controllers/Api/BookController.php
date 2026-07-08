<?php

namespace App\Http\Controllers\Api;

use App\Events\BookCreated;
use App\Jobs\GenerateBookMetadataPreview;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use App\Http\Controllers\Controller;
use App\Http\Requests\Book\DeleteBookRequest;
use App\Http\Requests\Book\GenerateBookMetadataRequest;
use App\Http\Requests\Book\RetryBookMetadataRequest;
use App\Http\Requests\Book\StoreBookRequest;
use App\Http\Requests\Book\UpdateBookRequest;
use App\Http\Resources\ApiResponseResource;
use App\Http\Resources\BookMetadataResource;
use App\Http\Resources\BookResource;
use App\Models\Author;
use App\Models\Book;
use App\Models\Publisher;
use App\Services\ExternalBookMetadataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class BookController extends Controller
{
    // AC-11, AC-15, AC-16, AC-28
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Book::class);

        $books = Book::query()
            ->with(['categories', 'subjects'])
            ->search($request->query('search'))
            ->inCategory($request->query('category'))
            ->inSubject($request->query('subject'))
            ->availableOnly($request->query('available'))
            ->stockStatus($request->query('stock_status'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return BookResource::collection($books);
    }

    // AC-08, AC-09, AC-10, AC-57
    public function store(StoreBookRequest $request): JsonResponse
    {
        $data = $request->safe()->except(['cover_image', 'cover_url', 'categories', 'subjects']);

        // If only title + author given, mark for AI cataloging (AC-57).
        $aiNeeded = empty($data['genre']) && empty($data['description']) && empty($data['published_year']);
        
        $hasApiKey = \App\Models\User::whereNotNull('groq_api_key')
            ->where('groq_api_key', '!=', '')
            ->where('role', \App\Models\User::ROLE_ADMIN)
            ->exists();

        if ($aiNeeded && ! $hasApiKey) {
            return response()->json([
                'message' => 'Server is down.',
                'errors' => [
                    'title' => ['Server is down.']
                ]
            ], 422);
        }

        $data['ai_status'] = $aiNeeded ? 'pending' : 'completed';
 
        $total = (int) ($data['total_copies'] ?? 0);
        $data['total_copies'] = $total;
        $data['available_copies'] = $total;
 
        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')->store('covers', 'public');
        } elseif ($request->filled('cover_url')) {
            $data['cover_image'] = $this->storeRemoteCover($request->input('cover_url'));
        }
 
        $book = Book::create($data);
 
        if ($request->filled('categories')) {
            $book->categories()->sync($request->input('categories'));
        }

        if ($request->filled('subjects')) {
            $book->subjects()->sync($request->input('subjects'));
        }

        // Sync normalized authors from author_ids or derive from plain author string
        if ($request->filled('author_ids')) {
            $book->authors()->sync($request->input('author_ids'));
        } elseif ($request->filled('author')) {
            $author = Author::findOrCreateByName($request->input('author'));
            $book->authors()->sync([$author->id]);
        }

        // Set publisher
        if ($request->filled('publisher_name') && $request->input('publisher_name') !== 'N/A') {
            $publisher = Publisher::findOrCreateByName($request->input('publisher_name'));
            $book->update(['publisher_id' => $publisher->id]);
        } elseif ($request->filled('publisher_id')) {
            $book->update(['publisher_id' => $request->input('publisher_id')]);
        } elseif ($request->input('publisher_name') === 'N/A') {
            $book->update(['publisher_id' => null]);
        }
 
        app(\App\Services\BookGenreService::class)->syncGenreCategory($book);
 
        $book->refreshStockStatus();
 
        // AC-58: dispatch AI cataloger via event, never synchronously.
        if ($aiNeeded) {
            event(new BookCreated($book));
        }
 
        return (new BookResource($book->load(['categories', 'subjects', 'authors', 'publisher'])))
            ->response()
            ->setStatusCode(201);
    }
 
    // AC-12
    public function show(Book $book): BookResource
    {
        $this->authorize('view', $book);
 
        return new BookResource($book->load(['categories', 'subjects', 'reviews.member.user']));
    }
 
    // AC-13
    public function update(UpdateBookRequest $request, Book $book): BookResource|JsonResponse
    {
        $data = $request->safe()->except(['cover_image', 'cover_url', 'categories', 'subjects']);
 
        // Check if AI Auto-Fill was requested on update (metadata fields are all passed and empty/null)
        $aiNeeded = $request->has(['genre', 'description', 'published_year']) &&
                    empty($request->input('genre')) &&
                    empty($request->input('description')) &&
                    empty($request->input('published_year'));
 
        $hasApiKey = \App\Models\User::whereNotNull('groq_api_key')
            ->where('groq_api_key', '!=', '')
            ->where('role', \App\Models\User::ROLE_ADMIN)
            ->exists();

        if ($aiNeeded && ! $hasApiKey) {
            return response()->json([
                'message' => 'Server is down.',
                'errors' => [
                    'genre' => ['Server is down.']
                ]
            ], 422);
        }

        if ($aiNeeded) {
            $data['ai_status'] = 'pending';
            $data['genre'] = null;
            $data['description'] = null;
            $data['published_year'] = null;
        }
 
        if (array_key_exists('total_copies', $data)) {
            $delta = (int) $data['total_copies'] - $book->total_copies;
            $data['available_copies'] = max(0, $book->available_copies + $delta);
        }
 
        if ($request->hasFile('cover_image')) {
            if ($book->cover_image) {
                Storage::disk('public')->delete($book->cover_image);
            }
            $data['cover_image'] = $request->file('cover_image')->store('covers', 'public');
        } elseif ($request->filled('cover_url')) {
            if ($book->cover_image) {
                Storage::disk('public')->delete($book->cover_image);
            }
            $data['cover_image'] = $this->storeRemoteCover($request->input('cover_url'));
        }
 
        $book->update($data);
 
        if ($request->has('categories')) {
            $book->categories()->sync($request->input('categories', []));
        }

        if ($request->has('subjects')) {
            $book->subjects()->sync($request->input('subjects', []));
        }

        // Sync normalized authors
        if ($request->filled('author_ids')) {
            $book->authors()->sync($request->input('author_ids'));
        } elseif ($request->has('author') && $request->filled('author')) {
            $author = Author::findOrCreateByName($request->input('author'));
            $book->authors()->sync([$author->id]);
        }

        // Update publisher
        if ($request->filled('publisher_name') && $request->input('publisher_name') !== 'N/A') {
            $publisher = Publisher::findOrCreateByName($request->input('publisher_name'));
            $book->update(['publisher_id' => $publisher->id]);
        } elseif ($request->has('publisher_id')) {
            $book->update(['publisher_id' => $request->input('publisher_id') ?: null]);
        } elseif ($request->input('publisher_name') === 'N/A') {
            $book->update(['publisher_id' => null]);
        }
 
        app(\App\Services\BookGenreService::class)->syncGenreCategory($book);
 
        $book->refresh()->refreshStockStatus();
 
        if ($aiNeeded) {
            \App\Jobs\GenerateBookMetadata::dispatch($book->id, auth()->id());
        }
 
        return new BookResource($book->load(['categories', 'subjects', 'authors', 'publisher']));
    }
 
    // AC-14
    public function destroy(DeleteBookRequest $request, Book $book): JsonResponse|Response
    {
        if (!\Illuminate\Support\Facades\Hash::check($request->input('password'), auth()->user()->getAuthPassword())) {
            return (new ApiResponseResource([
                'message' => 'The password you entered is incorrect. Action aborted.'
            ]))->response()->setStatusCode(422);
        }
 
        if ($book->cover_image) {
            Storage::disk('public')->delete($book->cover_image);
        }
 
        $book->delete(); // borrows/reservations cascade via FK
 
        return response()->noContent();
    }
 
    /**
     * Retry AI cataloging for a failed book.
     */
    public function aiRetry(RetryBookMetadataRequest $request, Book $book): JsonResource|JsonResponse
    {
        $hasApiKey = \App\Models\User::whereNotNull('groq_api_key')
            ->where('groq_api_key', '!=', '')
            ->where('role', \App\Models\User::ROLE_ADMIN)
            ->exists();

        if (! $hasApiKey) {
            return response()->json([
                'message' => 'Server is down.'
            ], 422);
        }

        $book->update(['ai_status' => 'pending']);
 
        \App\Jobs\GenerateBookMetadata::dispatch($book->id, auth()->id());
 
        return new ApiResponseResource(['success' => true]);
    }
 
    /**
     * Queue book metadata generation for form pre-filling.
     */
    public function metadataLookup(GenerateBookMetadataRequest $request, ExternalBookMetadataService $metadata): JsonResource|JsonResponse
    {
        $result = $metadata->lookup(
            $request->input('title'),
            $request->input('author'),
            $request->input('isbn')
        );

        if (! $result) {
            return (new ApiResponseResource(['message' => 'No public metadata found for this book.']))
                ->response()
                ->setStatusCode(404);
        }

        return new BookMetadataResource($result);
    }

    public function aiGenerate(GenerateBookMetadataRequest $request, ExternalBookMetadataService $metadata): JsonResource|JsonResponse
    {
        $hasApiKey = \App\Models\User::whereNotNull('groq_api_key')
            ->where('groq_api_key', '!=', '')
            ->where('role', \App\Models\User::ROLE_ADMIN)
            ->exists();

        $external = $metadata->lookup(
            $request->input('title'),
            $request->input('author'),
            $request->input('isbn')
        );

        if (! $hasApiKey) {
            if ($external) {
                return new BookMetadataResource($external);
            }

            return response()->json([
                'message' => 'No public metadata found for this book.'
            ], 404);
        }

        $title = $request->input('title');
        $author = $request->input('author');
 
        $cacheKey = (string) Str::uuid();
        GenerateBookMetadataPreview::dispatch($title, $author, $cacheKey);

        $result = Cache::pull($cacheKey);
        $elapsed = 0;
        while ($result === null && $elapsed < 15) {
            usleep(250_000);
            $elapsed += 0.25;
            $result = Cache::pull($cacheKey);
        }

        if ($result === null) {
            if ($external) {
                return new BookMetadataResource($external);
            }

            return (new ApiResponseResource(['message' => 'Server is down.']))
                ->response()
                ->setStatusCode(422);
        }

        if ($external) {
            $result = array_merge($external, array_filter($result, fn ($value) => $value !== null && $value !== '' && $value !== []));
        }

        return new BookMetadataResource($result);
    }

    private function storeRemoteCover(string $url): ?string
    {
        try {
            $host = parse_url($url, PHP_URL_HOST);
            if (! in_array($host, ['covers.openlibrary.org', 'upload.wikimedia.org'], true)) {
                return null;
            }

            $response = Http::timeout(10)->get($url);

            if (! $response->successful()) {
                return null;
            }

            $contentType = strtolower((string) $response->header('Content-Type'));
            if (! str_starts_with($contentType, 'image/')) {
                return null;
            }

            $extension = match (true) {
                str_contains($contentType, 'png') => 'png',
                str_contains($contentType, 'webp') => 'webp',
                default => 'jpg',
            };

            $path = 'covers/' . Str::uuid() . '.' . $extension;
            Storage::disk('public')->put($path, $response->body());

            return $path;
        } catch (\Throwable) {
            return null;
        }
    }
}
