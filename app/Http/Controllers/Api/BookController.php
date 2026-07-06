<?php

namespace App\Http\Controllers\Api;

use App\Events\BookCreated;
use App\Http\Controllers\Controller;
use App\Http\Requests\Book\DeleteBookRequest;
use App\Http\Requests\Book\GenerateBookMetadataRequest;
use App\Http\Requests\Book\RetryBookMetadataRequest;
use App\Http\Requests\Book\StoreBookRequest;
use App\Http\Requests\Book\UpdateBookRequest;
use App\Http\Resources\ApiResponseResource;
use App\Http\Resources\BookMetadataResource;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class BookController extends Controller
{
    // AC-11, AC-15, AC-16, AC-28
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Book::class);

        $books = Book::query()
            ->with('categories')
            ->search($request->query('search'))
            ->inCategory($request->query('category'))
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
        $data = $request->safe()->except(['cover_image', 'categories']);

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
        }
 
        $book = Book::create($data);
 
        if ($request->filled('categories')) {
            $book->categories()->sync($request->input('categories'));
        }
 
        app(\App\Services\BookGenreService::class)->syncGenreCategory($book);
 
        $book->refreshStockStatus();
 
        // AC-58: dispatch AI cataloger via event, never synchronously.
        if ($aiNeeded) {
            event(new BookCreated($book));
        }
 
        return (new BookResource($book->load('categories')))
            ->response()
            ->setStatusCode(201);
    }
 
    // AC-12
    public function show(Book $book): BookResource
    {
        $this->authorize('view', $book);
 
        return new BookResource($book->load(['categories', 'reviews.member.user']));
    }
 
    // AC-13
    public function update(UpdateBookRequest $request, Book $book): BookResource|JsonResponse
    {
        $data = $request->safe()->except(['cover_image', 'categories']);
 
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
        }
 
        $book->update($data);
 
        if ($request->has('categories')) {
            $book->categories()->sync($request->input('categories', []));
        }
 
        app(\App\Services\BookGenreService::class)->syncGenreCategory($book);
 
        $book->refresh()->refreshStockStatus();
 
        if ($aiNeeded) {
            \App\Jobs\GenerateBookMetadata::dispatch($book->id, auth()->id());
        }
 
        return new BookResource($book->load('categories'));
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
     * Synchronously generate book metadata for form pre-filling.
     */
    public function aiGenerate(GenerateBookMetadataRequest $request): JsonResource|JsonResponse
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

        $title = $request->input('title');
        $author = $request->input('author');
 
        $system = 'You are a library cataloging assistant. Respond ONLY with a JSON object. '
            . 'Keys: genre (string), description (string, 2-3 sentences), published_year (integer), '
            . 'categories (array of 1-3 short category names). No extra text.';
 
        $user = "Catalog this book.\nTitle: {$title}\nAuthor: {$author}";
 
        try {
            $groq = app(\App\Services\GroqService::class);
            $content = $groq->chat($system, $user);
            $data = $groq->decodeJson($content);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Server is down.'
            ], 422);
        }

        if ($data === null) {
            return (new ApiResponseResource(['message' => 'Server is down.']))
                ->response()
                ->setStatusCode(422);
        }

        // Match category suggested names to existing categories in the DB
        $categoryIds = [];
        if (! empty($data['categories']) && is_array($data['categories'])) {
            foreach ($data['categories'] as $name) {
                if (is_string($name) && trim($name) !== '') {
                    $slug = \Illuminate\Support\Str::slug($name);
                    $existing = \App\Models\Category::where('slug', $slug)->first();
                    if ($existing) {
                        $categoryIds[] = $existing->id;
                    }
                }
            }
        }
        $data['category_ids'] = $categoryIds;

        return new BookMetadataResource($data);
    }
}
