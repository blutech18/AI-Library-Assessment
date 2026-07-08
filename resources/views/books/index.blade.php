@extends('layouts.app')
@section('title', 'Catalog')

@section('content')
@php 
    $user = auth()->user();
    $isMember = $user && !$user->isStaff();
    $isStaff = $user && $user->isStaff();
@endphp

<div x-data="{ showAdvancedFilters: {{ request('category') || request('subject') ? 'true' : 'false' }} }">
    <!-- Page Header -->
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold tracking-tight text-foreground">Catalog</h1>
            <p class="text-[11px] text-muted-foreground mt-0.5 font-medium font-sans">
                Search books, check availability, and reserve library resources.
            </p>
        </div>
        @if($isStaff)
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('operations.import') }}"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-border bg-background px-3.5 py-2 text-xs font-bold text-foreground shadow-sm transition-all duration-200 hover:bg-muted">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 16.5V7m0 0L3.5 10.5M7 7l3.5 3.5M17 7v9.5m0 0l3.5-3.5M17 16.5l-3.5-3.5" />
                    </svg>
                    Import CSV
                </a>

                <a href="{{ route('books.create') }}"
                   class="inline-flex items-center gap-1.5 rounded-xl bg-primary text-primary-foreground hover:opacity-90 px-3.5 py-2 text-xs font-bold text-white shadow-sm transition-all duration-200">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    Add Book
                </a>
            </div>
        @endif
    </div>

    <!-- Search, Filters and Status Tabs Header -->
    <div class="mb-6">
        <form method="GET" action="{{ route('books.index') }}" class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 bg-card border border-border p-3 rounded-2xl shadow-sm">
            @if(request('sort')) <input type="hidden" name="sort" value="{{ request('sort') }}"> @endif

            <!-- Left inputs side -->
            <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2.5 flex-1 min-w-0">
                <!-- Search Input -->
                <div class="relative flex-1 min-w-[200px] max-w-sm">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-muted-foreground">
                        <x-icon name="search" class="h-3.5 w-3.5" />
                    </span>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by name or ISBN..."
                           class="w-full rounded-xl border border-border bg-muted/20 dark:bg-slate-900/50 py-2 pl-9 pr-3 text-xs text-foreground placeholder:text-muted-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-all duration-200">
                </div>

                <!-- Category Dropdown -->
                <div class="min-w-[150px]">
                    <select name="category" onchange="this.form.submit()"
                            class="w-full rounded-xl border border-border bg-white dark:bg-slate-800 px-3 py-2 text-xs font-semibold text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-all duration-200 cursor-pointer">
                        <option value="">All categories</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->slug }}" @selected(request('category') === $c->slug)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Subject Dropdown -->
                <div class="min-w-[150px]">
                    <select name="subject" onchange="this.form.submit()"
                            class="w-full rounded-xl border border-border bg-white dark:bg-slate-800 px-3 py-2 text-xs font-semibold text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-all duration-200 cursor-pointer">
                        <option value="">All subjects</option>
                        @foreach($subjects as $subject)
                            <option value="{{ $subject->slug }}" @selected(request('subject') === $subject->slug)>{{ $subject->name }}</option>
                            @foreach($subject->children as $child)
                                <option value="{{ $child->slug }}" @selected(request('subject') === $child->slug)>&nbsp;&nbsp;{{ $child->name }}</option>
                            @endforeach
                        @endforeach
                    </select>
                </div>

                <!-- Clear filters button -->
                @if(request('search') || request('category') || request('subject'))
                    <a href="{{ route('books.index', ['sort' => request('sort')]) }}" 
                       class="inline-flex h-9 items-center justify-center gap-1.5 rounded-xl px-3 text-xs font-bold text-muted-foreground hover:text-foreground hover:bg-muted/80 dark:hover:bg-slate-800 transition whitespace-nowrap">
                        <svg class="h-3 w-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                        <span>Clear filters</span>
                    </a>
                @endif
            </div>

            <!-- Right sorting tabs side -->
            <div class="flex items-center rounded-xl bg-slate-100 dark:bg-slate-800 p-0.5 border border-border self-start lg:self-center">
                @if($isMember)
                    <a href="{{ route('books.index', array_merge(request()->query(), ['sort' => 'borrowed'])) }}" 
                       class="rounded-lg px-3 py-1 text-xs font-bold transition-all duration-200 select-none {{ request('sort', 'borrowed') === 'borrowed' ? 'bg-white dark:bg-slate-900 text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">
                        Recent
                    </a>
                    <a href="{{ route('books.index', array_merge(request()->query(), ['sort' => 'latest'])) }}"
                       class="rounded-lg px-3 py-1 text-xs font-bold transition-all duration-200 select-none {{ request('sort') === 'latest' ? 'bg-white dark:bg-slate-900 text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">
                        Latest
                    </a>
                    <a href="{{ route('books.index', array_merge(request()->query(), ['sort' => 'name'])) }}" 
                       class="rounded-lg px-3 py-1 text-xs font-bold transition-all duration-200 select-none {{ request('sort') === 'name' ? 'bg-white dark:bg-slate-900 text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">
                        Title A-Z
                    </a>
                @else
                    <a href="{{ route('books.index', array_merge(request()->query(), ['sort' => 'latest'])) }}" 
                       class="rounded-lg px-3 py-1 text-xs font-bold transition-all duration-200 select-none {{ request('sort') !== 'name' ? 'bg-white dark:bg-slate-900 text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">
                        Latest
                    </a>
                    <a href="{{ route('books.index', array_merge(request()->query(), ['sort' => 'name'])) }}" 
                       class="rounded-lg px-3 py-1 text-xs font-bold transition-all duration-200 select-none {{ request('sort') === 'name' ? 'bg-white dark:bg-slate-900 text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">
                        Title A-Z
                    </a>
                @endif
            </div>
        </form>
    </div>

    @if($isMember && $preferredTopRatedBooks->isNotEmpty())
        <div class="mb-8 border-b border-border pb-8">
            <div class="mb-4 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-foreground tracking-tight">Highly Rated For You</h2>
                    <p class="text-xs text-muted-foreground mt-0.5">Top-rated books in genres from your borrows and reviews.</p>
                </div>
                <a href="{{ route('recommendations') }}" class="text-[11px] font-bold text-muted-foreground hover:text-foreground transition">
                    More picks &rarr;
                </a>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-6">
                @foreach($preferredTopRatedBooks as $book)
                    <article class="group relative flex flex-row items-center library-card overflow-hidden transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md bg-card rounded-2xl border border-border">
                        <!-- Cover Image -->
                        <div class="relative w-28 shrink-0 bg-slate-50 dark:bg-slate-900 border-r border-border self-stretch flex items-center justify-center overflow-hidden">
                            @include('partials.book-cover', [
                                'cover_image' => $book->cover_image,
                                'title' => $book->title,
                                'genre' => $book->genre,
                                'imgClass' => 'h-full w-full object-cover transition duration-300 group-hover:scale-105'
                            ])
                            <span class="absolute top-2.5 left-2.5 rounded-full bg-amber-50 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-amber-700 border border-amber-200 z-10">
                                {{ number_format((float) ($book->reviews_avg_rating ?? $book->avg_rating), 1) }} stars
                            </span>

                            <!-- Copies overlay at bottom-right -->
                            <div class="absolute bottom-1.5 right-1.5 rounded-md bg-black/60 px-2 py-0.5 text-[10px] font-mono font-bold text-white/90 backdrop-blur-sm z-10">
                                {{ $book->available_copies }}/{{ $book->total_copies }} copies
                            </div>
                        </div>

                        <div class="p-3.5 flex flex-col flex-grow">
                            <div class="flex-1 min-w-0">
                                <h3 class="font-serif font-bold text-[13px] text-foreground leading-tight group-hover:text-primary transition duration-200 truncate" title="{{ $book->title }}">
                                    <a href="{{ route('books.show', $book) }}" class="after:absolute after:inset-0 focus:outline-none block truncate">
                                        {{ $book->title }}
                                    </a>
                                </h3>
                                <p class="text-[11px] text-muted-foreground mt-0.5 truncate">
                                    @foreach($book->authors as $idx => $a)
                                        <a href="{{ route('books.by-author', $a) }}" class="relative z-10 hover:text-foreground transition">{{ $a->name }}</a>@if($idx < $book->authors->count() - 1), @endif
                                    @endforeach
                                    @if($book->authors->isEmpty()){{ $book->author }}@endif
                                </p>
                            </div>
                            <div class="relative z-10 pt-2.5 border-t border-border flex flex-wrap items-center gap-x-2 text-[10px] text-muted-foreground font-sans">
                                <span class="font-semibold truncate max-w-[50%]">{{ $book->subjects->first()?->name ?? ($book->genre ?: 'General') }}</span>
                                <span class="font-mono ml-auto whitespace-nowrap">{{ $book->reviews_count }} ratings</span>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Catalog Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-6">
        @forelse($books as $book)
            <article class="group relative flex flex-col library-card overflow-hidden transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-primary/5 bg-card rounded-2xl border border-border">
                <!-- Cover Image Card -->
                <div class="relative aspect-[2/3] w-full bg-slate-50 dark:bg-slate-900 overflow-hidden flex items-center justify-center">
                    @include('partials.book-cover', [
                        'cover_image' => $book->cover_image,
                        'title' => $book->title,
                        'genre' => $book->genre,
                        'imgClass' => 'w-full h-full object-cover transition duration-500 group-hover:scale-110'
                    ])

                    <!-- Status Badge Overlay -->
                    <div class="absolute top-2 left-2 z-10">
                        @if(in_array($book->ai_status, ['pending', 'processing'], true))
                            <span class="inline-flex items-center justify-center gap-1 rounded-full bg-blue-50 dark:bg-blue-950/60 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-blue-700 dark:text-blue-400 border border-blue-200/50 dark:border-blue-900/50 leading-none">
                                <x-icon name="spinner" class="h-3 w-3 animate-spin" />
                                Processing...
                            </span>
                        @else
                            @include('partials.stock-badge', [
                                'book' => $book,
                                'baseClass' => 'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider shadow-sm backdrop-blur-md'
                            ])
                        @endif
                    </div>
                    
                    <!-- Copies Overlay -->
                    <div class="absolute bottom-2 right-2 z-10 rounded-md bg-black/60 px-2 py-0.5 text-[10px] font-mono font-bold text-white shadow-sm backdrop-blur-md">
                        {{ $book->available_copies }}/{{ $book->total_copies }} copies
                    </div>
                </div>


                <!-- Card Info -->
                <div class="p-3.5 flex flex-col flex-grow">
                    <div class="flex-1 min-w-0">
                        <h3 class="font-serif font-bold text-[13px] text-foreground leading-tight group-hover:text-primary transition duration-200 truncate" title="{{ $book->title }}">
                            <a href="{{ route('books.show', $book) }}" class="after:absolute after:inset-0 focus:outline-none block truncate">
                                {{ $book->title }}
                            </a>
                        </h3>
                        <p class="text-[11px] text-muted-foreground mt-0.5 truncate">
                            @foreach($book->authors as $idx => $a)
                                <a href="{{ route('books.by-author', $a) }}" class="relative z-10 hover:text-foreground transition">{{ $a->name }}</a>@if($idx < $book->authors->count() - 1), @endif
                            @endforeach
                            @if($book->authors->isEmpty()){{ $book->author }}@endif
                        </p>
                    </div>

                    <div class="relative z-10 pt-2.5 border-t border-border text-[10px] text-muted-foreground font-sans">
                        <div class="flex flex-wrap gap-1">
                            @forelse($book->subjects->take(2) as $subject)
                                <a href="{{ route('books.index', ['subject' => $subject->slug]) }}" class="rounded-md bg-blue-50 dark:bg-blue-950/30 px-1.5 py-0.5 font-bold text-primary hover:bg-blue-100 transition">{{ $subject->name }}</a>
                            @empty
                                <span class="font-semibold truncate">{{ $book->genre ?: 'General' }}</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <div class="col-span-full py-16 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-primary/10 text-primary">
                    <x-icon name="book" class="h-7 w-7" />
                </div>
                <h2 class="mt-4 text-base font-bold text-foreground">No catalog results</h2>
                <p class="mt-1 text-sm text-muted-foreground">Try another title, author, or ISBN.</p>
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
