<?php

namespace App\Listeners;

use App\Events\BookReturned;
use App\Models\Reservation;
use App\Notifications\ReservationFulfilled;

class NotifyNextReservation
{
    /**
     * AC-49: when a book is returned, notify the first pending reservation.
     */
    public function handle(BookReturned $event): void
    {
        $reservation = Reservation::where('book_id', $event->borrow->book_id)
            ->where('status', Reservation::STATUS_PENDING)
            ->orderBy('created_at')
            ->first();

        if (! $reservation) {
            return;
        }

        $reservation->update([
            'status' => Reservation::STATUS_FULFILLED,
            'expires_at' => now()->addHours(Reservation::HOLD_HOURS),
        ]);

        $reservation->member->user->notify(
            new ReservationFulfilled($reservation->load('book'))
        );
    }
}
