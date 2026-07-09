@extends('layouts.app')
@section('title', 'Stock Management')

@section('content')
<div class="space-y-5" x-data="{ 
    selectedBooks: [], 
    showAdvancedFilters: false,
    allChecked: false,
    deleteOpen: false,
    confirmPassword: '',
    toggleAll() {
        this.allChecked = !this.allChecked;
        if (this.allChecked) {
            this.selectedBooks = [{{ $books->map(fn($b) => $b->id)->implode(',') }}];
        } else {
            this.selectedBooks = [];
        }
    }
}">

    @if(session('status'))
        <div class="rounded-2xl border border-emerald-200 dark:border-emerald-900/40 bg-emerald-50 dark:bg-emerald-950/20 px-5 py-4 text-sm font-semibold text-emerald-800 dark:text-emerald-400 shadow-sm">
            {{ session('status') }}
        </div>
    @endif
    @if($errors->any())
        <div class="rounded-2xl border border-red-200 dark:border-red-900/30 bg-red-50 dark:bg-red-900/20 px-5 py-4 text-sm font-semibold text-red-700 dark:text-red-400 shadow-sm">
            {{ $errors->first() }}
        </div>
    @endif

    <!-- Page Header -->
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        @if($tab === 'books')
            <div>
                <h1 class="text-xl font-extrabold tracking-tight text-foreground">Inventory</h1>
                <p class="text-[11px] text-muted-foreground mt-0.5 font-medium font-sans">
                    Manage inventory, copy counts, and availability across your library.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <button @click="alert('Exporting inventory data...')" class="inline-flex items-center gap-1.5 rounded-xl border border-border bg-card px-3.5 py-2 text-xs font-bold text-foreground hover:bg-accent transition-all duration-200 shadow-sm">
                    <svg class="h-3.5 w-3.5 text-muted-foreground" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    Export
                </button>
                <a href="{{ route('stock.index', request('book_id', \App\Models\Book::first()?->id ?? 0)) }}"
                   class="inline-flex items-center gap-1.5 rounded-xl bg-primary text-primary-foreground hover:opacity-90 px-3.5 py-2 text-xs font-bold text-white shadow-sm transition-all duration-200">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    Add Copies
                </a>
            </div>
        @else
            <div>
                <h1 class="text-xl font-extrabold tracking-tight text-foreground">Overdues & Fines Management</h1>
                <p class="text-[11px] text-muted-foreground mt-0.5 font-medium font-sans">
                    Track accumulated fines, overdue loan collections, and outstanding member balances.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('borrows.return') }}"
                   class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 text-white hover:bg-emerald-500 px-3.5 py-2 text-xs font-bold shadow-sm transition-all duration-200">
                    <x-icon name="borrows" class="h-3.5 w-3.5" />
                    Process Returns
                </a>
            </div>
        @endif
    </div>

    <!-- 4 KPI/Stats Cards Row -->
    @if($tab === 'books')
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <!-- Card 1: Total Titles (Blue) -->
        <div class="relative overflow-hidden rounded-2xl border border-blue-500/20 bg-gradient-to-br from-blue-500 to-indigo-600 p-5 text-white shadow-lg shadow-blue-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-blue-500/30 flex flex-col justify-between min-h-[120px] group">
            <div class="relative z-10">
                <p class="text-[10px] font-extrabold uppercase tracking-widest text-white/80">Total Titles</p>
                <p class="text-3xl font-black tracking-tight mt-1">{{ \App\Models\Book::count() }}</p>
            </div>
            <div class="relative z-10 flex items-center mt-3">
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500 px-2.5 py-0.5 text-[10px] font-extrabold text-white shadow-sm ring-1 ring-white/10">
                    <svg class="h-2.5 w-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                    </svg>
                    +4.2%
                </span>
                <span class="ml-2 text-[10px] font-medium text-white/75">Last 7 days</span>
            </div>
        </div>

        <!-- Card 2: Total Copies (Purple) -->
        <div class="relative overflow-hidden rounded-2xl border border-purple-500/20 bg-gradient-to-br from-purple-500 to-fuchsia-600 p-5 text-white shadow-lg shadow-purple-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-purple-500/30 flex flex-col justify-between min-h-[120px] group">
            <div class="relative z-10">
                <p class="text-[10px] font-extrabold uppercase tracking-widest text-white/80">Total Copies</p>
                <p class="text-3xl font-black tracking-tight mt-1">{{ \App\Models\Book::sum('total_copies') }}</p>
            </div>
            <div class="relative z-10 flex items-center mt-3">
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500 px-2.5 py-0.5 text-[10px] font-extrabold text-white shadow-sm ring-1 ring-white/10">
                    <svg class="h-2.5 w-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                    </svg>
                    +12.5%
                </span>
                <span class="ml-2 text-[10px] font-medium text-white/75">Last 7 days</span>
            </div>
        </div>

        <!-- Card 3: Available Copies (Orange) -->
        <div class="relative overflow-hidden rounded-2xl border border-amber-500/20 bg-gradient-to-br from-amber-500 to-orange-600 p-5 text-white shadow-lg shadow-amber-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-amber-500/30 flex flex-col justify-between min-h-[120px] group">
            <div class="relative z-10">
                <p class="text-[10px] font-extrabold uppercase tracking-widest text-white/80">Available Copies</p>
                <p class="text-3xl font-black tracking-tight mt-1">{{ \App\Models\Book::sum('available_copies') }}</p>
            </div>
            <div class="relative z-10 flex items-center mt-3">
                <span class="inline-flex items-center gap-1 rounded-full bg-rose-500 px-2.5 py-0.5 text-[10px] font-extrabold text-white shadow-sm ring-1 ring-white/10">
                    <svg class="h-2.5 w-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                    </svg>
                    -1.4%
                </span>
                <span class="ml-2 text-[10px] font-medium text-white/75">Last 7 days</span>
            </div>
        </div>

        <!-- Card 4: Incoming Copies (Pink/Red) -->
        <div class="relative overflow-hidden rounded-2xl border border-rose-500/20 bg-gradient-to-br from-rose-500 to-pink-600 p-5 text-white shadow-lg shadow-rose-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-rose-500/30 flex flex-col justify-between min-h-[120px] group">
            <div class="relative z-10">
                <p class="text-[10px] font-extrabold uppercase tracking-widest text-white/80">Incoming Copies</p>
                <p class="text-3xl font-black tracking-tight mt-1">{{ \App\Models\BookStock::where('status', 'pending')->sum('quantity') }}</p>
            </div>
            <div class="relative z-10 flex items-center mt-3">
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500 px-2.5 py-0.5 text-[10px] font-extrabold text-white shadow-sm ring-1 ring-white/10">
                    <svg class="h-2.5 w-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                    </svg>
                    +2.1%
                </span>
                <span class="ml-2 text-[10px] font-medium text-white/75">Last 7 days</span>
            </div>
        </div>
    </div>
    @endif

    @if($tab === 'overdue')
    <!-- Fine & Overdue Summary Row -->
    <div class="grid gap-5 lg:grid-cols-3 mb-5">
        <!-- Fine Summary Card -->
        <div class="rounded-2xl border border-border bg-card p-5 shadow-sm min-w-0">
            <h2 class="text-base font-bold text-foreground mb-3 flex items-center gap-1.5 font-serif">
                <x-icon name="credit-card" class="h-4.5 w-4.5 text-muted-foreground" />
                <span>Fine Summary</span>
            </h2>
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-semibold text-muted-foreground">Overdue fines</span>
                    <span class="text-xl font-extrabold text-[#DC2626]">{{ library_money($fineStats['fines']['overdue']) }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-sm font-semibold text-muted-foreground">Outstanding</span>
                    <span class="text-xl font-extrabold text-foreground">{{ library_money($fineStats['fines']['outstanding']) }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-sm font-semibold text-muted-foreground">Collected</span>
                    <span class="text-xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ library_money($fineStats['fines']['paid']) }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-sm font-semibold text-muted-foreground">Adjustments</span>
                    <span class="text-xl font-extrabold {{ $fineStats['fines']['adjustments'] >= 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                        {{ $fineStats['fines']['adjustments'] >= 0 ? '+' : '-' }}{{ library_money(abs($fineStats['fines']['adjustments'])) }}
                    </span>
                </div>
                <div class="rounded-xl bg-muted p-3 text-center text-xs font-semibold text-muted-foreground">
                    Assessed total: <span class="font-bold text-foreground">{{ library_money($fineStats['fines']['assessed']) }}</span>
                </div>
            </div>
        </div>

        <!-- Overdue Summary Card -->
        <div id="overdue-summary" class="rounded-2xl border border-border bg-card p-5 shadow-sm min-w-0 lg:col-span-2 scroll-mt-6">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-base font-bold text-foreground flex items-center gap-1.5 font-serif">
                    <x-icon name="calendar" class="h-4.5 w-4.5 text-muted-foreground" />
                    <span>Overdue Summary</span>
                </h2>
                <a href="{{ route('borrows.return') }}" class="text-xs font-bold text-primary">Process returns</a>
            </div>
            <div class="overflow-x-auto">
                <table class="library-data-table w-full text-left text-xs border-collapse">
                    <thead class="border-b border-border bg-muted text-[10px] font-bold uppercase tracking-wider text-muted-foreground">
                        <tr>
                            <th class="px-3 py-2">Book</th>
                            <th class="px-3 py-2">Member</th>
                            <th class="px-3 py-2">Due Date</th>
                            <th class="px-3 py-2 text-right">Fine</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse($fineStats['overdue_alerts']->take(3) as $b)
                            <tr class="hover:bg-muted/45">
                                <td class="px-3 py-2.5 font-bold text-foreground truncate max-w-[150px]">{{ $b->book->title ?? 'Untitled' }}</td>
                                <td class="px-3 py-2.5">
                                    <p class="font-semibold text-foreground">{{ $b->member->user->name ?? 'Member' }}</p>
                                </td>
                                <td class="px-3 py-2.5 font-mono text-xs text-[#DC2626]">{{ optional($b->due_date)->format('M j, Y') }}</td>
                                <td class="px-3 py-2.5 text-right font-bold text-[#DC2626]">{{ library_money($b->live_fine_amount) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-3 py-5 text-center text-xs text-muted-foreground font-semibold">
                                    No active overdue books.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Outstanding Fines by Member Card -->
    <div class="rounded-2xl border border-border bg-card p-5 shadow-sm min-w-0">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-base font-bold text-foreground flex items-center gap-1.5 font-serif">
                <x-icon name="users" class="h-4.5 w-4.5 text-muted-foreground" />
                <span>Outstanding Member Balances</span>
            </h2>
            <span class="library-chip bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 font-bold">
                {{ $fineStats['fines']['members_with_balance'] }} members
            </span>
        </div>
        <div class="overflow-x-auto">
            <table class="library-data-table w-full text-left text-xs border-collapse">
                <thead class="border-b border-border bg-muted text-[10px] font-bold uppercase tracking-wider text-muted-foreground">
                    <tr>
                        <th class="px-3 py-2">Member</th>
                        <th class="px-3 py-2">Code</th>
                        <th class="px-3 py-2 text-right">Outstanding Balance</th>
                        <th class="px-3 py-2 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse(\App\Models\Member::with('user')->get()->filter(fn($m) => $m->live_fine_total > 0)->take(5) as $m)
                        <tr class="hover:bg-muted/45">
                            <td class="px-3 py-2.5 font-bold text-foreground">{{ $m->user->name ?? 'Member' }}</td>
                            <td class="px-3 py-2.5 font-mono text-muted-foreground">{{ $m->member_code }}</td>
                            <td class="px-3 py-2.5 text-right font-bold text-[#DC2626]">{{ library_money($m->live_fine_total) }}</td>
                            <td class="px-3 py-2.5 text-right">
                                <a href="{{ route('members.show', $m) }}" class="text-xs font-bold text-primary hover:underline">View Profile</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-3 py-5 text-center text-xs text-muted-foreground font-semibold">
                                No members with outstanding balances.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif

    @if($tab === 'books')
    <!-- Stock Activity Section -->
    <div class="mb-5 rounded-xl border border-border bg-card p-5 shadow-sm transition-all duration-200">
        <h2 class="text-xs font-bold text-foreground uppercase tracking-wider mb-3">Recent Stock Activity</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            @forelse($recentActivity->take(4) as $entry)
                @php
                    $dotColor = match($entry->status) {
                        'received' => 'bg-emerald-500',
                        'pending'  => 'bg-amber-400',
                        'overdue'  => 'bg-amber-500',
                        default    => 'bg-blue-500',
                    };
                    $label = $entry->status === 'received' 
                        ? 'Received ' . $entry->quantity . ' copies' 
                        : 'Upcoming shipment';
                    $date = ($entry->received_date ?? $entry->expected_date ?? $entry->created_at);
                @endphp
                <div class="flex items-start gap-2.5 p-3 rounded-lg bg-slate-50 dark:bg-slate-900/50 border border-border transition-all duration-200 hover:border-slate-300 dark:hover:border-slate-700">
                    <span class="mt-2 h-1.5 w-1.5 rounded-full {{ $dotColor }} shrink-0"></span>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-foreground leading-tight truncate">
                            {{ $label }}
                        </p>
                        @if($entry->book)
                            <p class="text-xs text-muted-foreground truncate mt-1">
                                {{ $entry->book->title }}
                            </p>
                        @endif
                        <p class="text-[10px] text-muted-foreground/80 mt-1 font-mono">
                            {{ $date ? \Carbon\Carbon::parse($date)->diffForHumans() : '—' }}
                        </p>
                    </div>
                </div>
            @empty
                <div class="col-span-4 py-2 text-center text-[10px] font-bold text-muted-foreground">
                    No recent stock log.
                </div>
            @endforelse
        </div>
    </div>

    <!-- Search, Filters and Status Tabs Header -->
    <div class="flex flex-col gap-3 mb-4">
        <form method="GET" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <!-- Left inputs side -->
            <div class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-muted-foreground">
                        <x-icon name="search" class="h-3.5 w-3.5" />
                    </span>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search books, ISBN, or author"
                           class="w-60 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 py-2 pl-9 pr-3 text-xs text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:border-[#2f54eb] focus:outline-none focus:ring-1 focus:ring-[#2f54eb] shadow-sm transition-all duration-200">
                </div>

                <button type="button" @click="showAdvancedFilters = !showAdvancedFilters" class="inline-flex items-center gap-1 rounded-xl border border-border bg-card px-3 py-2 text-xs font-bold text-foreground hover:bg-accent transition-all duration-200 shadow-sm">
                    <svg class="h-3.5 w-3.5 text-muted-foreground" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                    Filter
                </button>
            </div>

            <!-- Right status tabs side -->
            <div class="flex items-center rounded-xl bg-slate-100 dark:bg-slate-800 p-0.5 border border-border">
                <a href="{{ route('stock.global', array_merge(request()->query(), ['stock_status' => ''])) }}" 
                   class="rounded-lg px-3 py-1 text-xs font-bold transition-all duration-200 select-none {{ !request('stock_status') ? 'bg-white dark:bg-slate-900 text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">
                    All
                </a>
                <a href="{{ route('stock.global', array_merge(request()->query(), ['stock_status' => 'available'])) }}" 
                   class="rounded-lg px-3 py-1 text-xs font-bold transition-all duration-200 select-none {{ request('stock_status') === 'available' ? 'bg-white dark:bg-slate-900 text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">
                    Available
                </a>
                <a href="{{ route('stock.global', array_merge(request()->query(), ['stock_status' => 'upcoming'])) }}" 
                   class="rounded-lg px-3 py-1 text-xs font-bold transition-all duration-200 select-none {{ request('stock_status') === 'upcoming' ? 'bg-white dark:bg-slate-900 text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">
                    Incoming
                </a>
                <a href="{{ route('stock.global', array_merge(request()->query(), ['stock_status' => 'unavailable'])) }}" 
                   class="rounded-lg px-3 py-1 text-xs font-bold transition-all duration-200 select-none {{ request('stock_status') === 'unavailable' ? 'bg-white dark:bg-slate-900 text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">
                    None Available
                </a>
            </div>
        </form>

        <!-- Collapsible Advanced Filters Drawer -->
        <div x-show="showAdvancedFilters" x-cloak class="p-3.5 rounded-xl border border-border bg-card space-y-3.5 shadow-sm transition-all duration-200">
            <form method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                @if(request('search')) <input type="hidden" name="search" value="{{ request('search') }}"> @endif
                @if(request('stock_status')) <input type="hidden" name="stock_status" value="{{ request('stock_status') }}"> @endif
                
                <div>
                    <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wider mb-1">Action Status</label>
                    <select name="action" onchange="this.form.submit()"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-xs text-foreground focus:border-[#2f54eb] focus:outline-none focus:ring-1 focus:ring-[#2f54eb] transition-all duration-200">
                        <option value="">All actions</option>
                        <option value="pending" @selected(request('action') === 'pending')>Pending receipt</option>
                        <option value="completed" @selected(request('action') === 'completed')>Up to date</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wider mb-1">Date Period</label>
                    <select name="date_filter" onchange="this.form.submit()"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-xs text-foreground focus:border-[#2f54eb] focus:outline-none focus:ring-1 focus:ring-[#2f54eb] transition-all duration-200">
                        <option value="">All dates</option>
                        <option value="today" @selected(request('date_filter') === 'today')>Expected/Received Today</option>
                        <option value="this_week" @selected(request('date_filter') === 'this_week')>Expected/Received This Week</option>
                        <option value="this_month" @selected(request('date_filter') === 'this_month')>Expected/Received This Month</option>
                        <option value="overdue" @selected(request('date_filter') === 'overdue')>Overdue Shipments</option>
                    </select>
                </div>

                <div class="flex items-end gap-1.5">
                    <button type="submit" class="w-full rounded-lg bg-slate-900 text-white dark:bg-white dark:text-slate-900 px-3 py-2 text-xs font-bold hover:opacity-90 transition-all duration-200">
                        Apply Filters
                    </button>
                    @if(request('search') || request('stock_status') || request('action') || request('date_filter'))
                        <a href="{{ route('stock.global') }}" class="w-full text-center rounded-lg border border-border px-3 py-2 text-xs font-bold text-foreground hover:bg-accent transition-all duration-200">
                            Clear
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Book Inventory Table Container -->
    <div class="overflow-x-auto rounded-xl border border-border bg-card text-card-foreground shadow-sm">
        
        <table class="library-data-table w-full text-left text-xs border-collapse">
            <thead class="bg-slate-50 dark:bg-slate-900 text-muted-foreground text-[10px] font-bold uppercase tracking-wider border-b border-border select-none">
                <tr>
                    <th class="px-4 py-3 w-10 text-center">
                        <input type="checkbox" @click="toggleAll()" :checked="allChecked" 
                               class="rounded border-slate-300 dark:border-slate-700 bg-card text-[#2f54eb] focus:ring-[#2f54eb] focus:ring-offset-background h-4 w-4 cursor-pointer transition-all duration-150">
                    </th>
                    <th class="px-4 py-3 text-slate-500 dark:text-slate-400">Book Title</th>
                    <th class="px-4 py-3 text-slate-500 dark:text-slate-400">ISBN &amp; Year</th>
                    <th class="px-4 py-3 text-slate-500 dark:text-slate-400">Loan Rule</th>
                    <th class="px-4 py-3 text-slate-500 dark:text-slate-400">Copies</th>
                    <th class="px-4 py-3 text-slate-500 dark:text-slate-400">Status</th>
                    <th class="px-4 py-3 text-right text-slate-500 dark:text-slate-400">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse($books as $book)
                    @php
                        $latestStock = $book->stocks->sortByDesc('created_at')->first();
                        $pendingStock = $book->stocks->where('status', 'pending')->first();
                        $displayStock = $pendingStock ?? $latestStock;
                    @endphp
                    <tr :class="selectedBooks.includes({{ $book->id }}) ? 'bg-[#f5f6ff] dark:bg-[#202740]' : 'hover:bg-slate-50/40 dark:hover:bg-slate-850/30'" 
                        class="transition-colors duration-150 ease-in-out">
                        <td class="px-4 py-3 w-10 text-center">
                            <input type="checkbox" value="{{ $book->id }}" x-model="selectedBooks" 
                                   class="rounded border-slate-300 dark:border-slate-700 bg-card text-[#2f54eb] focus:ring-[#2f54eb] focus:ring-offset-background h-4 w-4 cursor-pointer transition-all duration-150">
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-6.5 shrink-0 items-center justify-center overflow-hidden rounded bg-slate-50 dark:bg-slate-900 border border-border text-muted-foreground shadow-sm">
                                    @include('partials.book-cover', [
                                        'cover_image' => $book->cover_image,
                                        'title' => $book->title,
                                        'genre' => $book->genre,
                                        'imgClass' => 'h-full w-full object-contain p-0.5'
                                    ])
                                </div>
                                <div class="min-w-0">
                                    <a href="{{ route('books.show', $book) }}" class="font-bold text-slate-900 dark:text-white hover:text-[#2f54eb] hover:underline transition-all duration-150 text-[13px] leading-snug truncate block max-w-[200px]">
                                        {{ $book->title }}
                                    </a>
                                    <p class="text-[10px] text-muted-foreground mt-0.5 truncate max-w-[180px]">{{ $book->genre ?: 'General' }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="font-semibold text-slate-900 dark:text-white text-[11px]">
                                #{{ $book->isbn ?: 'KMI662266' }}
                            </span>
                            <p class="text-[9px] text-muted-foreground mt-0.5">Jan 01, {{ $book->published_year ?: '2024' }}</p>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="font-bold text-slate-900 dark:text-white text-[11px]">
                                ₱0.00
                            </span>
                            <p class="text-[9px] text-muted-foreground mt-0.5">Overdue: ₱0.50/day</p>
                        </td>
                        <!-- Format Stock column to display only the formatted copy number -->
                        <td class="px-4 py-3 whitespace-nowrap text-[11px] font-bold text-slate-900 dark:text-white">
                            {{ number_format($book->available_copies) }} / {{ number_format($book->total_copies) }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            @include('partials.stock-badge', ['book' => $book])
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @if($pendingStock)
                                <a href="{{ route('stock.index', $book) }}"
                                   class="inline-flex items-center justify-center gap-1 rounded-xl bg-slate-900 text-white dark:bg-white dark:text-slate-900 hover:bg-slate-800 dark:hover:bg-slate-100 px-3 py-1.5 text-[10px] font-bold shadow-sm transition-all duration-200">
                                    Mark received
                                </a>
                            @else
                                <span class="text-[10px] font-semibold text-muted-foreground/50 select-none">
                                    Up to date
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-[11px] font-bold text-muted-foreground">
                            No inventory records yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($books->hasPages())
            <div class="px-4 py-3 border-t border-border bg-card/30">
                {{ $books->links() }}
            </div>
        @endif
    </div>

    <!-- Floating Actions Panel Overlay -->
    <div x-show="selectedBooks.length > 0" x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="transform translate-y-12 opacity-0"
         x-transition:enter-end="transform translate-y-0 opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="transform translate-y-0 opacity-100"
         x-transition:leave-end="transform translate-y-12 opacity-0"
         class="fixed bottom-6 left-1/2 -translate-x-1/2 bg-white dark:bg-slate-900 text-slate-850 dark:text-white px-5 py-3 rounded-2xl shadow-xl z-50 flex items-center gap-3 border border-border">
        
        <span class="text-xs font-bold" x-text="selectedBooks.length + ' Selected'"></span>
        
        <div class="h-4 w-px bg-border"></div>
        
        <button @click="alert('Exporting data...')" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-bold hover:bg-slate-200 dark:hover:bg-slate-700 px-4 py-2 transition-all duration-200 text-slate-700 dark:text-slate-300">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
            <span>Export</span>
        </button>
        
        <button @click="if (selectedBooks.length > 0) window.location = '/manage/books/' + selectedBooks[0] + '/edit'" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-bold hover:bg-slate-200 dark:hover:bg-slate-700 px-4 py-2 transition-all duration-200 text-slate-700 dark:text-slate-300">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
            </svg>
            <span>Edit Info</span>
        </button>

        <button @click="deleteOpen = true" class="inline-flex items-center gap-1.5 rounded-xl bg-red-50 dark:bg-red-950/20 border border-red-200/50 dark:border-red-900/30 text-xs font-bold text-red-600 dark:text-red-400 hover:bg-red-100/80 dark:hover:bg-red-950/40 px-4 py-2 transition-all duration-200">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
            </svg>
            <span>Delete</span>
        </button>

        <button @click="selectedBooks = []" class="text-muted-foreground hover:text-foreground font-bold p-1 text-sm transition-all duration-200">
            &times;
        </button>
    </div>

    <!-- Hidden Bulk Delete Form -->
    <form id="bulk-delete-form" method="POST" action="{{ route('books.bulk-destroy') }}" class="hidden">
        @csrf
        @method('DELETE')
        <input type="hidden" name="confirm_password" :value="confirmPassword">
        <template x-for="id in selectedBooks" :key="id">
            <input type="hidden" name="book_ids[]" :value="id">
        </template>
    </form>

    <!-- Delete Confirmation Modal -->
    <div x-show="deleteOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6"
         x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
        <div class="fixed inset-0 bg-background/85 backdrop-blur-sm" @click="deleteOpen = false; confirmPassword = ''"></div>
        
        <div class="relative w-full max-w-md rounded-3xl bg-card border border-border p-6 sm:p-8 shadow-2xl"
             x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
            
            <div class="mb-5 flex items-center gap-3.5">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-500/10 text-red-600 ring-1 ring-inset ring-red-500/20">
                    <x-icon name="trash" class="h-5 w-5" />
                </div>
                <div>
                    <h3 class="text-lg font-bold text-foreground">Delete Selected Books</h3>
                    <p class="text-xs text-muted-foreground mt-0.5 font-bold uppercase tracking-wider">Please confirm this action</p>
                </div>
            </div>

            <p class="text-xs text-muted-foreground leading-relaxed mb-6">
                You are about to permanently delete <span class="font-bold text-foreground" x-text="selectedBooks.length"></span> selected book(s). This action will permanently remove all associated borrow history and reservation records. This process cannot be undone.
            </p>
            
            <div class="space-y-4">
                <div>
                    <label class="block text-2xs font-bold text-muted-foreground uppercase tracking-wider mb-2">Confirm Your Password</label>
                    <input type="password" x-model="confirmPassword" placeholder="Enter your staff password" required
                           class="block w-full rounded-2xl border border-input bg-background dark:bg-slate-900 px-4 py-3 text-sm font-medium text-foreground shadow-sm transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>
            </div>
            
            <div class="mt-8 flex justify-end gap-3">
                <button type="button" @click="deleteOpen = false; confirmPassword = ''" class="rounded-2xl border border-border bg-background px-5 py-3 text-sm font-bold text-foreground hover:bg-muted transition-colors">Cancel</button>
                <button type="button" 
                        @click="document.getElementById('bulk-delete-form').submit()" 
                        :disabled="!confirmPassword"
                        class="flex items-center gap-2 rounded-2xl bg-red-600 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-red-500/25 hover:bg-red-500 hover:scale-[1.02] transition-all disabled:opacity-50 disabled:pointer-events-none">
                    Permanently Delete
                </button>
            </div>
        </div>
    </div>
    @endif

</div>
@endsection
