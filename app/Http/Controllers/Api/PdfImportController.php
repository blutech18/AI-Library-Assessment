<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ai\ConfirmImportRequest;
use App\Http\Requests\Ai\UploadCatalogRequest;
use App\Http\Resources\ApiResponseResource;
use App\Http\Resources\PdfImportResource;
use App\Jobs\ProcessPdfCatalog;
use App\Models\Author;
use App\Models\Book;
use App\Models\Publisher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class PdfImportController extends Controller
{
    // AC-61, AC-62, AC-63: upload PDF and queue parsing/extraction
    public function upload(UploadCatalogRequest $request): JsonResponse
    {
        $hasApiKey = \App\Models\User::whereNotNull('groq_api_key')
            ->where('groq_api_key', '!=', '')
            ->where('role', \App\Models\User::ROLE_ADMIN)
            ->exists();

        if (! $hasApiKey) {
            return response()->json([
                'message' => 'Server is down.',
                'errors' => [
                    'catalog' => ['Server is down.']
                ]
            ], 422);
        }

        $importId = (string) Str::uuid();
        $uploadedFile = $request->file('catalog') ?? $request->file('file');
        $path = $uploadedFile->store('catalogs');

        Cache::put("pdf_import:{$importId}", ['status' => 'processing', 'books' => [], 'error' => null], now()->addHour());

        // AC-85: parsing + AI extraction happens in a queued job.
        ProcessPdfCatalog::dispatch($importId, $path, auth()->id());

        return (new PdfImportResource([
            'import_id' => $importId,
            'status' => 'processing',
        ]))->response()->setStatusCode(202);
    }

    // Poll for the extracted preview (AC-64)
    public function status(string $importId): JsonResource|JsonResponse
    {
        $data = Cache::get("pdf_import:{$importId}");

        if (! $data) {
            return (new ApiResponseResource(['message' => 'Import not found.']))
                ->response()
                ->setStatusCode(404);
        }

        return new PdfImportResource($data);
    }

    // AC-64, AC-65: bulk insert selected rows, skip duplicate ISBNs
    public function confirm(ConfirmImportRequest $request): JsonResponse
    {
        $imported = 0;
        $skipped = 0;

        $seenTitles = [];

        foreach ($request->input('books') as $row) {
            $isbn = $row['isbn'] ?? null;
            $title = trim($row['title']);
            $titleLower = strtolower($title);

            if ($isbn && Book::where('isbn', $isbn)->exists()) {
                $skipped++;

                continue;
            }

            if (Book::whereRaw('LOWER(title) = ?', [$titleLower])->exists()) {
                $skipped++;

                continue;
            }

            if (in_array($titleLower, $seenTitles, true)) {
                $skipped++;

                continue;
            }

            $seenTitles[] = $titleLower;

            // Resolve publisher
            $publisherId = null;
            $rawPublisher = $row['publisher'] ?? $row['publisher_name'] ?? null;
            if (is_string($rawPublisher)) {
                $cleaned = trim($rawPublisher);
                $invalid = ['n/a', 'na', 'none', 'unknown', 'not available', 'not found', ''];
                if ($cleaned !== '' && ! in_array(strtolower($cleaned), $invalid, true)) {
                    $publisherId = Publisher::findOrCreateByName($cleaned)->id;
                }
            }

            $book = Book::create([
                'title'            => $row['title'],
                'author'           => $row['author'],
                'isbn'             => $isbn,
                'genre'            => $row['genre'] ?? null,
                'description'      => $row['description'] ?? null,
                'published_year'   => $row['published_year'] ?? null,
                'total_copies'     => 1,
                'available_copies' => 1,
                'stock_status'     => Book::STATUS_AVAILABLE,
                'ai_status'        => 'completed',
                'publisher_id'     => $publisherId,
            ]);

            // Normalize author into pivot
            if (! empty($row['author'])) {
                $author = Author::findOrCreateByName($row['author']);
                $book->authors()->sync([$author->id]);
            }

            app(\App\Services\BookGenreService::class)->syncGenreCategory($book);

            foreach ((array) ($row['categories'] ?? []) as $categoryName) {
                if (! is_string($categoryName) || trim($categoryName) === '') {
                    continue;
                }

                $category = \App\Models\Category::firstOrCreate(
                    ['slug' => \Illuminate\Support\Str::slug($categoryName)],
                    ['name' => $categoryName]
                );
                $book->categories()->syncWithoutDetaching([$category->id]);
            }

            $imported++;
        }

        $request->user()->notify(new \App\Notifications\GenericNotification(
            "Imported " . $imported . " titles from Penguin supplier list",
            null,
            url('/manage/books'),
            'pdf_import',
        ));

        return (new PdfImportResource([
            'message' => 'Import complete.',
            'imported' => $imported,
            'skipped' => $skipped,
        ]))->response();
    }
}
