<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reservation\StoreReservationRequest;
use App\Http\Resources\ReservationResource;
use App\Models\Book;
use App\Models\Reservation;
use Illuminate\Http\JsonResponse;

class ReservationController extends Controller
{
    // AC-48, AC-52
    public function store(StoreReservationRequest $request): JsonResponse
    {
        $member = $request->user()->member;
        $book = Book::findOrFail($request->book_id);

        // AC-48: only reservable when no copies are available.
        if ($book->available_copies > 0) {
            throw new BusinessRuleException('This book is available to borrow and cannot be reserved.');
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

        return (new ReservationResource($reservation->load('book')))
            ->response()
            ->setStatusCode(201);
    }

    // AC-51: cancel own pending reservation
    public function destroy(Reservation $reservation): JsonResponse
    {
        $this->authorize('delete', $reservation);

        $reservation->update(['status' => Reservation::STATUS_CANCELLED]);

        return response()->json(['message' => 'Reservation cancelled.']);
    }
}
