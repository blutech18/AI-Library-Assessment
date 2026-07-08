<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class OperationsController extends Controller
{
    public function import(): View
    {
        return view('operations.index');
    }

    public function importCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel'],
        ]);

        $path = $request->file('csv_file')->store('imports');
        $handle = fopen(Storage::path($path), 'r');

        // Normalize headers: trim whitespace and convert to lowercase
        $header = array_map(fn($h) => strtolower(trim($h)), fgetcsv($handle));
        $imported = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (empty(array_filter($row))) {
                continue;
            }

            // Pad row if it has fewer columns than headers
            $row = array_pad($row, count($header), null);
            $data = array_combine($header, $row);
            if (!is_array($data)) {
                continue;
            }

            // Normalize values: trim whitespace
            $data = array_map(fn($v) => is_string($v) ? trim($v) : $v, $data);

            // Skip rows where title is missing
            if (empty($data['title'])) {
                $skipped++;
                continue;
            }

            Book::create([
                'title'            => $data['title'],
                'author'           => $data['author'] ?? null,
                'isbn'             => $data['isbn'] ?? null,
                'genre'            => $data['genre'] ?? null,
                'description'      => $data['description'] ?? null,
                'total_copies'     => (int) ($data['total_copies'] ?? 1),
                'available_copies' => (int) ($data['total_copies'] ?? 1),
            ]);

            $imported++;
        }

        fclose($handle);

        $message = "Imported {$imported} books from CSV.";
        if ($skipped > 0) {
            $message .= " {$skipped} row(s) skipped due to missing title.";
        }

        return redirect()->route('operations.import')->with('status', $message);
    }
}
