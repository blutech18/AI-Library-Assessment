@extends('layouts.app')
@section('title', 'Book Reports')

@section('content')
@php
    $filters = $filters ?? ['search' => '', 'reason' => 'all', 'date_filter' => 'all', 'sort' => 'latest'];
    $hasFilters = $filters['search'] !== ''
        || $filters['reason'] !== 'all'
        || $filters['date_filter'] !== 'all'
        || $filters['sort'] !== 'latest';

    $reasonOptions = [
        'all' => 'All reasons',
        'Damaged' => 'Damaged',
        'Incorrect Info' => 'Incorrect Info',
        'Missing Pages' => 'Missing Pages',
        'Other' => 'Other',
    ];

    $dateOptions = [
        'all' => 'Any date',
        'today' => 'Today',
        'week' => 'This week',
        'month' => 'This month',
        'older' => 'Older than this month',
    ];

    $sortOptions = [
        'latest' => 'Newest first',
        'oldest' => 'Oldest first',
    ];

    $statCards = [
        ['label' => 'Total Reports', 'value' => number_format($stats['total'] ?? 0), 'hint' => 'All submitted flags', 'tone' => 'from-rose-500 to-red-500', 'surface' => 'bg-rose-50/80 dark:bg-rose-950/20 border-rose-200/70 dark:border-rose-900/40'],
        ['label' => 'This Month', 'value' => number_format($stats['this_month'] ?? 0), 'hint' => 'Recent activity', 'tone' => 'from-orange-500 to-amber-500', 'surface' => 'bg-orange-50/80 dark:bg-orange-950/20 border-orange-200/70 dark:border-orange-900/40'],
        ['label' => 'With Details', 'value' => number_format($stats['with_details'] ?? 0), 'hint' => 'Includes notes', 'tone' => 'from-blue-500 to-indigo-500', 'surface' => 'bg-blue-50/80 dark:bg-blue-950/20 border-blue-200/70 dark:border-blue-900/40'],
        ['label' => 'Unique Books', 'value' => number_format($stats['unique_books'] ?? 0), 'hint' => 'Distinct titles', 'tone' => 'from-emerald-500 to-teal-500', 'surface' => 'bg-emerald-50/80 dark:bg-emerald-950/20 border-emerald-200/70 dark:border-emerald-900/40'],
    ];
@endphp

