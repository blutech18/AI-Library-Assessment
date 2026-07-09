@extends('layouts.app')
@section('title', 'Reviews')

@section('content')
@php
    $isStaff = auth()->user()->isStaff();
    $filters = $filters ?? ['search' => '', 'rating' => 'all', 'comment' => 'all', 'date_filter' => 'all', 'sort' => 'latest'];
    $hasFilters = $filters['search'] !== ''
        || $filters['rating'] !== 'all'
        || $filters['comment'] !== 'all'
        || $filters['date_filter'] !== 'all'
        || $filters['sort'] !== 'latest';

    $statCards = [
        [
            'label' => $isStaff ? 'Total Reviews' : 'Your Reviews',
            'value' => number_format($stats['total'] ?? 0),
            'hint' => $isStaff ? 'Library feedback' : 'Shared by you',
            'icon' => 'star',
            'gradient' => 'background: linear-gradient(135deg, #f59e0b 0%, #f97316 100%);',
            'surface' => 'bg-amber-50/80 dark:bg-amber-950/20 border-amber-200/70 dark:border-amber-900/40',
            'chip' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
        ],
        [
            'label' => 'Average Rating',
            'value' => number_format((float) ($stats['average'] ?? 0), 1),
            'hint' => 'Out of 5 stars',
            'icon' => 'chart',
            'gradient' => 'background: linear-gradient(135deg, #3b82f6 0%, #4f46e5 100%);',
            'surface' => 'bg-blue-50/80 dark:bg-blue-950/20 border-blue-200/70 dark:border-blue-900/40',
            'chip' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300',
        ],
        [
            'label' => 'Written Notes',
            'value' => number_format($stats['written'] ?? 0),
            'hint' => 'With comments',
            'icon' => 'document',
            'gradient' => 'background: linear-gradient(135deg, #10b981 0%, #0d9488 100%);',
            'surface' => 'bg-emerald-50/80 dark:bg-emerald-950/20 border-emerald-200/70 dark:border-emerald-900/40',
            'chip' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
        ],
        [
            'label' => 'Five Stars',
            'value' => number_format($stats['five_star'] ?? 0),
            'hint' => 'Top marks',
            'icon' => 'sparkles',
            'gradient' => 'background: linear-gradient(135deg, #8b5cf6 0%, #d946ef 100%);',
            'surface' => 'bg-violet-50/80 dark:bg-violet-950/20 border-violet-200/70 dark:border-violet-900/40',
            'chip' => 'bg-violet-100 text-violet-700 dark:bg-violet-900/40 dark:text-violet-300',
        ],
    ];

    $dateOptions = [
        'all' => 'Any date',
        'today' => 'Today',
        'week' => 'This week',
        'month' => 'This month',
        'older' => 'Older than this month',
    ];

    $commentOptions = [
        'all' => 'All reviews',
        'written' => 'With comments',
        'rating_only' => 'Rating only',
    ];

    $sortOptions = [
        'latest' => 'Newest first',
        'oldest' => 'Oldest first',
        'highest' => 'Highest rated',
        'lowest' => 'Lowest rated',
    ];
@endphp

