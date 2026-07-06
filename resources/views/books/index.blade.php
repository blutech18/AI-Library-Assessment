@extends('layouts.app')
@section('title', 'Catalog')

@section('content')
@php 
    $user = auth()->user();
    $isMember = $user && !$user->isStaff();
    $isStaff = $user && $user->isStaff();
@endphp

{{-- My Shelf: Member-only active borrows strip --}}
@if($isMember && $shelfBorrows->isNotEmpty())
<div class="mb-8">
    <div class="mb-3 flex items-center justify-between">
        <div class="flex items-center gap-2">
            <svg class="h-4 w-4 text-[#2f54eb]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
            </svg>
            <h2 class="text-sm font-bold text-foreground font-serif tracking-tight">My Shelf</h2>
            <span class="inline-flex items-center rounded-full bg-[#2f54eb]/10 px-2 py-0.5 text-[10px] font-bold text-[#2f54eb]">
                {{ $shelfBorrows->count() }} {{ Str::plural('book', $shelfBorrows->count()) }} checked out
            </span>
        </div>
        <a href="{{ route('member.history') }}" class="text-[11px] font-bold text-muted-foreground hover:text-foreground transition">
            View borrow history →
        </a>
    </div>

    <div class="flex gap-4 overflow-x-auto pb-2 snap-x snap-mandatory scrollbar-hide" style="scrollbar-width: none;">
        @foreach($shelfBorrows as $borrow)
        @php
            $isOverdue = $borrow->status === 'overdue' || (now()->gt($borrow->due_date) && $borrow->status === 'active');
            $daysLeft = now()->startOfDay()->diffInDays($borrow->due_date->startOfDay(), false);
        @endphp
        <a href="{{ route('books.show', $borrow->book) }}"
           class="group relative flex-shrink-0 snap-start w-[130px] rounded-xl border {{ $isOverdue ? 'border-red-300 dark:border-red-800' : 'border-border' }} bg-card shadow-sm hover:shadow-md transition-all duration-200 overflow-hidden hover:-translate-y-0.5">
            {{-- Book Cover --}}
            <div class="relative w-full aspect-[2/3] bg-slate-50 dark:bg-slate-900 overflow-hidden">
                @include('partials.book-cover', [
                    'cover_image' => $borrow->book->cover_image,
                    'title'       => $borrow->book->title,
                    'genre'       => $borrow->book->genre,
                    'imgClass'    => 'h-full w-full object-cover group-hover:scale-105 transition duration-300',
                ])
                {{-- Overdue / due-soon ribbon --}}
                @if($isOverdue)
                <div class="absolute top-0 left-0 right-0 bg-red-500/90 text-white text-[9px] font-bold uppercase tracking-wider text-center py-0.5">
                    Overdue
                </div>
                @elseif($daysLeft <= 2)
                <div class="absolute top-0 left-0 right-0 bg-amber-400/90 text-amber-900 text-[9px] font-bold uppercase tracking-wider text-center py-0.5">
                    Due soon
                </div>
                @endif
            </div>
            {{-- Info --}}
            <div class="p-2">
                <p class="text-[11px] font-bold text-foreground leading-tight line-clamp-2 font-serif" title="{{ $borrow->book->title }}">
                    {{ $borrow->book->title }}
                </p>
                <p class="mt-1 text-[9px] font-semibold {{ $isOverdue ? 'text-red-500' : 'text-muted-foreground' }}">
                    @if($isOverdue)
                        {{ abs($daysLeft) }}d overdue
                    @elseif($daysLeft === 0)
                        Due today
                    @else
                        {{ $daysLeft }}d left
                    @endif
                </p>
            </div>
        </a>
        @endforeach
    </div>
</div>
<hr class="border-border mb-6">
@endif

