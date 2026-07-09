@php
    $user = auth()->user();
    $parts = explode(' ', $user->name);
    $firstName = count($parts) > 1 && in_array(strtolower($parts[0]), ['dr.', 'dr'], true) ? $parts[0] . ' ' . $parts[1] : $parts[0];
    $isAdminView = ($roleLabel ?? '') === 'Admin';
    $statCards = [
        [
            'label' => 'Total Books', 
            'value' => $stats['total_books'], 
            'hint' => 'Catalog records', 
            'icon' => 'book', 
            'gradient' => 'background: linear-gradient(135deg, #3b82f6 0%, #4f46e5 100%);'
        ],
        [
            'label' => 'Active Borrows', 
            'value' => $stats['active_borrows'], 
            'hint' => $stats['borrow_health']['due_soon'] . ' due in 48h', 
            'icon' => 'borrows', 
            'gradient' => 'background: linear-gradient(135deg, #8b5cf6 0%, #d946ef 100%);'
        ],
        [
            'label' => 'Members', 
            'value' => $stats['members'], 
            'hint' => 'Registered borrowers', 
            'icon' => 'users', 
            'gradient' => 'background: linear-gradient(135deg, #10b981 0%, #0d9488 100%);'
        ],
        [
            'label' => 'Overdue', 
            'value' => $stats['overdue_count'], 
            'hint' => 'Needs follow-up', 
            'icon' => 'calendar', 
            'gradient' => 'background: linear-gradient(135deg, #f97316 0%, #f43f5e 100%);'
        ],
        [
            'label' => 'Fines Due',
            'value' => '$' . number_format($stats['fines']['outstanding'], 2),
            'hint' => $stats['fines']['members_with_balance'] . ' balances • ' . ($stats['fines']['adjustments'] >= 0 ? '+' : '-') . '$' . number_format(abs($stats['fines']['adjustments']), 2) . ' adj.',
            'icon' => 'credit-card',
            'gradient' => 'background: linear-gradient(135deg, #dc2626 0%, #be123c 100%);'
        ],
        [
            'label' => 'In Library',
            'value' => $stats['visits']['inside'] ?? 0,
            'hint' => ($stats['visits']['today'] ?? 0) . ' visits today',
            'icon' => 'users',
            'gradient' => 'background: linear-gradient(135deg, #0ea5e9 0%, #2563eb 100%);'
        ],
    ];
@endphp