<div class="space-y-6 mb-6">
    <div class="rounded-3xl border border-border bg-card shadow-sm">
        <div class="px-6 py-6 sm:px-8 sm:py-7">
        <div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-600 shadow-inner dark:bg-amber-950/40 dark:text-amber-300">
                    <x-icon name="star" class="h-6 w-6" />
                </div>
                <div class="flex flex-col">
                    <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-muted-foreground">{{ $isStaff ? 'Feedback Monitor' : 'Reading Journal' }}</p>
                    <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-foreground">{{ $isStaff ? 'Reader Reviews' : 'Your Reviews' }}</h1>
                    <p class="mt-1 text-sm font-medium text-muted-foreground">
                        {{ $isStaff ? 'Review member feedback, ratings, and catalog comments.' : 'Keep track of the books you rated and the notes you left behind.' }}
                    </p>
                </div>
            </div>
            <div class="shrink-0 self-start sm:self-auto sm:pl-8 sm:pt-1">
                <a href="{{ route('reviews.index', request()->query()) }}"
                   class="inline-flex h-10 items-center gap-2 rounded-xl border border-border bg-background px-3.5 text-xs font-bold text-foreground shadow-sm transition hover:border-primary/30 hover:bg-primary/5">
                    <svg class="h-4 w-4 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 4.5v6h6M19.5 19.5v-6h-6" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5a7.5 7.5 0 0112.69-5.31L19.5 10.5M19.5 13.5a7.5 7.5 0 01-12.69 5.31L4.5 13.5" />
                    </svg>
                    <span>Refresh</span>
                </a>
            </div>
        </div>
        </div>
    </div>

    <div class="grid gap-6 grid-cols-1 sm:grid-cols-2 lg:grid-cols-4">
        @foreach($statCards as $card)
            <div class="rounded-2xl border p-7 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-lg {{ $card['surface'] }}">
                <div class="flex items-start justify-between gap-4">
                    <span class="flex h-[42px] w-[42px] shrink-0 items-center justify-center rounded-[14px] text-white" style="{{ $card['gradient'] }} box-shadow: 0 10px 20px rgba(15, 23, 42, 0.12);">
                        <x-icon :name="$card['icon']" class="h-5 w-5" />
                    </span>
                    <span class="library-chip {{ $card['chip'] }}">{{ $card['hint'] }}</span>
                </div>
                <p class="mt-5 text-[10px] font-bold uppercase tracking-wider text-muted-foreground">{{ $card['label'] }}</p>
                <p class="mt-2 text-3xl font-extrabold text-foreground">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="rounded-3xl border border-border bg-card shadow-sm">
        <div class="px-6 py-6 sm:px-7">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-muted-foreground">Filter reviews</p>
                <h2 class="mt-1 text-base font-extrabold text-foreground">{{ $isStaff ? 'Catalog Feedback' : 'Your Reading Notes' }}</h2>
            </div>
            <div class="flex flex-wrap gap-2.5">
                @foreach([5, 4, 3, 2, 1] as $rating)
                    @php $activeRating = $filters['rating'] === (string) $rating; @endphp
                    <a href="{{ route('reviews.index', array_merge(request()->except('page'), ['rating' => $rating])) }}"
                       class="inline-flex min-h-10 items-center gap-2 rounded-xl border px-3 text-xs font-extrabold transition hover:-translate-y-0.5 hover:shadow-sm {{ $activeRating ? 'border-amber-500 bg-amber-500 text-white' : 'border-border bg-muted/40 text-foreground hover:bg-muted' }}">
                        <span>{{ $rating }} Stars</span>
                        <span class="rounded-full {{ $activeRating ? 'bg-white/20 text-white' : 'bg-background text-muted-foreground' }} px-2 py-0.5 text-[11px]">{{ number_format($ratingCounts[$rating] ?? 0) }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        <form method="GET" action="{{ route('reviews.index') }}" class="mt-6 grid gap-5 grid-cols-1 sm:grid-cols-2 xl:grid-cols-[minmax(260px,1fr)_150px_180px_180px_auto]">
            <input type="hidden" name="rating" value="{{ $filters['rating'] }}">

            <label class="block">
                <span class="mb-1.5 block text-xs font-bold text-muted-foreground">Search</span>
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                    <input type="text"
                           name="search"
                           value="{{ $filters['search'] }}"
                           placeholder="{{ $isStaff ? 'Book, member, comment...' : 'Book, author, your note...' }}"
                           class="min-h-11 w-full rounded-xl border border-border bg-background pl-9 pr-3 text-sm font-medium text-foreground outline-none transition placeholder:text-muted-foreground/70 focus:border-primary focus:ring-2 focus:ring-primary/15">
                </div>
            </label>

            <label class="block">
                <span class="mb-1.5 block text-xs font-bold text-muted-foreground">Type</span>
                <select name="comment" class="min-h-11 w-full rounded-xl border border-border bg-background px-3 text-sm font-bold text-foreground outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/15">
                    @foreach($commentOptions as $value => $label)
                        <option value="{{ $value }}" @selected($filters['comment'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <label class="block">
                <span class="mb-1.5 block text-xs font-bold text-muted-foreground">Reviewed</span>
                <select name="date_filter" class="min-h-11 w-full rounded-xl border border-border bg-background px-3 text-sm font-bold text-foreground outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/15">
                    @foreach($dateOptions as $value => $label)
                        <option value="{{ $value }}" @selected($filters['date_filter'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <label class="block">
                <span class="mb-1.5 block text-xs font-bold text-muted-foreground">Sort</span>
                <select name="sort" class="min-h-11 w-full rounded-xl border border-border bg-background px-3 text-sm font-bold text-foreground outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/15">
                    @foreach($sortOptions as $value => $label)
                        <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <div class="flex items-end gap-2">
                <button type="submit" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-xl bg-primary px-4 text-sm font-bold text-primary-foreground shadow-sm shadow-primary/20 transition hover:opacity-90 xl:flex-none">
                    Apply
                </button>
                <a href="{{ route('reviews.index') }}"
                   class="inline-flex min-h-11 items-center justify-center rounded-xl border border-border bg-background px-4 text-sm font-bold text-foreground transition hover:bg-muted {{ $hasFilters ? '' : 'pointer-events-none opacity-50' }}">
                    Clear
                </a>
            </div>
        </form>
        </div>
    </div>

    @if($reviews->isEmpty())
        <div class="flex min-h-[320px] flex-col items-center justify-center rounded-3xl border border-dashed border-border bg-card px-6 py-24 text-center shadow-sm">
            <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-slate-100 text-slate-500 shadow-sm dark:bg-slate-800/80 dark:text-slate-400">
                <x-icon name="star" class="h-8 w-8 opacity-75" />
            </div>
            <h3 class="text-base font-extrabold text-foreground">{{ $hasFilters ? 'No reviews found' : ($isStaff ? 'No reviews yet' : 'No reviews written yet') }}</h3>
            <p class="mx-auto mt-1 max-w-sm text-xs leading-relaxed text-muted-foreground">
                {{ $hasFilters ? 'Try a different rating, date range, or search term.' : ($isStaff ? 'When readers rate catalog books, their reviews will appear here.' : 'Your ratings and notes will appear here after you review a book.') }}
            </p>
        </div>
    @else
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
            @foreach($reviews as $rev)
                @php
                    $reviewerName = $rev->member->user->name ?? 'Member';
                    $initials = \Illuminate\Support\Str::of($reviewerName)
                        ->explode(' ')
                        ->filter()
                        ->map(fn($p) => mb_substr($p, 0, 1))
                        ->take(2)
                        ->implode('');
                    $ratingTone = $rev->rating >= 4
                        ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300'
                        : ($rev->rating <= 2
                            ? 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300'
                            : 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300');
                @endphp
                <div class="group flex min-h-[340px] flex-col overflow-hidden rounded-2xl border border-border bg-card p-7 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-lg hover:shadow-primary/5">
                    <div class="mb-5 flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-extrabold text-slate-700 shadow-sm ring-1 ring-border/80 dark:bg-slate-800/80 dark:text-slate-300">
                                {{ $isStaff ? ($initials ?: 'M') : 'You' }}
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold leading-tight text-foreground">{{ $isStaff ? $reviewerName : 'Your review' }}</p>
                                <p class="mt-0.5 text-[10px] font-bold text-muted-foreground">{{ $rev->created_at->diffForHumans() }}</p>
                            </div>
                        </div>
                        <div class="flex shrink-0 items-center rounded-xl px-2.5 py-1.5 shadow-sm {{ $ratingTone }}">
                            <x-icon name="star" class="h-3.5 w-3.5" />
                            <span class="ml-1 text-[11px] font-extrabold">{{ number_format($rev->rating, 1) }}</span>
                        </div>
                    </div>

                    <div class="mb-5 min-h-[104px] flex-1 rounded-xl border border-border/60 bg-muted/30 p-5">
                        @if($rev->comment)
                            <p class="text-[13px] leading-relaxed text-foreground/90 break-words">"{{ Str::limit($rev->comment, 240) }}"</p>
                        @else
                            <p class="text-[13px] italic leading-relaxed text-muted-foreground">{{ $isStaff ? 'No written comment provided. Star rating only.' : 'You left a star rating without a written note.' }}</p>
                        @endif
                    </div>

                    <div class="mt-auto border-t border-border/60 pt-5">
                        <a href="{{ route('books.show', $rev->book) }}" class="-mx-2 flex items-center gap-3.5 rounded-xl p-2 transition hover:bg-muted/80 group/book">
                            <div class="h-14 w-10 shrink-0 overflow-hidden rounded-md bg-muted shadow-sm ring-1 ring-border/50">
                                @include('partials.book-cover', [
                                    'cover_image' => $rev->book->cover_image,
                                    'title' => $rev->book->title,
                                    'genre' => $rev->book->genre,
                                    'imgClass' => 'h-full w-full object-cover transition duration-500 group-hover/book:scale-110'
                                ])
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-extrabold text-foreground transition group-hover/book:text-primary">{{ $rev->book->title }}</p>
                                <p class="mt-1 truncate text-[10px] font-medium text-muted-foreground">{{ $rev->book->author }}</p>
                            </div>
                            <div class="shrink-0 pr-1 opacity-0 transition-opacity group-hover/book:opacity-100">
                                <x-icon name="chevron-right" class="h-4 w-4 text-primary" />
                            </div>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="flex justify-center">
            {{ $reviews->links() }}
        </div>
    @endif
</div>
@endsection
