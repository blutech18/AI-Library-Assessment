<?php

namespace App\Services;

use App\Events\BookReturned;
use App\Exceptions\BusinessRuleException;
use App\Models\Book;
use App\Models\Borrow;
use App\Models\Member;
use App\Models\RiskSetting;
use Illuminate\Support\Facades\DB;

class BorrowService
{
    public const MAX_ACTIVE_BORROWS = 3;
    public const FINE_BLOCK_THRESHOLD = 5.00;

    /**
     * Issue a book to a member. Wrapped in a transaction (AC-46, AC-87).
     *
     * @throws BusinessRuleException
     */
    public function issue(Member $member, Book $book, ?string $dueDate = null): Borrow
    {
        $this->assertCanBorrow($member, $book);

        return DB::transaction(function () use ($member, $book, $dueDate) {
            // Lock the book row to avoid overselling copies.
            $book = Book::whereKey($book->id)->lockForUpdate()->first();

            if ($book->available_copies <= 0) {
                throw new BusinessRuleException('This book has no available copies.');
            }

            $borrow = Borrow::create([
                'book_id' => $book->id,
                'member_id' => $member->id,
                'borrowed_at' => now(),
                'due_date' => $dueDate
                    ? \Illuminate\Support\Carbon::parse($dueDate)->endOfDay()
                    : now()->addDays(app(\App\Services\LibrarySettings::class)->defaultBorrowDuration()),
                'status' => Borrow::STATUS_ACTIVE,
                'fine_amount' => 0,
            ]);

            $book->decrement('available_copies');
            $book->refresh()->refreshStockStatus();

            $member->user->notify(new \App\Notifications\GenericNotification(
                "Borrowed '" . $book->title . "'",
                $book->title,
                url('/catalog'),
                'borrow_issued',
            ));

            return $borrow;
        });
    }

    /**
     * Return a borrowed book, compute the fine, and free the copy (AC-42, AC-43).
     *
     * @throws BusinessRuleException
     */
    public function return(Borrow $borrow, ?string $returnDate = null): Borrow
    {
        if ($borrow->status === Borrow::STATUS_RETURNED) {
            throw new BusinessRuleException('This book has already been returned.');
        }

        $returnedBorrow = DB::transaction(function () use ($borrow, $returnDate) {
            $returnedAt = $returnDate ? \Illuminate\Support\Carbon::parse($returnDate) : now();
            $fine = Borrow::calculateFine($borrow->due_date, $returnedAt);

            $borrow->update([
                'returned_at' => $returnedAt,
                'status' => Borrow::STATUS_RETURNED,
                'fine_amount' => $fine,
            ]);

            $book = Book::whereKey($borrow->book_id)->lockForUpdate()->first();
            $book->increment('available_copies');
            $book->refresh()->refreshStockStatus();

            $borrow->member->recalculateFineTotal();

            $borrow->member->user->notify(new \App\Notifications\GenericNotification(
                "Returned '" . $borrow->book->title . "'",
                $borrow->book->title,
                url('/catalog'),
                'borrow_returned',
            ));

            // Notify the first pending reservation (AC-49).
            event(new BookReturned($borrow->fresh('book')));

            return $borrow->fresh(['book', 'member']);
        });

        // Re-score the member immediately after the fine changes.
        \App\Jobs\PredictOverdueRisk::dispatch($borrow->member_id);

        return $returnedBorrow;
    }

    /**
     * Live fine preview for the return form (AC-44, AC-79).
     */
    public function previewFine(Borrow $borrow, ?string $returnDate = null): float
    {
        return Borrow::calculateFine($borrow->due_date, $returnDate ?? now());
    }

    /**
     * @throws BusinessRuleException
     */
    protected function assertCanBorrow(Member $member, Book $book): void
    {
        if ($member->hasExpiredMembership()) {
            throw new BusinessRuleException('Membership has expired. Please renew to borrow books.');
        }

        if ($member->activeBorrows()->where('book_id', $book->id)->exists()) {
            throw new BusinessRuleException('Member already has this book checked out.');
        }

        $maxBooks = $this->maxBooksAllowedFor($member);
        if ($member->activeBorrows()->count() >= $maxBooks) {
            throw new BusinessRuleException('Member already has the maximum of ' . $maxBooks . ' active borrows.');
        }

        if ((float) $member->live_fine_total > self::FINE_BLOCK_THRESHOLD) {
            throw new BusinessRuleException('Member has an outstanding fine over $' . number_format(self::FINE_BLOCK_THRESHOLD, 2) . '. Please settle before borrowing.');
        }

        if ($book->available_copies <= 0) {
            throw new BusinessRuleException('This book has no available copies.');
        }
    }

    protected function maxBooksAllowedFor(Member $member): int
    {
        $defaultMaxBooks = app(\App\Services\LibrarySettings::class)->maxBooksPerMember();
        $settings = RiskSetting::current();

        return match ($member->risk_level) {
            'high' => $settings->max_books_high_risk ?? $defaultMaxBooks,
            default => $defaultMaxBooks,
        };
    }
}
