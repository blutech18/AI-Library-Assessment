<?php

namespace App\Jobs;

use App\Models\Book;
use App\Models\Category;
use App\Services\GroqService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * AI #1 - Auto Book Cataloger (AC-57..AC-60).
 * Fills genre, description, published_year and a suggested publisher
 * for a book that was created with only title + author.
 */

class GenerateBookMetadata implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 10;

    public function __construct(
        public int $bookId,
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

        $book = Book::find($this->bookId);

        if (! $book) {
            return;
        }

        $book->update(['ai_status' => 'processing']);

        $system = 'You are a library cataloging assistant. Respond ONLY with a JSON object. '
            . 'Keys: genre (string), description (string, 2-3 sentences), published_year (integer), '
            . 'publisher_name (string, optional, prefer a real publisher if one is reasonably inferable), '
            . 'categories (array of 1-3 short category names). No extra text.';

        $user = "Catalog this book.\nTitle: {$book->title}\nAuthor: {$book->author}";

        $content = $groq->chat($system, $user);
        $data = $groq->decodeJson($content);

        // AC-59: malformed/empty responses are logged and gracefully skipped.
        if ($data === null) {
            Log::warning('GenerateBookMetadata: invalid AI response, skipping.', [
                'book_id' => $book->id,
            ]);
            $book->update(['ai_status' => 'failed']);

            $staff = \App\Models\User::whereIn('role', ['admin', 'librarian'])->get();
            foreach ($staff as $s) {
                $s->notify(new \App\Notifications\GenericNotification(
                    "AI Cataloger: Failed metadata generation for book: " . ($book->title ?? 'ID ' . $book->id),
                    $book->title ?? null,
                    url('/ai-cataloger'),
                    'ai_cataloger',
                ));
            }

            return;
        }

        $updates = array_filter([
            'genre' => $data['genre'] ?? null,
            'description' => $data['description'] ?? null,
            'published_year' => isset($data['published_year']) ? (int) $data['published_year'] : null,
        ], fn ($v) => $v !== null && $v !== '');

        $updates['ai_status'] = 'completed';
        $book->update($updates);

        if (! empty($data['publisher_name']) && is_string($data['publisher_name'])) {
            $publisherName = trim($data['publisher_name']);
            if ($publisherName !== '') {
                $publisher = \App\Models\Publisher::findOrCreateByName($publisherName);
                $book->update(['publisher_id' => $publisher->id]);
            }
        }

        $staff = \App\Models\User::whereIn('role', ['admin', 'librarian'])->get();
        foreach ($staff as $s) {
            $s->notify(new \App\Notifications\GenericNotification(
                "AI Cataloger: Generated metadata for '" . $book->title . "'",
                $book->title,
                url('/ai-cataloger'),
                'ai_cataloger',
            ));
        }

        // Attach suggested categories (create if missing).
        if (! empty($data['categories']) && is_array($data['categories'])) {
            $ids = [];
            foreach (array_slice($data['categories'], 0, 3) as $name) {
                if (! is_string($name) || trim($name) === '') {
                    continue;
                }
                $category = Category::firstOrCreate(
                    ['slug' => Str::slug($name)],
                    ['name' => $name]
                );
                $ids[] = $category->id;
            }
            if ($ids) {
                $book->categories()->syncWithoutDetaching($ids);
            }
        }

        app(\App\Services\BookGenreService::class)->syncGenreCategory($book);

        $book->refresh()->refreshStockStatus();
    }

    public function failed(\Throwable $e): void
    {
        Log::error('GenerateBookMetadata job failed.', [
            'book_id' => $this->bookId,
            'error' => $e->getMessage(),
        ]);

        Book::where('id', $this->bookId)->update(['ai_status' => 'failed']);

        $book = Book::find($this->bookId);
        $staff = \App\Models\User::whereIn('role', ['admin', 'librarian'])->get();
        foreach ($staff as $s) {
            $s->notify(new \App\Notifications\GenericNotification(
                "AI Cataloger: Failed metadata generation for book: " . ($book->title ?? 'ID ' . $this->bookId),
                $book->title ?? null,
                url('/ai-cataloger'),
                'ai_cataloger',
            ));
        }
    }
}
