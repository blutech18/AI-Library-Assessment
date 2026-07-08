<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Borrow\ReturnBorrowRequest;
use App\Http\Requests\Borrow\StoreBorrowRequest;
use App\Http\Resources\BorrowResource;
use App\Http\Resources\FinePreviewResource;
use App\Models\Book;
use App\Models\Borrow;
use App\Models\Member;
use App\Services\BorrowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

class BorrowController extends Controller
{
    public function __construct(private BorrowService $borrowService)
    {
    }

    // AC-47
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Borrow::class);

        $borrows = Borrow::with(['book', 'member.user'])
            ->latest()
            ->paginate(15);

        return BorrowResource::collection($borrows);
    }

    // AC-39, AC-40, AC-41, AC-18, AC-36
    public function store(StoreBorrowRequest $request): JsonResponse
    {
        $member = Member::findOrFail($request->member_id);
        $book = Book::findOrFail($request->book_id);

        $borrow = $this->borrowService->issue($member, $book, $request->validated('due_date'));

        return (new BorrowResource($borrow->load(['book', 'member.user'])))
            ->response()
            ->setStatusCode(201);
    }

    // AC-42, AC-43, AC-49
    public function return(ReturnBorrowRequest $request, Borrow $borrow): BorrowResource
    {
        $validated = $request->validated();
        $borrow = $this->borrowService->return($borrow, $validated['return_date'] ?? null);

        return new BorrowResource($borrow->load(['book', 'member.user']));
    }

    // AC-44, AC-79: live fine preview (no DB mutation)
    public function finePreview(Request $request, Borrow $borrow): JsonResource
    {
        $this->authorize('view', $borrow);

        $fine = $this->borrowService->previewFine($borrow, $request->query('return_date'));

        return new FinePreviewResource(['fine_amount' => $fine]);
    }
}
