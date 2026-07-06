<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Review\StoreReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Borrow;
use App\Models\Review;
use Illuminate\Http\JsonResponse;

class ReviewController extends Controller
{
    // AC-53, AC-54, AC-55
    public function store(StoreReviewRequest $request): JsonResponse
    {
        $member = $request->user()->member;

        // AC-53: must have a returned borrow, and must not currently hold the book.
        $hasActiveBorrow = Borrow::where('member_id', $member->id)
            ->where('book_id', $request->book_id)
            ->whereIn('status', [Borrow::STATUS_ACTIVE, Borrow::STATUS_OVERDUE])
            ->exists();

        if ($hasActiveBorrow) {
            throw new BusinessRuleException('You can only review a book after your current borrow has been returned.');
        }

        $hasReturned = Borrow::where('member_id', $member->id)
            ->where('book_id', $request->book_id)
            ->where('status', Borrow::STATUS_RETURNED)
            ->exists();

        if (! $hasReturned) {
            throw new BusinessRuleException('You can only review a book you have borrowed and returned.');
        }

        // AC-55: one review per member per book.
        $already = Review::where('member_id', $member->id)
            ->where('book_id', $request->book_id)
            ->exists();

        if ($already) {
            throw new BusinessRuleException('You have already reviewed this book.');
        }

        $review = Review::create([
            'book_id' => $request->book_id,
            'member_id' => $member->id,
            'rating' => $request->rating,
            'comment' => $request->comment,
        ]);

        $book = \App\Models\Book::find($request->book_id);
        $member->user->notify(new \App\Notifications\GenericNotification(
            "Reviewed '" . ($book->title ?? 'Book') . "' — " . $request->rating . " stars",
            $book->title ?? null,
            url('/reviews'),
            'review_submitted',
        ));

        return (new ReviewResource($review->load('member.user')))
            ->response()
            ->setStatusCode(201);
    }
}
