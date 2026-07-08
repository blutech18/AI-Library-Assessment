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
 * Picks 5 books from the existing catalog based on borrow/review history and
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
        return "recommendations:v4:member:{$memberId}";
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

        $ids = $this->subjectPreferenceIdsFor($member);

        if (empty($ids)) {
            $ids = $this->recommendedIdsFor($member);
        }

        if (empty($ids)) {
            $ids = $this->genreBasedFallback($member);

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
        }

        Cache::put(self::cacheKey($this->memberId), $ids, now()->addDay());
    }

    /**
     * Prefer explicit onboarding interests before inferring from history.
     *
     * @return array<int, int>
     */
    private function subjectPreferenceIdsFor(Member $member): array
    {
        $preferredSubjectIds = $member->user
            ? $member->user->subjectPreferences()->pluck('subjects.id')
            : collect();

        if ($preferredSubjectIds->isEmpty()) {
            return [];
        }

        $knownBookIds = $member->borrows()
            ->pluck('book_id')
            ->merge($member->reviews()->pluck('book_id'))
            ->filter()
            ->unique()
            ->values();

        return Book::query()
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->whereHas('subjects', fn ($query) => $query->whereIn('subjects.id', $preferredSubjectIds))
            ->when($knownBookIds->isNotEmpty(), fn ($query) => $query->whereNotIn('id', $knownBookIds))
            ->orderByDesc('reviews_avg_rating')
            ->orderByDesc('reviews_count')
            ->latest()
            ->take(5)
            ->pluck('id')
            ->all();
    }

    /**
     * Score catalog books from genres found in borrowed and reviewed books.
     *
     * @return array<int, int>
     */
    protected function recommendedIdsFor(Member $member): array
    {
        $knownBookIds = $member->borrows()
            ->pluck('book_id')
            ->merge($member->reviews()->pluck('book_id'))
            ->filter()
            ->unique();

        $borrowGenreWeights = $member->borrows()
            ->join('books', 'borrows.book_id', '=', 'books.id')
            ->whereNotNull('books.genre')
            ->pluck('books.genre')
            ->map(fn ($genre) => str($genre)->trim()->lower()->toString())
            ->filter()
            ->countBy()
            ->map(fn ($count) => $count * 2);

        $reviewGenreWeights = $member->reviews()
            ->join('books', 'reviews.book_id', '=', 'books.id')
            ->whereNotNull('books.genre')
            ->get(['books.genre', 'reviews.rating'])
            ->groupBy(fn ($row) => str($row->genre)->trim()->lower()->toString())
            ->map(fn ($rows) => $rows->sum(fn ($row) => max(1, (int) $row->rating)));

        $genreWeights = $borrowGenreWeights->keys()
            ->merge($reviewGenreWeights->keys())
            ->unique()
            ->mapWithKeys(fn ($genre) => [
                $genre => (int) ($borrowGenreWeights[$genre] ?? 0)
                    + (int) ($reviewGenreWeights[$genre] ?? 0),
            ])
            ->sortDesc();

        if ($genreWeights->isEmpty()) {
            return [];
        }

        return Book::query()
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(TRIM(genre))'), $genreWeights->keys()->all())
            ->whereNotIn('id', $knownBookIds)
            ->orderByDesc('reviews_avg_rating')
            ->orderByDesc('reviews_count')
            ->orderByDesc('id')
            ->limit(100)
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

    /**
     * Genre-aware fallback: derive preferred genres from borrowed/reviewed books
     * and return top-rated books in those genres (extends AC-53).
     *
     * @return array<int, int>
     */
    private function genreBasedFallback(Member $member): array
    {
        $borrowGenres = $member->borrows()
            ->join('books', 'borrows.book_id', '=', 'books.id')
            ->whereNotNull('books.genre')
            ->pluck('books.genre');

        $reviewGenres = $member->reviews()
            ->join('books', 'reviews.book_id', '=', 'books.id')
            ->where('reviews.rating', '>=', 4)
            ->whereNotNull('books.genre')
            ->pluck('books.genre');

        $preferredGenres = $borrowGenres
            ->merge($reviewGenres)
            ->map(fn ($genre) => trim((string) $genre))
            ->filter()
            ->countBy()
            ->sortDesc()
            ->keys()
            ->take(5)
            ->values();

        if ($preferredGenres->isEmpty()) {
            return [];
        }

        $knownBookIds = $member->borrows()
            ->pluck('book_id')
            ->merge($member->reviews()->pluck('book_id'))
            ->filter()
            ->unique()
            ->values();

        return Book::withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->whereIn('genre', $preferredGenres)
            ->when($knownBookIds->isNotEmpty(), fn ($query) => $query->whereNotIn('id', $knownBookIds))
            ->get()
            ->filter(fn (Book $book) => (float) ($book->reviews_avg_rating ?? 0) >= 4)
            ->sortByDesc(fn (Book $book) => ((float) $book->reviews_avg_rating * 10) + min((int) $book->reviews_count * 2, 100))
            ->take(5)
            ->pluck('id')
            ->values()
            ->all();
    }
}
