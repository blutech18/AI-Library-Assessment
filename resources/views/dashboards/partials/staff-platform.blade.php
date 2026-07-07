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
    ];
@endphp

<div class="mx-auto max-w-7xl space-y-5">
    <section class="overflow-hidden rounded-[18px] text-white min-h-[128px] flex items-center" style="
        background: radial-gradient(circle at 88% 0%, rgba(255, 255, 255, 0.20), transparent 34%), radial-gradient(circle at 38% 100%, rgba(255, 255, 255, 0.10), transparent 30%), linear-gradient(135deg, #0b67f0 0%, #0034f8 48%, #001fb8 100%);
        border: 1px solid rgba(255, 255, 255, 0.22);
        box-shadow: 0 20px 46px rgba(0, 52, 248, 0.18);
    ">
        <div class="relative w-full px-5 py-6 sm:px-6">
            <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-white/70">{{ $roleLabel ?? 'Library' }} Dashboard</p>
            <div class="relative mt-2 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight">Good morning, {{ $firstName }}</h1>
                    <p class="mt-1 text-sm font-medium text-white/80">{{ $subtitle ?? 'Here is what needs attention across the library today.' }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('borrows.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-white/15 px-4 text-sm font-bold text-white ring-1 ring-white/25 transition hover:bg-white/20">
                        Issue Book
                    </a>
                    <a href="{{ route('books.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-white px-4 text-sm font-bold text-primary transition hover:bg-white/90">
                        Add Book
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
        @foreach($statCards as $card)
            <div class="rounded-xl border border-border bg-card p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md duration-200">
                <div class="flex items-center justify-between">
                    <span class="flex h-[42px] w-[42px] items-center justify-center rounded-[14px] text-white" style="{{ $card['gradient'] }} box-shadow: 0 10px 20px rgba(15, 23, 42, 0.12);">
                        <x-icon :name="$card['icon']" class="h-5 w-5" />
                    </span>
                    <span class="library-chip bg-muted text-muted-foreground">{{ $card['hint'] }}</span>
                </div>
                <p class="mt-4 text-3xl font-extrabold text-foreground">{{ $card['value'] }}</p>
                <p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-muted-foreground">{{ $card['label'] }}</p>
            </div>
        @endforeach
    </section>

    <section>
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-base font-bold text-foreground">Quick Actions</h2>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <a href="{{ route('borrows.index') }}" class="relative overflow-hidden rounded-2xl border border-blue-500/20 bg-gradient-to-br from-blue-500 to-indigo-600 p-5 text-white shadow-lg shadow-blue-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-blue-500/30 flex flex-col justify-between min-h-[120px] group">
                <div class="relative z-10">
                    <p class="text-base font-extrabold tracking-tight">Circulation</p>
                    <p class="mt-1 text-[11px] font-medium text-white/80">Issue and return books</p>
                    <span class="mt-5 inline-flex rounded-xl bg-white/10 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider backdrop-blur-md ring-1 ring-inset ring-white/20 transition-colors group-hover:bg-white/20">Open</span>
                </div>
            </a>
            <a href="{{ route('reservations.index') }}" class="relative overflow-hidden rounded-2xl border border-purple-500/20 bg-gradient-to-br from-purple-500 to-fuchsia-600 p-5 text-white shadow-lg shadow-purple-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-purple-500/30 flex flex-col justify-between min-h-[120px] group">
                <div class="relative z-10">
                    <p class="text-base font-extrabold tracking-tight">Reservations</p>
                    <p class="mt-1 text-[11px] font-medium text-white/80">Approve hold requests</p>
                    <span class="mt-5 inline-flex rounded-xl bg-white/10 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider backdrop-blur-md ring-1 ring-inset ring-white/20 transition-colors group-hover:bg-white/20">Review</span>
                </div>
            </a>
            <a href="{{ route('stock.global') }}" class="relative overflow-hidden rounded-2xl border border-amber-500/20 bg-gradient-to-br from-amber-500 to-orange-600 p-5 text-white shadow-lg shadow-amber-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-amber-500/30 flex flex-col justify-between min-h-[120px] group">
                <div class="relative z-10">
                    <p class="text-base font-extrabold tracking-tight">Inventory</p>
                    <p class="mt-1 text-[11px] font-medium text-white/80">Manage copies</p>
                    <span class="mt-5 inline-flex rounded-xl bg-white/10 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider backdrop-blur-md ring-1 ring-inset ring-white/20 transition-colors group-hover:bg-white/20">Manage</span>
                </div>
            </a>
            <a href="{{ route('members.index') }}" class="relative overflow-hidden rounded-2xl border border-rose-500/20 bg-gradient-to-br from-rose-500 to-pink-600 p-5 text-white shadow-lg shadow-rose-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-rose-500/30 flex flex-col justify-between min-h-[120px] group">
                <div class="relative z-10">
                    <p class="text-base font-extrabold tracking-tight">Members</p>
                    <p class="mt-1 text-[11px] font-medium text-white/80">Borrower accounts</p>
                    <span class="mt-5 inline-flex rounded-xl bg-white/10 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider backdrop-blur-md ring-1 ring-inset ring-white/20 transition-colors group-hover:bg-white/20">Open</span>
                </div>
            </a>
        </div>
    </section>

    <section class="grid gap-5 lg:grid-cols-3">
        <div class="rounded-2xl border border-border bg-card p-5 shadow-sm lg:col-span-2 min-w-0">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-muted-foreground">Needs attention</p>
                    <h2 class="mt-1 text-base font-bold text-foreground">Overdue Books</h2>
                </div>
                <a href="{{ route('borrows.index') }}" class="text-xs font-bold text-primary">Process returns</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead class="border-b border-border bg-muted text-[11px] font-bold uppercase tracking-[0.06em] text-muted-foreground">
                        <tr>
                            <th class="px-3 py-3">Book</th>
                            <th class="px-3 py-3">Member</th>
                            <th class="px-3 py-3">Due</th>
                            <th class="px-3 py-3 text-right">Fine</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse($stats['overdue_alerts'] as $b)
                            <tr class="hover:bg-muted/45">
                                <td class="px-3 py-3 font-bold text-foreground">{{ $b->book->title ?? 'Untitled Book' }}</td>
                                <td class="px-3 py-3">
                                    <p class="text-xs font-semibold text-foreground">{{ $b->member->user->name ?? 'Member' }}</p>
                                    <p class="text-[10px] font-mono text-muted-foreground">{{ $b->member->member_code ?? 'LIB-00000' }}</p>
                                </td>
                                <td class="px-3 py-3 font-mono text-xs text-[#DC2626]">{{ optional($b->due_date)->format('M j, Y') }}</td>
                                <td class="px-3 py-3 text-right font-bold text-[#DC2626]">${{ number_format($b->fine_amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-3 py-10 text-center">
                                    <p class="text-sm font-bold text-foreground">No overdue books</p>
                                    <p class="mt-1 text-xs text-muted-foreground">Everything is on track today.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-5 min-w-0">
            <div class="rounded-2xl border border-border bg-card p-5 shadow-sm">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-base font-bold text-foreground">Reservation Queue</h2>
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

            <div class="rounded-2xl border border-border bg-card p-5 shadow-sm">
                <h2 class="text-base font-bold text-foreground">Recent Activity</h2>
                <div class="mt-4 space-y-3">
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

    <section class="grid gap-5 lg:grid-cols-3">
        <div class="rounded-2xl border border-border bg-card p-5 shadow-sm lg:col-span-2 min-w-0">
            <h2 class="text-base font-bold text-foreground">Top Genres</h2>
            <p class="mt-1 text-xs text-muted-foreground">Holdings by catalog category</p>
            <div class="mt-5 space-y-4">
                @forelse($stats['top_genres'] as $genre => $count)
                    @php $pct = $stats['total_books'] > 0 ? ($count / $stats['total_books']) * 100 : 0; @endphp
                    <div class="flex items-center gap-3">
                        <span class="w-32 shrink-0 truncate text-xs font-bold text-foreground">{{ $genre }}</span>
                        <div class="h-2 flex-1 overflow-hidden rounded-full bg-muted">
                            <div class="h-full rounded-full bg-primary" style="width: {{ $pct }}%"></div>
                        </div>
                        <span class="w-8 text-right text-xs font-bold text-muted-foreground">{{ $count }}</span>
                    </div>
                @empty
                    <p class="py-5 text-center text-xs text-muted-foreground">No categories cataloged yet.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-2xl border border-border bg-card p-5 shadow-sm min-w-0">
            <h2 class="text-base font-bold text-foreground">Borrow Health</h2>
            <div class="mt-5 space-y-4">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-semibold text-muted-foreground">Active</span>
                    <span class="text-xl font-extrabold text-foreground">{{ $stats['borrow_health']['active'] }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-sm font-semibold text-muted-foreground">Due soon</span>
                    <span class="text-xl font-extrabold text-foreground">{{ $stats['borrow_health']['due_soon'] }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-sm font-semibold text-muted-foreground">Overdue</span>
                    <span class="text-xl font-extrabold text-foreground">{{ $stats['borrow_health']['overdue'] }}</span>
                </div>
                <div class="rounded-xl bg-muted p-3 text-center text-xs font-semibold text-muted-foreground">
                    Average return time: <span class="font-bold text-foreground">{{ $stats['borrow_health']['avg_return_time'] }} days</span>
                </div>
            </div>
        </div>
    </section>

    @if($isAdminView)
        <section class="grid gap-3 sm:grid-cols-2">
            <div class="rounded-xl border border-border bg-card p-4 shadow-sm">
                <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-muted-foreground">Admin Accounts</p>
                <p class="mt-2 text-3xl font-extrabold text-foreground">{{ $stats['admins'] ?? 0 }}</p>
            </div>
            <div class="rounded-xl border border-border bg-card p-4 shadow-sm">
                <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-muted-foreground">Librarians</p>
                <p class="mt-2 text-3xl font-extrabold text-foreground">{{ $stats['librarians'] ?? 0 }}</p>
            </div>
        </section>
    @endif
</div>
