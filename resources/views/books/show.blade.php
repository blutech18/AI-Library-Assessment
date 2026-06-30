@extends('layouts.app')
@section('title', $book->title)

@section('content')
<div class="mb-4">
    <a href="{{ route('books.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-muted-foreground hover:text-[#2f54eb] transition">
        &larr; Back to catalog
    </a>
</div>

<div class="mt-4 grid gap-8 md:grid-cols-3">
    <div class="md:col-span-1">
        <div class="flex h-80 items-center justify-center rounded-2xl bg-slate-50 text-slate-300 shadow-sm border border-slate-100/60 overflow-hidden">
            @if($book->cover_image)
                <img src="{{ asset('storage/'.$book->cover_image) }}" alt="" class="h-full w-full object-cover">
            @else <x-icon name="book" class="h-16 w-16 text-muted-foreground" /> @endif
        </div>
        @if(auth()->user()->isStaff())
            <div class="mt-4 flex gap-3">
                <a href="{{ route('books.edit', $book) }}" class="flex-1 rounded-xl bg-[#2f54eb] px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-blue-600 transition shadow-sm">Edit Details</a>
                <a href="{{ route('stock.index', $book) }}" class="flex-1 rounded-xl bg-slate-100 px-4 py-2.5 text-center text-sm font-semibold text-slate-700 hover:bg-border transition">Manage Stock</a>
            </div>
        @endif
    </div>

    <div class="md:col-span-2" x-data="bookActions({{ $book->id }}, {{ $book->available_copies }})">
        <div class="flex items-center gap-3">
            <h1 class="text-3xl font-extrabold text-foreground tracking-tight">{{ $book->title }}</h1>
            @include('partials.stock-badge', ['status' => $book->stock_status])
        </div>
        <p class="mt-1 text-lg text-foreground/80">by <span class="font-medium text-slate-700">{{ $book->author }}</span></p>

        <div class="mt-3 flex items-center gap-4 text-xs font-medium text-muted-foreground">
            <span class="flex items-center gap-1">
                <x-icon name="star" class="h-4 w-4 text-amber-400" />
                <span class="font-bold text-slate-700">{{ number_format($book->avg_rating, 1) }}</span> ({{ $book->review_count }} reviews)
            </span>
            @if($book->published_year)<span>&bull;</span><span>Published {{ $book->published_year }}</span>@endif
            @if($book->isbn)<span>&bull;</span><span>ISBN {{ $book->isbn }}</span>@endif
        </div>

        <div class="mt-3 flex flex-wrap gap-1.5">
            @foreach($book->categories as $cat)
                <span class="rounded-lg bg-blue-50 px-2.5 py-1 text-[11px] font-bold text-[#2f54eb] ring-1 ring-inset ring-blue-700/10">{{ $cat->name }}</span>
            @endforeach
        </div>

        {{-- AI summary (AC-73) --}}
        <div class="mt-6 rounded-2xl bg-slate-50/50 border border-slate-100 p-5 shadow-sm">
            <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">AI Summary & Description</p>
            <p class="mt-2 text-sm text-slate-700 leading-relaxed">{{ $book->description ?: 'No description yet.' }}</p>
        </div>

        @if(auth()->user()->isMember())
            <div class="mt-6 flex gap-3">
                <template x-if="available <= 0">
                    <button @click="reserve" class="rounded-xl bg-primary px-5 py-2.5 text-sm font-semibold text-primary-foreground hover:bg-primary/90 transition shadow-sm">Reserve Book</button>
                </template>
                <button @click="showReview = !showReview" class="rounded-xl bg-slate-100 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-border transition">Write a review</button>
            </div>
            <p x-show="message" x-text="message" x-cloak class="mt-3 text-sm font-semibold" :class="error ? 'text-red-600' : 'text-green-700'"></p>

            <div x-show="showReview" x-cloak class="mt-4 rounded-2xl border border-border p-5 bg-card text-card-foreground shadow-sm transition">
                <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Rating</label>
                <select x-model="rating" class="mt-1.5 block w-40 rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring">
                    @for($i=1;$i<=5;$i++)<option value="{{ $i }}">{{ $i }} stars</option>@endfor
                </select>
                <textarea x-model="comment" rows="3" placeholder="Write an optional review comment..."
                          class="mt-3 block w-full rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-muted-foreground shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring"></textarea>
                <button @click="submitReview" class="mt-3 rounded-xl bg-[#2f54eb] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-600 shadow-sm">Submit Review</button>
            </div>
        @endif

        {{-- Reviews list --}}
        <div class="mt-8 border-t border-slate-100 pt-6">
            <h2 class="mb-4 text-lg font-bold text-foreground tracking-tight">Reviews</h2>
            <div class="space-y-4">
                @forelse($book->reviews as $review)
                    <div class="rounded-xl border border-border bg-card text-card-foreground p-4 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-semibold text-foreground">{{ $review->member->user->name ?? 'Member' }}</span>
                            <span class="flex items-center gap-0.5">
                                @for($i = 1; $i <= 5; $i++)
                                    <x-icon name="star" class="h-4 w-4 {{ $i <= $review->rating ? 'text-amber-400' : 'text-slate-200' }}" />
                                @endfor
                            </span>
                        </div>
                        @if($review->comment)<p class="mt-2 text-sm text-foreground/80 leading-relaxed bg-slate-50 rounded-lg p-2.5">{{ $review->comment }}</p>@endif
                    </div>
                @empty
                    <p class="text-sm text-muted-foreground">No reviews yet.</p>
                @endforelse
            </div>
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
