<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reservation\StoreReservationRequest;
use App\Http\Resources\ApiResponseResource;
use App\Http\Resources\ReservationResource;
use App\Models\Book;
use App\Models\RiskSetting;
use App\Models\Reservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

class ReservationController extends Controller
{
    // AC-48, AC-52
    public function store(StoreReservationRequest $request): JsonResponse
    {
        $member = $request->user()->member;
        $book = Book::findOrFail($request->book_id);

        if ($member->hasExpiredMembership()) {
            throw new BusinessRuleException('Membership has expired. Please renew to borrow books.');
        }

        if (! $book->canAcceptReservations()) {
            throw new BusinessRuleException('This book cannot be reserved until stock is added or scheduled.');
        }

        $maxBooks = $this->maxBooksAllowedFor($member);
        if ($member->activeBorrows()->count() >= $maxBooks) {
            throw new BusinessRuleException($this->borrowLimitMessage($maxBooks));
        }

        if ((float) $member->live_fine_total > \App\Services\BorrowService::FINE_BLOCK_THRESHOLD) {
            throw new BusinessRuleException('Member has an outstanding fine over ' . library_money(\App\Services\BorrowService::FINE_BLOCK_THRESHOLD) . '. Please settle before borrowing.');
        }

        // Only block if they already have an outstanding borrow of this book
        $hasBorrowed = \App\Models\Borrow::where('member_id', $member->id)
            ->where('book_id', $book->id)
            ->whereIn('status', \App\Models\Borrow::outstandingStatuses())
            ->exists();
        if ($hasBorrowed) {
            throw new BusinessRuleException('You already have an active borrow of this book.');
        }

        // AC-52: no duplicate pending reservation for the same book.
        $exists = Reservation::where('book_id', $book->id)
            ->where('member_id', $member->id)
            ->where('status', Reservation::STATUS_PENDING)
            ->exists();

        if ($exists) {
            throw new BusinessRuleException('You already have a pending reservation for this book.');
        }

        $reservation = Reservation::create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'status' => Reservation::STATUS_PENDING,
            'reserved_at' => now(),
        ]);

        // Notify member — links to their reservations page
        $member->user->notify(new \App\Notifications\GenericNotification(
            "Your borrow request for '" . $book->title . "' has been received.",
            $book->title,
            url('/reservations'),
            'reservation_pending',
        ));

        // Notify all staff — links to their reservations queue
        $staff = \App\Models\User::staff()->get();
        foreach ($staff as $s) {
            $s->notify(new \App\Notifications\GenericNotification(
                "Borrow request received: " . $member->user->name . " requested '" . $book->title . "'.",
                $book->title,
                url('/reservations'),
                'reservation_pending',
            ));
        }

        return (new ReservationResource($reservation->load('book')))
            ->response()
            ->setStatusCode(201);
    }

    private function maxBooksAllowedFor(\App\Models\Member $member): int
    {
        $defaultMaxBooks = app(\App\Services\LibrarySettings::class)->maxBooksPerMember();
        $settings = RiskSetting::current();

        return match ($member->risk_level) {
            'high' => $settings->max_books_high_risk ?? $defaultMaxBooks,
            default => $defaultMaxBooks,
        };
    }

    private function borrowLimitMessage(int $maxBooks): string
    {
        if ($maxBooks === 1) {
            return 'You can only have 1 active borrow right now. Return a book before requesting another.';
        }

        return 'You can only have ' . $maxBooks . ' active borrows right now. Return a book before requesting another.';
    }

    // AC-51: cancel own pending reservation
    public function destroy(Reservation $reservation): JsonResource
    {
        $this->authorize('delete', $reservation);

        if ($reservation->status !== Reservation::STATUS_PENDING) {
            throw new BusinessRuleException('Only pending reservations can be cancelled.');
        }

        $reservation->update(['status' => Reservation::STATUS_CANCELLED]);

        // Notify member
        $reservation->member->user->notify(new \App\Notifications\GenericNotification(
            "Your borrow request for '" . ($reservation->book->title ?? 'Book') . "' was cancelled.",
            $reservation->book->title ?? null,
            url('/reservations'),
            'reservation_cancelled',
        ));

        // Notify all staff
        $staff = \App\Models\User::staff()->get();
        foreach ($staff as $s) {
            $s->notify(new \App\Notifications\GenericNotification(
                "Borrow request for '" . ($reservation->book->title ?? 'Book') . "' by " . ($reservation->member->user->name ?? 'Member') . " was cancelled.",
                $reservation->book->title ?? null,
                url('/reservations'),
                'reservation_cancelled',
            ));
        }

        return new ApiResponseResource(['message' => 'Reservation cancelled.']);
    }
}
