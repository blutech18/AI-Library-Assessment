<?php

namespace App\Jobs;

use App\Models\Book;
use App\Models\Member;
use App\Services\GroqService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

/**
 * AI #3 - Personalised Recommender (bonus, AC-66/AC-67).
 * Picks 5 books from the existing catalog based on borrow history and
 * caches the result per member for 24 hours.
 */
class GenerateRecommendations implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $memberId)
    {
    }

    public static function cacheKey(int $memberId): string
    {
        return "recommendations:member:{$memberId}";
    }

    public function handle(GroqService $groq): void
    {
        $member = Member::find($this->memberId);

        if (! $member) {
            return;
        }

        if ($member->user) {
            $groq->setUserContext($member->user);
        }

        $history = $member->borrows()->with('book')->latest()->take(10)->get()
            ->map(fn ($b) => $b->book?->title . ' by ' . $b->book?->author)
            ->filter()
            ->implode('; ');

        $catalog = Book::query()
            ->select('id', 'title', 'author', 'genre')
            ->get()
            ->map(fn ($b) => "#{$b->id}: {$b->title} by {$b->author} ({$b->genre})")
            ->implode("\n");

        $system = 'You are a book recommender. From the provided catalog, choose 5 book IDs '
            . 'the member is most likely to enjoy. Respond ONLY as JSON: {"ids":[int,int,...]}.';

        $user = "Borrow history: " . ($history ?: 'none') . "\n\nCatalog:\n" . $catalog;

        $data = $groq->decodeJson($groq->chat($system, $user));
        $ids = array_slice(array_filter((array) ($data['ids'] ?? []), 'is_numeric'), 0, 5);

        if (empty($ids)) {
            // Fallback: top-rated / newest books so the page is never empty.
            $ids = Book::latest()->take(5)->pluck('id')->all();
        }

        Cache::put(self::cacheKey($this->memberId), $ids, now()->addDay());
    }
}
