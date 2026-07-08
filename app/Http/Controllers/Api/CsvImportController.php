<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Author;
use App\Models\Book;
use App\Models\Publisher;
use App\Notifications\GenericNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CsvImportController extends Controller
{
    /**
     * POST /api/csv/preview
     * Parse the uploaded CSV and return rows with duplicate flags.
     * Does NOT write to the database.
     */
    public function preview(Request $request): JsonResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel'],
        ]);

        $path   = $request->file('csv_file')->store('imports');
        $handle = fopen(Storage::path($path), 'r');

        // Normalize headers
        $rawHeader = fgetcsv($handle);
        if (! $rawHeader) {
            fclose($handle);
            Storage::delete($path);
            return response()->json(['message' => 'The CSV file appears to be empty or has no header row.'], 422);
        }

        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $rawHeader);

        $rows  = [];
        $seenTitlesInFile = [];

        while (($raw = fgetcsv($handle)) !== false) {
            if (empty(array_filter($raw))) {
                continue;
            }

            $raw  = array_pad($raw, count($header), null);
            $data = array_combine($header, $raw);
            if (! is_array($data)) {
                continue;
            }

            $data = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $data);

            $title = $data['title'] ?? '';
            if ($title === '') {
                continue; // silently skip titleless rows
            }

            $isbn       = $data['isbn'] ?? null;
            $titleLower = strtolower($title);

            // --- Duplicate detection ---
            $dupReason = null;

            if ($isbn && Book::where('isbn', $isbn)->exists()) {
                $dupReason = 'ISBN already in catalog';
            } elseif (Book::whereRaw('LOWER(title) = ?', [$titleLower])->exists()) {
                $dupReason = 'Title already in catalog';
            } elseif (in_array($titleLower, $seenTitlesInFile, true)) {
                $dupReason = 'Duplicate within file';
            }

            $seenTitlesInFile[] = $titleLower;

            $rows[] = [
                'title'        => $title,
                'author'       => $data['author']       ?? null,
                'isbn'         => $isbn,
                'genre'        => $data['genre']        ?? null,
                'description'  => $data['description']  ?? null,
                'total_copies' => (int) ($data['total_copies'] ?? 1),
                'duplicate'    => $dupReason,
                // pre-selected only if NOT a duplicate
                '_selected'    => $dupReason === null,
            ];
        }

        fclose($handle);
        Storage::delete($path);

        if (empty($rows)) {
            return response()->json(['message' => 'No valid book rows were found in the CSV.'], 422);
        }

        return response()->json(['rows' => $rows]);
    }

    /**
     * POST /api/csv/confirm
     * Bulk-insert the rows chosen by the user. Skips any that are still
     * duplicates at commit time (race-condition safety).
     */
    public function confirm(Request $request): JsonResponse
    {
        $request->validate([
            'books'               => ['required', 'array', 'min:1'],
            'books.*.title'       => ['required', 'string'],
            'books.*.author'      => ['nullable', 'string'],
            'books.*.isbn'        => ['nullable', 'string'],
            'books.*.genre'       => ['nullable', 'string'],
            'books.*.description' => ['nullable', 'string'],
            'books.*.total_copies'=> ['nullable', 'integer', 'min:1'],
        ]);

        $imported       = 0;
        $skipped        = 0;
        $seenTitles     = [];

        foreach ($request->input('books') as $row) {
            $isbn       = $row['isbn'] ?? null;
            $title      = trim($row['title']);
            $titleLower = strtolower($title);

            // Race-condition duplicate guard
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

            $copies = max(1, (int) ($row['total_copies'] ?? 1));

            $book = Book::create([
                'title'            => $title,
                'author'           => $row['author']      ?? null,
                'isbn'             => $isbn ?: null,
                'genre'            => $row['genre']       ?? null,
                'description'      => $row['description'] ?? null,
                'total_copies'     => $copies,
                'available_copies' => $copies,
                'stock_status'     => Book::STATUS_AVAILABLE,
            ]);

            // Normalise author into pivot table
            if (! empty($row['author'])) {
                $author = Author::findOrCreateByName($row['author']);
                $book->authors()->sync([$author->id]);
            }

            // Sync genre → category
            app(\App\Services\BookGenreService::class)->syncGenreCategory($book);

            $imported++;
        }

        // Notify the acting user
        $user = $request->user();
        if ($user) {
            $user->notify(new GenericNotification(
                "Imported {$imported} title(s) via CSV import",
                null,
                url('/manage/books'),
                'csv_import',
            ));
        }

        return response()->json([
            'message'  => 'Import complete.',
            'imported' => $imported,
            'skipped'  => $skipped,
        ]);
    }
}
