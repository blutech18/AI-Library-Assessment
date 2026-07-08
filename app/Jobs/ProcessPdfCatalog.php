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

    public const MAX_WORDS_PER_CHUNK = 5000; // AC-62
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
            Log::info("ProcessPdfCatalog: Starting to parse PDF catalog.", [
                'import_id' => $this->importId,
                'stored_path' => $this->storedPath,
                'full_path' => $fullPath,
                'exists' => file_exists($fullPath),
                'size' => file_exists($fullPath) ? filesize($fullPath) : 0,
            ]);

            $config = new \Smalot\PdfParser\Config();
            $config->setIgnoreEncryption(true);
            $parser = new Parser([], $config);
            $pdf = $parser->parseFile($fullPath);
            $pages = array_slice($pdf->getPages(), 0, 5);
            $text = '';
            foreach ($pages as $page) {
                $text .= $page->getText() . "\n";
            }
            $text = trim($text);

            if ($text === '') {
                $extracted = $this->extractWithPdftotext($fullPath);
                if (! empty($extracted)) {
                    $text = trim($extracted);
                }
            }

            // Clean encoding to prevent malformed UTF-8 from breaking JSON serialization
            $cleanText = @iconv('UTF-8', 'UTF-8//IGNORE', $text);
            if ($cleanText !== false) {
                $text = $cleanText;
            } else {
                $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
            }

            // Drop any invalid/malformed UTF-8 characters to prevent json_encode failures on the API request payload
            $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');

            Log::info("ProcessPdfCatalog: PDF text extracted and sanitized successfully.", [
                'import_id' => $this->importId,
                'extracted_length' => strlen($text),
            ]);

            if ($text === '') {
                Log::warning("ProcessPdfCatalog: No extractable text found in PDF catalog.", [
                    'import_id' => $this->importId,
                ]);
                $this->store($cacheKey, 'failed', [], 'No extractable text found in the PDF.');

                return;
            }

            $publisherFromFirstPages = $this->findPublisherInFirstPages($text);
            $allChunks = $this->chunkByWords($text, self::MAX_WORDS_PER_CHUNK);
            $chunks = array_slice($allChunks, 0, 1);
            $totalChunks = count($chunks);
            Log::info("ProcessPdfCatalog: Chunked extracted text.", [
                'import_id' => $this->importId,
                'total_chunks' => $totalChunks,
            ]);
            $books = [];

            $this->store($cacheKey, 'processing', [], null, 0, $totalChunks);

            $system = 'You extract book records from supplier catalog text. '
                . 'Respond ONLY with JSON: {"books":[{"title":string,"author":string,'
                . '"isbn":string|null,"genre":string|null,"description":string|null,'
                . '"published_year":integer|null,"publisher":string|null,"publisher_name":string|null,"categories":array|null}]}. '
                . 'For publisher and publisher_name, extract the exact publisher/imprint if the text states Publisher, Published by, Publishing House, Imprint, or Press; use null only if no publisher is present. '
                . 'Include every distinct book you can find. No commentary.';

            foreach ($chunks as $index => $chunk) {
                Log::info("ProcessPdfCatalog: Processing chunk.", [
                    'import_id' => $this->importId,
                    'chunk_index' => $index + 1,
                    'chunk_word_count' => count(preg_split('/\s+/', $chunk, -1, PREG_SPLIT_NO_EMPTY)),
                ]);

                $content = $groq->chat($system, "Catalog text:\n" . $chunk);
                $data = $groq->decodeJson($content);

                if ($data === null) {
                    Log::warning('ProcessPdfCatalog: Invalid AI chunk response, skipping chunk.', [
                        'import_id' => $this->importId,
                        'chunk_index' => $index + 1,
                        'content_preview' => $content ? substr($content, 0, 500) : 'null',
                    ]);

                    $this->store($cacheKey, 'processing', [], null, $index + 1, $totalChunks);
                    continue;
                }

                $rows = $data['books'] ?? (array_is_list($data) ? $data : []);
                Log::info("ProcessPdfCatalog: Extracted books from chunk.", [
                    'import_id' => $this->importId,
                    'chunk_index' => $index + 1,
                    'books_extracted_count' => count($rows),
                ]);

                foreach ($rows as $row) {
                    if (! empty($row['title']) && ! empty($row['author'])) {
                        $rawPublisher = $row['publisher'] ?? $row['publisher_name'] ?? null;
                        $publisherName = $this->cleanPublisherName(is_scalar($rawPublisher) ? (string) $rawPublisher : null);

                        if ($publisherName === null) {
                            $publisherName = $this->inferPublisherFromText($text, (string) $row['title'])
                                ?? $publisherFromFirstPages;
                        }

                        $books[] = [
                            'title'          => (string) $row['title'],
                            'author'         => (string) $row['author'],
                            'isbn'           => $row['isbn'] ?? null,
                            'genre'          => $row['genre'] ?? null,
                            'description'    => $row['description'] ?? null,
                            'published_year' => isset($row['published_year']) ? (int) $row['published_year'] : null,
                            'publisher'      => $publisherName,
                            'publisher_name' => $publisherName,
                            'categories'     => is_array($row['categories'] ?? null) ? $row['categories'] : [],
                        ];
                    }
                }

                $this->store($cacheKey, 'processing', [], null, $index + 1, $totalChunks);
            }

            $deduped = $this->dedupe($books);
            Log::info("ProcessPdfCatalog: Finished processing.", [
                'import_id' => $this->importId,
                'total_extracted' => count($books),
                'total_deduped' => count($deduped),
            ]);

            $this->store($cacheKey, 'completed', $deduped);
        } catch (\Throwable $e) {
            Log::error('ProcessPdfCatalog failed.', [
                'import_id' => $this->importId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            $this->store($cacheKey, 'failed', [], 'Failed to process the PDF catalog.');
        } finally {
            if (Storage::disk('local')->exists($this->storedPath)) {
                Storage::disk('local')->delete($this->storedPath);
            }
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

    protected function cleanPublisherName(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $cleaned = trim(preg_replace('/\s+/', ' ', $value) ?? '');
        $cleaned = preg_replace('/\s+(?:isbn|genre|description|published(?:_year)?|year|author|title)\b.*$/i', '', $cleaned) ?? $cleaned;
        $cleaned = trim($cleaned, " \t\n\r\0\x0B:-|,.;");

        $invalid = ['n/a', 'na', 'none', 'unknown', 'not available', 'not found', ''];
        if (in_array(strtolower($cleaned), $invalid, true)) {
            return null;
        }

        if (strlen($cleaned) < 2 || strlen($cleaned) > 120) {
            return null;
        }

        return $cleaned;
    }

    protected function inferPublisherFromText(string $text, string $title): ?string
    {
        $linePublisher = $this->findPublisherInFirstPages($text);
        if ($linePublisher !== null) {
            return $linePublisher;
        }

        $normalizedText = preg_replace('/\s+/', ' ', $text) ?? $text;
        $title = trim(preg_replace('/\s+/', ' ', $title) ?? $title);
        $window = $normalizedText;

        if ($title !== '') {
            $position = stripos($normalizedText, $title);
            if ($position !== false) {
                $start = max(0, $position - 300);
                $window = substr($normalizedText, $start, 1000);
            }
        }

        $patterns = [
            '/\b(?:publisher|publisher name|published by|publishing house|imprint)\s*[:\-]?\s*([A-Z0-9][A-Za-z0-9&.,\'() \-]{1,120}?)(?=\s+(?:isbn|genre|description|published(?:_year)?|year|author|title)\b|$)/i',
            '/\b([A-Z0-9][A-Za-z0-9&.,\'() \-]{1,80}\s+(?:Press|Publishing|Publishers|Books))\b/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $window, $matches)) {
                $publisher = $this->cleanPublisherName($matches[1] ?? null);
                if ($publisher !== null) {
                    return $publisher;
                }
            }
        }

        return null;
    }

    protected function findPublisherInFirstPages(string $text): ?string
    {
        $lines = preg_split('/\R+/', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($lines as $index => $line) {
            $line = trim(preg_replace('/\s+/', ' ', $line) ?? '');
            if ($line === '' || ! preg_match('/\b(publisher|publishing|published by|imprint|press)\b/i', $line)) {
                continue;
            }

            $publisher = $this->publisherFromLine($line);
            if ($publisher !== null) {
                return $publisher;
            }

            $nextLine = trim(preg_replace('/\s+/', ' ', $lines[$index + 1] ?? '') ?? '');
            $publisher = $this->cleanPublisherName($nextLine);
            if ($publisher !== null && ! preg_match('/\b(isbn|copyright|all rights reserved|printed in)\b/i', $publisher)) {
                return $publisher;
            }
        }

        $normalizedText = preg_replace('/\s+/', ' ', $text) ?? $text;
        $patterns = [
            '/\b(?:publisher|publisher name|published by|publishing house|imprint)\s*[:\-]?\s*([A-Z0-9][A-Za-z0-9&.,\'() \-]{1,120}?)(?=\s+(?:isbn|copyright|all rights reserved|printed in|first published|edition|year|author|title)\b|$)/i',
            '/\b([A-Z0-9][A-Za-z0-9&.,\'() \-]{1,80}\s+(?:Press|Publishing|Publishers|Books))\b/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $normalizedText, $matches)) {
                $publisher = $this->cleanPublisherName($matches[1] ?? null);
                if ($publisher !== null) {
                    return $publisher;
                }
            }
        }

        return null;
    }

    protected function publisherFromLine(string $line): ?string
    {
        $patterns = [
            '/\b(?:publisher|publisher name|published by|publishing house|imprint)\s*[:\-]?\s*(.+)$/i',
            '/^(.+?\b(?:Press|Publishing|Publishers|Books))\b/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $line, $matches)) {
                $publisher = $this->cleanPublisherName($matches[1] ?? null);
                if ($publisher !== null) {
                    return $publisher;
                }
            }
        }

        return null;
    }

    protected function dedupe(array $books): array
    {
        $seen = [];
        $result = [];

        foreach ($books as $book) {
            $key = strtolower(trim($book['title']));
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $result[] = $book;
        }

        return $result;
    }

    protected function store(
        string $key,
        string $status,
        array $books = [],
        ?string $error = null,
        ?int $processed = null,
        ?int $total = null
    ): void {
        $data = [
            'status' => $status,
            'books' => $books,
            'error' => $error,
        ];

        if ($processed !== null) {
            $data['processed'] = $processed;
        }

        if ($total !== null) {
            $data['total'] = $total;
        }

        Cache::put($key, $data, now()->addHour());
    }

    protected function extractWithPdftotext(string $filePath): ?string
    {
        try {
            $tempTxtPath = tempnam(sys_get_temp_dir(), 'pdf_txt_');
            
            $process = new \Symfony\Component\Process\Process(['pdftotext', '-f', '1', '-l', '5', $filePath, $tempTxtPath]);
            $process->run();
            
            if ($process->isSuccessful() && file_exists($tempTxtPath)) {
                $text = file_get_contents($tempTxtPath);
                @unlink($tempTxtPath);
                return $text;
            }
            
            if (file_exists($tempTxtPath)) {
                @unlink($tempTxtPath);
            }
        } catch (\Throwable $e) {
            Log::warning('pdftotext extraction failed.', ['error' => $e->getMessage()]);
        }
        
        return null;
    }
}
