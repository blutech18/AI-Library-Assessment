<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\ReceiveStockRequest;
use App\Http\Requests\Stock\StoreBookStockRequest;
use App\Http\Resources\ApiResponseResource;
use App\Http\Resources\BookStockResource;
use App\Models\Book;
use App\Models\BookStock;
use App\Exceptions\BusinessRuleException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class BookStockController extends Controller
{
    // AC-29: stock history per book
    public function index(Book $book): AnonymousResourceCollection
    {
        $this->authorize('manageStock', Book::class);

        return BookStockResource::collection(
            $book->stocks()->latest()->get()
        );
    }

    // AC-21: log an upcoming stock entry
    public function store(StoreBookStockRequest $request, Book $book): JsonResponse
    {
        $stock = $book->stocks()->create([
            'quantity' => $request->quantity,
            'expected_date' => $request->expected_date,
            'notes' => $request->notes,
            'status' => BookStock::STATUS_PENDING,
        ]);

        $book->refresh()->refreshStockStatus();

        return (new BookStockResource($stock))->response()->setStatusCode(201);
    }

    // AC-26: mark a pending stock entry as received
    public function receive(ReceiveStockRequest $request, BookStock $stock): BookStockResource
    {
        $stock = DB::transaction(function () use ($stock) {
            $stock = BookStock::whereKey($stock->id)->lockForUpdate()->firstOrFail();

            if ($stock->status === BookStock::STATUS_RECEIVED) {
                $book = Book::whereKey($stock->book_id)->lockForUpdate()->firstOrFail();
                $book->refreshStockStatus();

                return $stock;
            }

            if (! in_array($stock->status, [BookStock::STATUS_PENDING, BookStock::STATUS_OVERDUE], true)) {
                throw new BusinessRuleException('Only pending or overdue stock batches can be received.');
            }

            $book = Book::whereKey($stock->book_id)->lockForUpdate()->firstOrFail();

            $stock->update([
                'status' => BookStock::STATUS_RECEIVED,
                'received_date' => now(),
            ]);

            $book->increment('total_copies', $stock->quantity);
            $book->increment('available_copies', $stock->quantity);
            $book->refresh()->refreshStockStatus();

            return $stock;
        });

        $stock->load('book');
        $request->user()->notify(new \App\Notifications\GenericNotification(
            "Received " . $stock->quantity . " copies of '" . ($stock->book->title ?? 'Book') . "'",
            $stock->book->title ?? null,
            url('/stock'),
            'stock_received',
        ));

        return new BookStockResource($stock);
    }

    public function destroy(Request $request, BookStock $stock): JsonResource|JsonResponse
    {
        $this->authorize('manageStock', Book::class);
        $request->validate(['password' => ['required', 'string']]);

        if (! Hash::check($request->input('password'), $request->user()->getAuthPassword())) {
            return (new ApiResponseResource([
                'message' => 'The password you entered is incorrect. Stock deletion failed.',
            ]))->response()->setStatusCode(422);
        }

        DB::transaction(function () use ($stock) {
            $book = Book::whereKey($stock->book_id)->lockForUpdate()->firstOrFail();

            if ($stock->status === BookStock::STATUS_RECEIVED) {
                if ($book->available_copies < $stock->quantity || $book->total_copies < $stock->quantity) {
                    throw new BusinessRuleException('This received stock entry cannot be deleted because some of its copies are already in use.');
                }

                $book->decrement('total_copies', $stock->quantity);
                $book->decrement('available_copies', $stock->quantity);
            }

            $stock->delete();
            $book->refresh()->refreshStockStatus();
        });

        return new ApiResponseResource(['message' => 'Stock entry deleted.']);
    }
}
