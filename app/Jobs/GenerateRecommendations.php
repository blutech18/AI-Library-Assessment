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
        return "recommendations:v2:member:{$memberId}";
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

        $ids = $this->recommendedIdsFor($member);

        if (empty($ids)) {
            $ids = Book::withAvg('reviews', 'rating')
                ->withCount('reviews')
                ->orderByDesc('reviews_avg_rating')
                ->orderByDesc('reviews_count')
                ->latest()
                ->take(5)
                ->pluck('id')
                ->all();
        }

        Cache::put(self::cacheKey($this->memberId), $ids, now()->addDay());
    }

    /**
     * Score catalog books from genres found in borrowed books and 4+ star reviews.
     *
     * @return array<int, int>
     */
    protected function recommendedIdsFor(Member $member): array
    {
        $borrowedBookIds = $member->borrows()->pluck('book_id')->filter()->unique();

        $borrowGenreWeights = $member->borrows()
            ->join('books', 'borrows.book_id', '=', 'books.id')
            ->whereNotNull('books.genre')
            ->pluck('books.genre')
            ->map(fn ($genre) => str($genre)->trim()->lower()->toString())
            ->filter()
            ->countBy();

        $reviewGenreWeights = $member->reviews()
            ->join('books', 'reviews.book_id', '=', 'books.id')
            ->whereNotNull('books.genre')
            ->where('reviews.rating', '>=', 4)
            ->get(['books.genre', 'reviews.rating'])
            ->groupBy(fn ($row) => str($row->genre)->trim()->lower()->toString())
            ->map(fn ($rows) => $rows->sum('rating'));

        $genreWeights = $borrowGenreWeights
            ->merge($reviewGenreWeights)
            ->map(fn ($weight, $genre) => ((int) ($borrowGenreWeights[$genre] ?? 0) * 2) + (int) ($reviewGenreWeights[$genre] ?? 0))
            ->sortDesc();

        if ($genreWeights->isEmpty()) {
            return [];
        }

        return Book::query()
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(TRIM(genre))'), $genreWeights->keys()->all())
            ->whereNotIn('id', $borrowedBookIds)
            ->get()
            ->map(function (Book $book) use ($genreWeights) {
                $rating = (float) ($book->reviews_avg_rating ?? 0);
                $ratingBonus = $rating >= 4 ? $rating * 3 : $rating;
                $reviewCountBonus = min((int) $book->reviews_count, 10) / 2;

                return [
                    'id' => $book->id,
                    'score' => ((int) ($genreWeights[str($book->genre)->trim()->lower()->toString()] ?? 0) * 10)
                        + $ratingBonus
                        + $reviewCountBonus
                        + $book->created_at->timestamp / 1000000000,
                ];
            })
            ->sortByDesc('score')
            ->pluck('id')
            ->take(5)
            ->values()
            ->all();
    }
}
