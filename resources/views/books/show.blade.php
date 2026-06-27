@extends('layouts.app')
@section('title', $book->title)

@section('content')
<a href="{{ route('books.index') }}" class="text-sm text-slate-500 hover:underline">&larr; Back to catalog</a>

<div class="mt-4 grid gap-8 md:grid-cols-3">
    <div class="md:col-span-1">
        <div class="flex h-72 items-center justify-center rounded-xl bg-slate-100 text-slate-300 shadow">
            @if($book->cover_image)
                <img src="{{ asset('storage/'.$book->cover_image) }}" alt="" class="h-72 w-full rounded-xl object-cover">
            @else <x-icon name="book" class="h-16 w-16" /> @endif
        </div>
        @if(auth()->user()->isStaff())
            <div class="mt-4 flex gap-2">
                <a href="{{ route('books.edit', $book) }}" class="flex-1 rounded bg-slate-900 px-3 py-2 text-center text-sm text-white">Edit</a>
                <a href="{{ route('stock.index', $book) }}" class="flex-1 rounded bg-slate-200 px-3 py-2 text-center text-sm">Stock</a>
            </div>
        @endif
    </div>

    <div class="md:col-span-2" x-data="bookActions({{ $book->id }}, {{ $book->available_copies }})">
        <div class="flex items-center gap-3">
            <h1 class="text-3xl font-bold">{{ $book->title }}</h1>
            @include('partials.stock-badge', ['status' => $book->stock_status])
        </div>
        <p class="mt-1 text-lg text-slate-600">by {{ $book->author }}</p>

        <div class="mt-3 flex items-center gap-4 text-sm text-slate-500">
            <span class="flex items-center gap-1">
                <x-icon name="star" class="h-4 w-4 text-amber-400" />
                {{ number_format($book->avg_rating, 1) }} ({{ $book->review_count }} reviews)
            </span>
            @if($book->published_year)<span>{{ $book->published_year }}</span>@endif
            @if($book->isbn)<span>ISBN {{ $book->isbn }}</span>@endif
        </div>

        <div class="mt-2 flex flex-wrap gap-2">
            @foreach($book->categories as $cat)
                <span class="rounded bg-slate-100 px-2 py-0.5 text-xs">{{ $cat->name }}</span>
            @endforeach
        </div>

        {{-- AI summary (AC-73) --}}
        <div class="mt-5 rounded-lg bg-slate-50 p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">AI Summary</p>
            <p class="mt-1 text-slate-700">{{ $book->description ?: 'No description yet.' }}</p>
        </div>

        @if(auth()->user()->isMember())
            <div class="mt-5 flex gap-3">
                <template x-if="available <= 0">
                    <button @click="reserve" class="rounded bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">Reserve</button>
                </template>
                <button @click="showReview = !showReview" class="rounded bg-slate-200 px-4 py-2 text-sm hover:bg-slate-300">Write a review</button>
            </div>
            <p x-show="message" x-text="message" x-cloak class="mt-2 text-sm" :class="error ? 'text-red-600' : 'text-green-700'"></p>

            <div x-show="showReview" x-cloak class="mt-4 rounded-lg border p-4">
                <label class="block text-sm font-medium text-slate-700">Rating</label>
                <select x-model="rating" class="mt-1.5 block w-40 rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                    @for($i=1;$i<=5;$i++)<option value="{{ $i }}">{{ $i }}</option>@endfor
                </select>
                <textarea x-model="comment" rows="3" placeholder="Optional comment"
                          class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 shadow-sm transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900"></textarea>
                <button @click="submitReview" class="mt-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-800">Submit review</button>
            </div>
        @endif

        {{-- Reviews list --}}
        <div class="mt-8">
            <h2 class="mb-3 text-lg font-semibold">Reviews</h2>
            @forelse($book->reviews as $review)
                <div class="border-b py-3">
                    <div class="flex items-center justify-between">
                        <span class="font-medium">{{ $review->member->user->name ?? 'Member' }}</span>
                        <span class="flex items-center gap-0.5">
                            @for($i = 1; $i <= 5; $i++)
                                <x-icon name="star" class="h-4 w-4 {{ $i <= $review->rating ? 'text-amber-400' : 'text-slate-300' }}" />
                            @endfor
                        </span>
                    </div>
                    @if($review->comment)<p class="mt-1 text-sm text-slate-600">{{ $review->comment }}</p>@endif
                </div>
            @empty
                <p class="text-sm text-slate-500">No reviews yet.</p>
            @endforelse
        </div>
    </div>
</div>

<script>
function bookActions(bookId, available) {
    return {
        bookId, available, showReview: false, rating: 5, comment: '', message: '', error: false,
        async reserve() {
            const { ok, data } = await api('/reservations', { method: 'POST', body: { book_id: this.bookId } });
            this.error = !ok;
            this.message = ok ? 'Reserved! You will be notified when available.' : (data?.message || 'Could not reserve.');
        },
        async submitReview() {
            const { ok, data } = await api('/reviews', { method: 'POST', body: { book_id: this.bookId, rating: this.rating, comment: this.comment } });
            this.error = !ok;
            this.message = ok ? 'Review submitted.' : (data?.message || 'Could not submit review.');
            if (ok) { this.showReview = false; setTimeout(() => location.reload(), 800); }
        }
    };
}
</script>
@endsection