<div class="space-y-6 mb-6">
    <div class="rounded-3xl border border-border bg-card shadow-sm">
        <div class="px-6 py-6 sm:px-8 sm:py-7">
        <div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-600 shadow-inner dark:bg-rose-950/40 dark:text-rose-300">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-8.1 14A2 2 0 003.92 21h16.16a2 2 0 001.73-3.14l-8.1-14a2 2 0 00-3.46 0z" />
                    </svg>
                </div>
                <div class="flex flex-col">
                    <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-muted-foreground">Operations Monitor</p>
                    <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-foreground">Book Reports</h1>
                    <p class="mt-1 text-sm font-medium text-muted-foreground">Track member-submitted reports about damaged, incomplete, or incorrect books.</p>
                </div>
            </div>
            <div class="shrink-0 self-start sm:self-auto sm:pl-8 sm:pt-1">
                <a href="{{ route('reports.index', request()->query()) }}"
                   class="inline-flex h-10 items-center gap-2 rounded-xl border border-slate-700/70 bg-slate-950/40 px-3.5 text-xs font-bold text-slate-100 shadow-sm transition hover:border-slate-500 hover:bg-slate-900">
                    <svg class="h-4 w-4 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 4.5v6h6M19.5 19.5v-6h-6" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5a7.5 7.5 0 0112.69-5.31L19.5 10.5M19.5 13.5a7.5 7.5 0 01-12.69 5.31L4.5 13.5" />
                    </svg>
                    <span>Refresh</span>
                </a>
            </div>
        </div>
        </div>
    </div>

    <div class="grid gap-5 grid-cols-1 sm:grid-cols-2 lg:grid-cols-4">
        @foreach($statCards as $card)
            <div class="rounded-2xl border p-6 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-lg {{ $card['surface'] }}">
                <div class="flex items-start justify-between gap-4">
                    <span class="flex h-[42px] w-[42px] shrink-0 items-center justify-center rounded-[14px] bg-gradient-to-br {{ $card['tone'] }} text-white shadow-md">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-8.1 14A2 2 0 003.92 21h16.16a2 2 0 001.73-3.14l-8.1-14a2 2 0 00-3.46 0z" />
                        </svg>
                    </span>
                    <span class="library-chip bg-white/70 text-foreground dark:bg-black/20">{{ $card['hint'] }}</span>
                </div>
                <p class="mt-5 text-[10px] font-bold uppercase tracking-wider text-muted-foreground">{{ $card['label'] }}</p>
                <p class="mt-2 text-3xl font-extrabold text-foreground">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="rounded-3xl border border-border bg-card shadow-sm">
        <div class="p-5 text-card-foreground sm:p-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-muted-foreground">Filter reports</p>
                <h2 class="mt-1 text-base font-extrabold text-foreground">Review submission queue</h2>
            </div>
            <div class="flex flex-wrap gap-2.5">
                @foreach($reasonOptions as $value => $label)
                    @php $active = $filters['reason'] === $value; @endphp
                    <a href="{{ route('reports.index', array_merge(request()->except('page'), ['reason' => $value])) }}"
                       class="inline-flex min-h-10 items-center gap-2 rounded-xl border px-3 text-xs font-extrabold transition hover:-translate-y-0.5 hover:shadow-sm {{ $active ? 'border-rose-500 bg-rose-500 text-white' : 'border-border bg-muted/40 text-foreground hover:bg-muted' }}">
                        <span>{{ $label }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        <form method="GET" action="{{ route('reports.index') }}" class="mt-5 grid gap-4 grid-cols-1 sm:grid-cols-2 xl:grid-cols-[minmax(260px,1fr)_170px_180px_150px_auto]">
            <input type="hidden" name="reason" value="{{ $filters['reason'] }}">

            <label class="block">
                <span class="mb-1.5 block text-xs font-bold text-muted-foreground">Search</span>
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Book, reporter, note..."
                           class="min-h-11 w-full rounded-xl border border-border bg-background pl-9 pr-3 text-sm font-medium text-foreground outline-none transition placeholder:text-muted-foreground/70 focus:border-primary focus:ring-2 focus:ring-primary/15">
                </div>
            </label>

            <label class="block">
                <span class="mb-1.5 block text-xs font-bold text-muted-foreground">Date</span>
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
                <button type="submit" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-xl bg-primary px-4 text-sm font-bold text-primary-foreground shadow-sm shadow-primary/20 transition hover:opacity-90 xl:flex-none">Apply</button>
                <a href="{{ route('reports.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-border bg-background px-4 text-sm font-bold text-foreground transition hover:bg-muted {{ $hasFilters ? '' : 'pointer-events-none opacity-50' }}">Clear</a>
            </div>
        </form>
        </div>
    </div>

    @if($reports->isEmpty())
        <div class="flex min-h-[320px] flex-col items-center justify-center rounded-3xl border border-dashed border-border bg-card px-6 py-24 text-center shadow-sm">
            <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-rose-50 text-rose-500 shadow-sm dark:bg-rose-950/80 dark:text-rose-300">
                <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-8.1 14A2 2 0 003.92 21h16.16a2 2 0 001.73-3.14l-8.1-14a2 2 0 00-3.46 0z" />
                </svg>
            </div>
            <h3 class="text-base font-extrabold text-foreground">{{ $hasFilters ? 'No reports found' : 'No reports yet' }}</h3>
            <p class="mx-auto mt-1 max-w-sm text-xs leading-relaxed text-muted-foreground">
                {{ $hasFilters ? 'Try adjusting the reason, date range, or search term.' : 'When members report a book, the submission queue will appear here.' }}
            </p>
        </div>
    @else
        <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
            @foreach($reports as $report)
                @php
                    $reporterName = $report->user->name ?? 'Member';
                    $initials = \Illuminate\Support\Str::of($reporterName)
                        ->explode(' ')
                        ->filter()
                        ->map(fn ($p) => mb_substr($p, 0, 1))
                        ->take(2)
                        ->implode('');
                @endphp
                <div class="group overflow-hidden rounded-2xl border border-border bg-card p-6 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-lg hover:shadow-rose-500/5">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-extrabold text-slate-700 shadow-sm ring-1 ring-border/80 dark:bg-slate-800/80 dark:text-slate-300">
                                {{ $initials ?: 'M' }}
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold leading-tight text-foreground">{{ $reporterName }}</p>
                                <p class="mt-0.5 text-[10px] font-bold text-muted-foreground">{{ $report->created_at->diffForHumans() }}</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center rounded-xl bg-rose-100 px-2.5 py-1.5 text-[11px] font-extrabold text-rose-700 dark:bg-rose-900/30 dark:text-rose-300">
                            {{ $report->reason }}
                        </span>
                    </div>

                    <div class="mt-5 rounded-xl border border-border/60 bg-muted/30 p-5">
                        <a href="{{ route('books.show', $report->book) }}" class="text-sm font-extrabold text-foreground transition hover:text-primary">
                            {{ $report->book->title ?? 'Untitled book' }}
                        </a>
                        <p class="mt-1 text-xs text-muted-foreground">{{ $report->book->author ?? 'Unknown author' }} @if($report->book->isbn) &middot; ISBN {{ $report->book->isbn }} @endif</p>
                    </div>

                    @if($report->details)
                        <div class="mt-5 rounded-xl border border-border/60 bg-background p-5">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-muted-foreground">Details</p>
                            <p class="mt-2 text-[13px] leading-relaxed text-foreground/90 break-words">{{ $report->details }}</p>
                        </div>
                    @endif

                    <div class="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-border/60 pt-5">
                        <a href="{{ route('books.show', $report->book) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-border bg-background px-3 py-2 text-xs font-bold text-foreground transition hover:bg-muted">
                            Open Book
                        </a>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">
                            Reporter: {{ $report->user->email ?? 'N/A' }}
                        </span>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="flex justify-center">
            {{ $reports->links() }}
        </div>
    @endif
</div>
@endsection