<div x-data="{ showAdvancedFilters: {{ (request('category') || request('available')) ? 'true' : 'false' }} }">
    <!-- Page Header (Matches Products Title/Button layout) -->
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-foreground font-serif">Library Catalog</h1>
            <p class="text-[11px] text-muted-foreground mt-0.5 font-medium font-sans">
                Browse our collection, search titles, and manage reservation holds.
            </p>
        </div>
        @if($isStaff)
            <a href="{{ route('books.create') }}"
               class="inline-flex items-center gap-1.5 rounded-xl bg-[#2f54eb] hover:bg-blue-600 px-3.5 py-2 text-xs font-bold text-white shadow-sm transition-all duration-200">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                Add Book
            </a>
        @endif
    </div>

    <!-- Search, Filters and Status Tabs Header -->
    <div class="flex flex-col gap-3 mb-6">
        <form method="GET" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <!-- Left inputs side -->
            <div class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-muted-foreground">
                        <x-icon name="search" class="h-3.5 w-3.5" />
                    </span>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by book name or ISBN..."
                           class="w-60 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 py-2 pl-9 pr-3 text-xs text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:border-[#2f54eb] focus:outline-none focus:ring-1 focus:ring-[#2f54eb] shadow-sm transition-all duration-200">
                </div>

                <button type="button" @click="showAdvancedFilters = !showAdvancedFilters" class="inline-flex items-center gap-1 rounded-xl border border-border bg-card px-3 py-2 text-xs font-bold text-foreground hover:bg-accent transition-all duration-200 shadow-sm">
                    <svg class="h-3.5 w-3.5 text-muted-foreground" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                    Filter
                </button>
            </div>

            <!-- Right sorting tabs side -->
            <div class="flex items-center rounded-xl bg-slate-100 dark:bg-slate-800 p-0.5 border border-border">
                @if($isMember)
                    <a href="{{ route('books.index', array_merge(request()->query(), ['sort' => 'borrowed'])) }}" 
                       class="rounded-lg px-3 py-1 text-xs font-bold transition-all duration-200 select-none {{ request('sort', 'borrowed') === 'borrowed' ? 'bg-white dark:bg-slate-900 text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">
                        Last Borrowed
                    </a>
                    <a href="{{ route('books.index', array_merge(request()->query(), ['sort' => 'latest'])) }}"
                       class="rounded-lg px-3 py-1 text-xs font-bold transition-all duration-200 select-none {{ request('sort') === 'latest' ? 'bg-white dark:bg-slate-900 text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">
                        Latest
                    </a>
                    <a href="{{ route('books.index', array_merge(request()->query(), ['sort' => 'name'])) }}" 
                       class="rounded-lg px-3 py-1 text-xs font-bold transition-all duration-200 select-none {{ request('sort') === 'name' ? 'bg-white dark:bg-slate-900 text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">
                        Name
                    </a>
                @else
                    <a href="{{ route('books.index', array_merge(request()->query(), ['sort' => 'latest'])) }}" 
                       class="rounded-lg px-3 py-1 text-xs font-bold transition-all duration-200 select-none {{ request('sort') !== 'name' ? 'bg-white dark:bg-slate-900 text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">
                        Latest
                    </a>
                    <a href="{{ route('books.index', array_merge(request()->query(), ['sort' => 'name'])) }}" 
                       class="rounded-lg px-3 py-1 text-xs font-bold transition-all duration-200 select-none {{ request('sort') === 'name' ? 'bg-white dark:bg-slate-900 text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">
                        Name
                    </a>
                @endif
            </div>
        </form>

        <!-- Collapsible Advanced Filters Drawer -->
        <div x-show="showAdvancedFilters" x-cloak class="p-3.5 rounded-xl border border-border bg-card space-y-3.5 shadow-sm transition-all duration-200">
            <form method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                @if(request('search')) <input type="hidden" name="search" value="{{ request('search') }}"> @endif
                @if(request('sort')) <input type="hidden" name="sort" value="{{ request('sort') }}"> @endif
                
                <div>
                    <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wider mb-1">Category</label>
                    <select name="category" onchange="this.form.submit()"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-xs text-foreground focus:border-[#2f54eb] focus:outline-none focus:ring-1 focus:ring-[#2f54eb] transition-all duration-200">
                        <option value="">All categories</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->slug }}" @selected(request('category') === $c->slug)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wider mb-1">Availability</label>
                    <select name="available" onchange="this.form.submit()"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-xs text-foreground focus:border-[#2f54eb] focus:outline-none focus:ring-1 focus:ring-[#2f54eb] transition-all duration-200">
                        <option value="">All books</option>
                        <option value="1" @selected(request('available'))>Available only</option>
                    </select>
                </div>

                @if(request('search') || request('category') || request('available') || request('sort'))
                    <div class="flex items-end">
                        <a href="{{ route('books.index') }}" class="w-full text-center rounded-lg border border-border px-3 py-2 text-xs font-bold text-foreground hover:bg-accent transition-all duration-200">
                            Clear
                        </a>
                    </div>
                @endif
            </form>
        </div>
    </div>

    @if($isMember && $preferredTopRatedBooks->isNotEmpty())
        <div class="mb-8 border-b border-border pb-8">
            <div class="mb-4 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-foreground font-serif tracking-tight">Highly Rated For You</h2>
                    <p class="text-xs text-muted-foreground mt-0.5">Top-rated books in genres from your borrows and reviews.</p>
                </div>
                <a href="{{ route('recommendations') }}" class="text-[11px] font-bold text-muted-foreground hover:text-foreground transition">
                    More picks &rarr;
                </a>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-6">
                @foreach($preferredTopRatedBooks as $book)
                    <a href="{{ route('books.show', $book) }}" class="group relative flex flex-col rounded-xl bg-card overflow-hidden border border-border shadow-sm hover:shadow-lg transition-all duration-300 transform hover:-translate-y-1">
                        <div class="relative w-full aspect-[2/3] bg-slate-50 dark:bg-slate-900 border-b border-border overflow-hidden">
                            @include('partials.book-cover', [
                                'cover_image' => $book->cover_image,
                                'title' => $book->title,
                                'genre' => $book->genre,
                                'imgClass' => 'h-full w-full object-cover transition duration-300 group-hover:scale-105'
                            ])
                            <span class="absolute top-2.5 left-2.5 rounded-full bg-amber-50 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-amber-700 border border-amber-200">
                                {{ number_format((float) ($book->reviews_avg_rating ?? $book->avg_rating), 1) }} stars
                            </span>
                        </div>

                        <div class="p-3.5">
                            <h3 class="font-serif font-bold text-[13px] text-foreground leading-tight group-hover:text-primary transition duration-200 line-clamp-2" title="{{ $book->title }}">
                                {{ $book->title }}
                            </h3>
                            <p class="text-[11px] text-muted-foreground mt-0.5 truncate">{{ $book->author }}</p>
                            <div class="mt-3 flex items-center justify-between gap-2">
                                <span class="inline-flex items-center rounded-lg bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[9px] font-bold text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 truncate">
                                    {{ $book->genre ?: 'General' }}
                                </span>
                                <span class="text-[10px] font-mono text-muted-foreground whitespace-nowrap">
                                    {{ $book->reviews_count }} ratings
                                </span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Netflix-Style Grid Layout -->
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-6">
        @forelse($books as $book)
            <a href="{{ route('books.show', $book) }}" class="group relative flex flex-col rounded-xl bg-card overflow-hidden border border-border shadow-sm hover:shadow-lg transition-all duration-300 transform hover:-translate-y-1">
                <!-- Cover Image (Poster aspect ratio) -->
                <div class="relative w-full aspect-[2/3] bg-slate-50 dark:bg-slate-900 border-b border-border flex items-center justify-center overflow-hidden">
                    @include('partials.book-cover', [
                        'cover_image' => $book->cover_image,
                        'title' => $book->title,
                        'genre' => $book->genre,
                        'imgClass' => 'h-full w-full object-cover transition duration-300 group-hover:scale-105'
                    ])

                    <!-- Quick status badge on the card -->
                    <div class="absolute top-2.5 left-2.5">
                        @if($book->stock_status === 'available' || $book->stock_status === 'new')
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 dark:bg-emerald-950/60 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400 border border-emerald-200/50 dark:border-emerald-850/50">
                                Available
                            </span>
                        @elseif($book->stock_status === 'upcoming')
                            <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-350 border border-slate-200/50 dark:border-slate-750">
                                Draft
                            </span>
                        @elseif($book->available_copies === 0 && $book->total_copies > 0)
                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 dark:bg-amber-950/60 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-amber-705 dark:text-amber-400 border border-amber-200/50 dark:border-amber-900/50">
                                Out of Stock
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 dark:bg-rose-950/60 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-rose-700 dark:text-rose-400 border border-rose-200/50 dark:border-rose-900/50">
                                Unavailable
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Card Info -->
                <div class="p-3.5 flex flex-col justify-between flex-grow">
                    <div>
                        <h3 class="font-serif font-bold text-[13px] text-foreground leading-tight group-hover:text-primary transition duration-200 line-clamp-2" title="{{ $book->title }}">
                            {{ $book->title }}
                        </h3>
                        <p class="text-[11px] text-muted-foreground mt-0.5 truncate">{{ $book->author }}</p>
                    </div>

                    <div class="mt-3.5 pt-2.5 border-t border-border flex items-center justify-between text-[10px] text-muted-foreground font-sans">
                        <span class="font-semibold uppercase tracking-wider text-[8px]">{{ $book->genre ?: 'General' }}</span>
                        <span class="font-mono">{{ $book->available_copies }} avl / {{ $book->total_copies }} total</span>
                    </div>
                </div>
            </a>
        @empty
            <div class="col-span-full py-16 text-center text-muted-foreground font-medium text-xs">
                No books matched your search or filters.
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    @if($books->hasPages())
        <div class="mt-6">
            {{ $books->links() }}
        </div>
    @endif
</div>
@endsection