<div class="mx-auto max-w-7xl space-y-4">
    <section class="overflow-hidden rounded-2xl text-white min-h-[104px] flex items-center" style="
        background: radial-gradient(circle at 88% 0%, rgba(255, 255, 255, 0.20), transparent 34%), radial-gradient(circle at 38% 100%, rgba(255, 255, 255, 0.10), transparent 30%), linear-gradient(135deg, #0b67f0 0%, #0034f8 48%, #001fb8 100%);
        border: 1px solid rgba(255, 255, 255, 0.22);
        box-shadow: 0 20px 46px rgba(0, 52, 248, 0.18);
    ">
        <div class="relative w-full px-4 py-4 sm:px-5">
            <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-white/70">{{ $roleLabel ?? 'Library' }} Dashboard</p>
            <div class="relative mt-1.5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">Good morning, {{ $firstName }}</h1>
                    <p class="mt-0.5 text-xs font-medium text-white/80 sm:text-sm">{{ $subtitle ?? 'Here is what needs attention across the library today.' }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('borrows.index') }}" class="inline-flex min-h-9 items-center justify-center rounded-lg bg-white/15 px-3 text-xs font-bold text-white ring-1 ring-white/25 transition hover:bg-white/20">
                        Issue Book
                    </a>
                    <a href="{{ route('books.create') }}" class="inline-flex min-h-9 items-center justify-center rounded-lg bg-white px-3 text-xs font-bold text-primary transition hover:bg-white/90">
                        Add Book
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6">
        @foreach($statCards as $card)
            <div class="rounded-xl border border-border bg-card p-3.5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md duration-200 flex flex-col justify-between">
                <div class="flex items-start justify-between gap-2">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl text-white" style="{{ $card['gradient'] }} box-shadow: 0 8px 16px rgba(15, 23, 42, 0.10);">
                        <x-icon :name="$card['icon']" class="h-4.5 w-4.5" />
                    </span>
                    <span class="library-chip bg-muted text-muted-foreground text-[9px]">{{ $card['hint'] }}</span>
                </div>
                <div>
                    <p class="mt-3 text-[9px] font-bold uppercase tracking-wider text-muted-foreground">{{ $card['label'] }}</p>
                    <p class="mt-0.5 text-2xl font-extrabold text-foreground">{{ $card['value'] }}</p>
                </div>
            </div>
        @endforeach
    </section>

    <section>
        <div class="mb-2 flex items-center justify-between">
            <h2 class="text-base font-bold text-foreground">Quick Actions</h2>
        </div>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <a href="{{ route('borrows.return') }}" class="relative overflow-hidden rounded-xl border border-blue-500/20 bg-gradient-to-br from-blue-500 to-indigo-600 p-4 text-white shadow-md shadow-blue-500/15 transition-all duration-300 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-blue-500/25 flex flex-col justify-between min-h-[92px] group">
                <div class="relative z-10">
                    <p class="text-sm font-extrabold tracking-tight">Return Queue</p>
                    <p class="mt-1 text-[11px] font-medium text-white/80">Process book returns</p>
                    <span class="mt-3 inline-flex rounded-lg bg-white/10 px-2.5 py-1 text-[9px] font-bold uppercase tracking-wider backdrop-blur-md ring-1 ring-inset ring-white/20 transition-colors group-hover:bg-white/20">Open</span>
                </div>
            </a>
            <a href="{{ route('reservations.index') }}" class="relative overflow-hidden rounded-xl border border-purple-500/20 bg-gradient-to-br from-purple-500 to-fuchsia-600 p-4 text-white shadow-md shadow-purple-500/15 transition-all duration-300 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-purple-500/25 flex flex-col justify-between min-h-[92px] group">
                <div class="relative z-10">
                    <p class="text-sm font-extrabold tracking-tight">Reservations</p>
                    <p class="mt-1 text-[11px] font-medium text-white/80">Approve hold requests</p>
                    <span class="mt-3 inline-flex rounded-lg bg-white/10 px-2.5 py-1 text-[9px] font-bold uppercase tracking-wider backdrop-blur-md ring-1 ring-inset ring-white/20 transition-colors group-hover:bg-white/20">Review</span>
                </div>
            </a>
            <a href="{{ route('stock.global') }}" class="relative overflow-hidden rounded-xl border border-amber-500/20 bg-gradient-to-br from-amber-500 to-orange-600 p-4 text-white shadow-md shadow-amber-500/15 transition-all duration-300 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-amber-500/25 flex flex-col justify-between min-h-[92px] group">
                <div class="relative z-10">
                    <p class="text-sm font-extrabold tracking-tight">Inventory</p>
                    <p class="mt-1 text-[11px] font-medium text-white/80">Manage copies</p>
                    <span class="mt-3 inline-flex rounded-lg bg-white/10 px-2.5 py-1 text-[9px] font-bold uppercase tracking-wider backdrop-blur-md ring-1 ring-inset ring-white/20 transition-colors group-hover:bg-white/20">Manage</span>
                </div>
            </a>
            <a href="{{ route('members.index') }}" class="relative overflow-hidden rounded-xl border border-rose-500/20 bg-gradient-to-br from-rose-500 to-pink-600 p-4 text-white shadow-md shadow-rose-500/15 transition-all duration-300 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-rose-500/25 flex flex-col justify-between min-h-[92px] group">
                <div class="relative z-10">
                    <p class="text-sm font-extrabold tracking-tight">Members</p>
                    <p class="mt-1 text-[11px] font-medium text-white/80">Borrower accounts</p>
                    <span class="mt-3 inline-flex rounded-lg bg-white/10 px-2.5 py-1 text-[9px] font-bold uppercase tracking-wider backdrop-blur-md ring-1 ring-inset ring-white/20 transition-colors group-hover:bg-white/20">Open</span>
                </div>
            </a>
            <a href="{{ route('visits.index') }}" class="relative overflow-hidden rounded-xl border border-sky-500/20 bg-gradient-to-br from-sky-500 to-blue-600 p-4 text-white shadow-md shadow-sky-500/15 transition-all duration-300 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-sky-500/25 flex flex-col justify-between min-h-[92px] group">
                <div class="relative z-10">
                    <p class="text-sm font-extrabold tracking-tight">Library Visits</p>
                    <p class="mt-1 text-[11px] font-medium text-white/80">Open kiosk and live board</p>
                    <span class="mt-3 inline-flex rounded-lg bg-white/10 px-2.5 py-1 text-[9px] font-bold uppercase tracking-wider backdrop-blur-md ring-1 ring-inset ring-white/20 transition-colors group-hover:bg-white/20">Check In</span>
                </div>
            </a>
        </div>
    </section>

    <section class="grid gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-border bg-card p-4 shadow-sm lg:col-span-2 min-w-0">
            <div class="mb-3 flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-muted-foreground">Needs attention</p>
                    <h2 class="mt-1 text-base font-bold text-foreground">Overdue Books</h2>
                </div>
                <a href="{{ route('borrows.index') }}" class="text-xs font-bold text-primary">Process returns</a>
            </div>
            <div class="space-y-3">
                @forelse($stats['overdue_alerts'] as $b)
                    <a href="{{ route('borrows.return') }}" class="block p-3 rounded-xl bg-muted/40 border border-border/40 hover:bg-muted/80 transition-all duration-200">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-bold text-foreground">{{ $b->book->title ?? 'Untitled Book' }}</p>
                                <p class="truncate text-[10px] text-muted-foreground mt-0.5">{{ $b->member->user->name ?? 'Member' }}</p>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="inline-flex items-center gap-1 rounded-lg bg-red-100 dark:bg-red-900/30 px-2 py-0.5 text-[10px] font-bold text-[#DC2626]">
                                    ${{ number_format($b->live_fine_amount, 2) }}
                                </span>
                                <p class="text-[9px] text-[#DC2626] font-mono mt-1 font-bold">{{ optional($b->due_date)->format('M j') }}</p>
                            </div>
                        </div>
                    </a>
                @empty
                    <p class="py-5 text-center text-xs text-muted-foreground font-semibold">No overdue books. Everything is on track!</p>
                @endforelse
            </div>
        </div>

        <div class="space-y-4 min-w-0 lg:col-span-2">
            <div class="rounded-xl border border-border bg-card p-4 shadow-sm">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-base font-bold text-foreground">Reservation Request</h2>
                    <a href="{{ route('reservations.index') }}" class="text-xs font-bold text-primary">View all</a>
                </div>
                <div class="space-y-3">
                    @forelse($stats['reservation_queue'] as $res)
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-muted p-3">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-bold text-foreground">{{ $res->book->title ?? 'Book' }}</p>
                                <p class="truncate text-[11px] text-muted-foreground">{{ $res->member->user->name ?? 'Member' }}</p>
                            </div>
                            <span class="library-chip {{ $res->status === 'borrowed' ? 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400' : ($res->status === 'cancelled' ? 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400' : 'bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400') }}">{{ ucfirst($res->status) }}</span>
                        </div>
                    @empty
                        <p class="py-5 text-center text-xs text-muted-foreground">No pending hold requests.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-border bg-card p-4 shadow-sm">
                <h2 class="text-base font-bold text-foreground">Recent Activity</h2>
                <div class="mt-3 space-y-3">
                    @forelse(collect($stats['recent_activity'])->take(5) as $act)
                        <div class="flex gap-3">
                            <span class="mt-1 h-2 w-2 shrink-0 rounded-full {{ $act['color'] }}"></span>
                            <div class="min-w-0">
                                <p class="line-clamp-2 text-xs font-bold text-foreground">{{ $act['title'] }}</p>
                                <p class="mt-0.5 text-[10px] text-muted-foreground">{{ $act['user'] }} &middot; {{ \Carbon\Carbon::parse($act['time'])->diffForHumans(null, true) }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="py-5 text-center text-xs text-muted-foreground">No recent activity yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </section>

</div>
