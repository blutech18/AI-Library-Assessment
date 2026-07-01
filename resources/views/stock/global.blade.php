@extends('layouts.app')
@section('title', 'Stock Management')

@section('content')

{{-- Page Header --}}
<div class="mb-6 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
    <div>
        <h1 class="text-3xl font-serif font-extrabold tracking-tight text-foreground">Stock Management</h1>
        <p class="text-sm text-muted-foreground mt-1">Track upcoming shipments and shelf availability.</p>
    </div>
    <div class="shrink-0">
        <a href="{{ route('stock.index', request('book_id', \App\Models\Book::first()?->id ?? 0)) }}"
           class="inline-flex items-center gap-2 rounded-xl bg-foreground px-5 py-2.5 text-sm font-semibold text-background hover:opacity-90 transition shadow-sm whitespace-nowrap">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            Add upcoming stock
        </a>
    </div>
</div>

{{-- Summary Stats --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
    {{-- Upcoming --}}
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-5 shadow-sm flex items-center justify-between">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-widest text-muted-foreground mb-1">Upcoming</p>
            <p class="text-4xl font-serif font-bold text-foreground tracking-tight">{{ $stats['upcoming'] }}</p>
        </div>
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-500 dark:text-blue-400 shrink-0">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10" />
            </svg>
        </span>
    </div>

    {{-- New Arrivals --}}
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-5 shadow-sm flex items-center justify-between">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-widest text-muted-foreground mb-1">New Arrivals</p>
            <p class="text-4xl font-serif font-bold text-foreground tracking-tight">{{ $stats['new'] }}</p>
        </div>
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-500 dark:text-emerald-400 shrink-0">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
            </svg>
        </span>
    </div>

    {{-- Available Titles --}}
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-5 shadow-sm flex items-center justify-between">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-widest text-muted-foreground mb-1">Available Titles</p>
            <p class="text-4xl font-serif font-bold text-foreground tracking-tight">{{ $stats['available'] }}</p>
        </div>
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-50 dark:bg-teal-950/40 text-teal-500 dark:text-teal-400 shrink-0">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
        </span>
    </div>

    {{-- Unavailable --}}
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-5 shadow-sm flex items-center justify-between">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-widest text-muted-foreground mb-1">Unavailable</p>
            <p class="text-4xl font-serif font-bold text-foreground tracking-tight">{{ $stats['unavailable'] }}</p>
        </div>
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-50 dark:bg-red-950/40 text-red-500 dark:text-red-400 shrink-0">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </span>
    </div>
</div>

{{-- Search --}}
<form method="GET" class="mb-4 flex flex-wrap items-center gap-3">
    <div class="relative">
        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-muted-foreground">
            <x-icon name="search" class="h-4 w-4" />
        </span>
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search title, author, ISBN"
               class="w-60 rounded-xl border border-input bg-background py-2.5 pl-10 pr-3.5 text-sm text-foreground placeholder:text-muted-foreground/60 shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring">
    </div>

    <select name="stock_status" onchange="this.form.submit()"
            class="rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm text-foreground shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring">
        <option value="">All stock statuses</option>
        @foreach(['available','new','upcoming','unavailable'] as $st)
            <option value="{{ $st }}" @selected(request('stock_status') === $st)>{{ ucfirst($st) }}</option>
        @endforeach
    </select>

    <select name="action" onchange="this.form.submit()"
            class="rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm text-foreground shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring">
        <option value="">All actions</option>
        <option value="pending" @selected(request('action') === 'pending')>Mark received (Pending)</option>
        <option value="completed" @selected(request('action') === 'completed')>Completed</option>
    </select>

    <select name="date_filter" onchange="this.form.submit()"
            class="rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm text-foreground shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring">
        <option value="">All dates</option>
        <option value="today" @selected(request('date_filter') === 'today')>Expected/Received Today</option>
        <option value="this_week" @selected(request('date_filter') === 'this_week')>Expected/Received This Week</option>
        <option value="this_month" @selected(request('date_filter') === 'this_month')>Expected/Received This Month</option>
        <option value="overdue" @selected(request('date_filter') === 'overdue')>Overdue Shipments</option>
    </select>

    @if(request('search') || request('stock_status') || request('action') || request('date_filter'))
        <a href="{{ route('stock.global') }}" class="text-sm font-semibold text-muted-foreground transition hover:text-foreground">Clear</a>
    @endif
</form>

<div class="mb-3 text-xs font-bold text-muted-foreground uppercase tracking-wider">
    Found {{ $books->total() }} results
</div>

{{-- Two-column layout: Stock Entries + Stock History --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    {{-- Stock Entries Table (2 cols wide) --}}
    <div class="lg:col-span-2 overflow-hidden rounded-2xl border border-border bg-card text-card-foreground shadow-sm">
        <div class="px-5 py-4 border-b border-border">
            <h2 class="text-base font-bold text-foreground">Stock entries</h2>
        </div>
        <table class="w-full text-sm">
            <thead class="bg-muted text-left text-[10px] font-bold uppercase tracking-wider text-muted-foreground border-b border-border">
                <tr>
                    <th class="px-5 py-3">BOOK</th>
                    <th class="px-4 py-3">QUANTITY</th>
                    <th class="px-4 py-3">EXPECTED</th>
                    <th class="px-4 py-3">RECEIVED</th>
                    <th class="px-4 py-3">STATUS</th>
                    <th class="px-4 py-3 text-right">ACTION</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse($books as $book)
                    @php
                        $latestStock = $book->stocks->sortByDesc('created_at')->first();
                        $pendingStock = $book->stocks->where('status', 'pending')->first();
                        $displayStock = $pendingStock ?? $latestStock;
                    @endphp
                    <tr class="hover:bg-muted/40 transition">
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-8 shrink-0 items-center justify-center overflow-hidden rounded bg-muted border border-border text-muted-foreground">
                                    @if($book->cover_image)
                                        <img src="{{ asset('storage/'.$book->cover_image) }}" alt="" class="h-10 w-full object-cover">
                                    @else
                                        <x-icon name="book" class="h-3.5 w-3.5" />
                                    @endif
                                </div>
                                <a href="{{ route('books.show', $book) }}" class="font-semibold text-foreground hover:text-primary hover:underline transition text-sm leading-tight max-w-[140px] line-clamp-2">{{ $book->title }}</a>
                            </div>
                        </td>
                        <td class="px-4 py-3.5 font-semibold text-foreground/80 text-sm">
                            {{ $displayStock?->quantity ?? $book->total_copies }}
                        </td>
                        <td class="px-4 py-3.5 text-xs text-muted-foreground font-mono">
                            {{ $displayStock?->expected_date?->format('Y-m-d') ?? '—' }}
                        </td>
                        <td class="px-4 py-3.5 text-xs text-muted-foreground font-mono">
                            {{ $displayStock?->received_date?->format('Y-m-d') ?? '—' }}
                        </td>
                        <td class="px-4 py-3.5">
                            @include('partials.stock-badge', ['status' => $book->stock_status])
                        </td>
                        <td class="px-4 py-3.5 text-right">
                            @if($pendingStock)
                                <a href="{{ route('stock.index', $book) }}"
                                   class="inline-flex items-center gap-1 rounded-lg border border-border bg-background px-3 py-1.5 text-xs font-semibold text-foreground hover:bg-muted transition">
                                    Mark received
                                </a>
                            @else
                                <a href="{{ route('stock.index', $book) }}"
                                   class="text-xs font-medium text-muted-foreground hover:text-foreground transition">
                                    Completed
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-8 text-center text-sm text-muted-foreground">No stock entries found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($books->hasPages())
            <div class="px-5 py-4 border-t border-border">{{ $books->links() }}</div>
        @endif
    </div>

    {{-- Stock History Panel (1 col) --}}
    <div class="rounded-2xl border border-border bg-card text-card-foreground shadow-sm p-6">
        <h2 class="text-base font-bold text-foreground">Stock history</h2>
        @php $historyBook = $recentActivity->first()?->book; @endphp
        @if($historyBook)
            <p class="text-xs text-muted-foreground mt-0.5 mb-5">{{ $historyBook->title }}</p>
        @else
            <p class="text-xs text-muted-foreground mt-0.5 mb-5">Recent activity</p>
        @endif

        <div class="space-y-5">
            @forelse($recentActivity as $entry)
                @php
                    $dotColor = match($entry->status) {
                        'received' => 'bg-emerald-500',
                        'pending'  => 'bg-amber-400',
                        'overdue'  => 'bg-red-500',
                        default    => 'bg-blue-500',
                    };
                    if ($entry->received_date && $entry->status === 'received') {
                        $label = 'Available on shelf';
                    } elseif ($entry->status === 'received') {
                        $label = 'Received ' . $entry->quantity . ' copies';
                    } elseif ($entry->status === 'pending') {
                        $label = 'Upcoming delivery confirmed';
                    } else {
                        $label = ucfirst($entry->status) . ' shipment';
                    }
                    $date = ($entry->received_date ?? $entry->expected_date ?? $entry->created_at);
                @endphp
                <div class="flex items-start gap-3">
                    <span class="mt-1 h-2.5 w-2.5 rounded-full {{ $dotColor }} shrink-0"></span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-foreground leading-snug">{{ $label }}</p>
                        @if($entry->book)
                            <p class="text-[11px] text-muted-foreground truncate">{{ $entry->book->title }}</p>
                        @endif
                        <p class="text-[10px] text-muted-foreground mt-0.5">{{ $date ? \Carbon\Carbon::parse($date)->format('M j') : '—' }}</p>
                    </div>
                </div>
            @empty
                <p class="text-xs text-muted-foreground py-2">No recent stock activity.</p>
            @endforelse
        </div>
    </div>

</div>

@endsection
