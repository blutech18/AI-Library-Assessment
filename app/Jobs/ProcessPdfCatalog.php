<?php

namespace App\Jobs;

use App\Services\GroqService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;

/**
 * AI #2 - PDF Book Catalog Ingestion (AC-61..AC-65).
 * Parses an uploaded supplier PDF, chunks the text, asks Groq to extract
 * a structured list of books, and caches the preview for confirmation.
 */
class ProcessPdfCatalog implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const MAX_WORDS_PER_CHUNK = 3000; // AC-62
    public int $tries = 2;
    public int $timeout = 180;

    public function __construct(
        public string $importId,
        public string $storedPath,
        public ?int $userId = null
    ) {
    }

    public function handle(GroqService $groq): void
    {
        if ($this->userId) {
            $user = \App\Models\User::find($this->userId);
            if ($user) {
                $groq->setUserContext($user);
            }
        }

        $cacheKey = "pdf_import:{$this->importId}";

        try {
            $fullPath = Storage::disk('local')->path($this->storedPath);
            $parser = new Parser();
            $pdf = $parser->parseFile($fullPath);
            $text = trim($pdf->getText());

            if ($text === '') {
                $this->store($cacheKey, 'failed', [], 'No extractable text found in the PDF.');

                return;
            }

            $chunks = $this->chunkByWords($text, self::MAX_WORDS_PER_CHUNK);
            $books = [];

            $system = 'You extract book records from supplier catalog text. '
                . 'Respond ONLY with JSON: {"books":[{"title":string,"author":string,'
                . '"isbn":string|null,"genre":string|null,"description":string|null,'
                . '"published_year":integer|null,"categories":array|null}]}. '
                . 'Include every distinct book you can find. No commentary.';

            foreach ($chunks as $chunk) {
                $content = $groq->chat($system, "Catalog text:\n" . $chunk);
                $data = $groq->decodeJson($content);

                if ($data === null) {
                    Log::warning('ProcessPdfCatalog: invalid AI chunk response, skipping chunk.', [
                        'import_id' => $this->importId,
                    ]);

                    continue;
                }

                $rows = $data['books'] ?? (array_is_list($data) ? $data : []);
                foreach ($rows as $row) {
                    if (! empty($row['title']) && ! empty($row['author'])) {
                        $books[] = [
                            'title' => (string) $row['title'],
                            'author' => (string) $row['author'],
                            'isbn' => $row['isbn'] ?? null,
                            'genre' => $row['genre'] ?? null,
                            'description' => $row['description'] ?? null,
                            'published_year' => isset($row['published_year']) ? (int) $row['published_year'] : null,
                            'categories' => is_array($row['categories'] ?? null) ? $row['categories'] : [],
                        ];
                    }
                }
            }

            $this->store($cacheKey, 'completed', $this->dedupe($books));
        } catch (\Throwable $e) {
            Log::error('ProcessPdfCatalog failed.', [
                'import_id' => $this->importId,
                'error' => $e->getMessage(),
            ]);
            $this->store($cacheKey, 'failed', [], 'Failed to process the PDF catalog.');
        } finally {
            Storage::disk('local')->delete($this->storedPath);
        }
    }

    /**
     * Split text into chunks of at most $maxWords words (AC-62).
     *
     * @return array<int, string>
     */
    protected function chunkByWords(string $text, int $maxWords): array
    {
        $words = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);

        if (count($words) <= $maxWords) {
            return [implode(' ', $words)];
        }

        $chunks = [];
        foreach (array_chunk($words, $maxWords) as $group) {
            $chunks[] = implode(' ', $group);
        }

        return $chunks;
    }

    protected function dedupe(array $books): array
    {
        $seen = [];
        $result = [];

        foreach ($books as $book) {
            $key = $book['isbn'] ?: strtolower($book['title'] . '|' . $book['author']);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $result[] = $book;
        }

        return $result;
    }

    protected function store(string $key, string $status, array $books, ?string $error = null): void
    {
        Cache::put($key, [
            'status' => $status,
            'books' => $books,
            'error' => $error,
        ], now()->addHour());
    }
}
