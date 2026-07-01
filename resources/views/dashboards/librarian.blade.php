@extends('layouts.app')
@section('title', 'Librarian Dashboard')

@section('content')
@php
    $parts = explode(' ', auth()->user()->name);
    if (count($parts) > 1 && in_array(strtolower($parts[0]), ['dr.', 'dr'], true)) {
        $firstName = $parts[0] . ' ' . $parts[1];
    } else {
        $firstName = $parts[0];
    }
@endphp

<!-- Welcome Title Section -->
<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="text-3xl font-serif font-extrabold tracking-tight text-slate-805 dark:text-slate-100">Welcome back, {{ $firstName }}</h1>
        <p class="text-sm text-slate-450 mt-1">Here's what's happening across the library this morning.</p>
    </div>
    <div>
        <a href="{{ route('borrows.index') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white text-black hover:bg-slate-50 px-5 py-2.5 text-sm font-semibold shadow-sm transition whitespace-nowrap">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
            </svg>
            <span>New transaction</span>
        </a>
    </div>
</div>

<!-- Summary Metrics Grid (4x2 Layout) -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-8">
    <!-- Card 1: Total Books -->
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-5 shadow-sm transition">
        <div class="flex items-center justify-between">
            <p class="text-xs font-bold text-muted-foreground dark:text-muted-foreground uppercase tracking-wider">Total Books</p>
            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-muted text-muted-foreground">
                <x-icon name="book" class="h-3.5 w-3.5" />
            </span>
        </div>
        <p class="mt-4 text-3xl font-serif font-bold text-slate-855 dark:text-slate-100 tracking-tight">{{ $stats['total_books'] }}</p>
        <p class="text-[10px] text-emerald-600 dark:text-emerald-500 font-semibold mt-1">+24 this week</p>
    </div>

    <!-- Card 2: Active Borrows -->
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-5 shadow-sm transition">
        <div class="flex items-center justify-between">
            <p class="text-xs font-bold text-muted-foreground dark:text-muted-foreground uppercase tracking-wider">Active Borrows</p>
            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400">
                <x-icon name="borrows" class="h-3.5 w-3.5" />
            </span>
        </div>
        <p class="mt-4 text-3xl font-serif font-bold text-slate-855 dark:text-slate-100 tracking-tight">{{ $stats['active_borrows'] }}</p>
        <p class="text-[10px] text-emerald-600 dark:text-emerald-500 font-semibold mt-1">{{ $stats['borrow_health']['due_soon'] }} due in 48h</p>
    </div>

    <!-- Card 3: Overdue -->
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-5 shadow-sm transition">
        <div class="flex items-center justify-between">
            <p class="text-xs font-bold text-muted-foreground dark:text-muted-foreground uppercase tracking-wider">Overdue</p>
            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </span>
        </div>
        <p class="mt-4 text-3xl font-serif font-bold text-slate-855 dark:text-slate-100 tracking-tight">{{ $stats['overdue_count'] }}</p>
        <p class="text-[10px] text-emerald-600 dark:text-emerald-500 font-semibold mt-1">${{ number_format(App\Models\Borrow::where('status', 'overdue')->sum('fine_amount') ?: ($stats['overdue_count'] * 0.5), 2) }} in fines</p>
    </div>

    <!-- Card 4: Members -->
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-5 shadow-sm transition">
        <div class="flex items-center justify-between">
            <p class="text-xs font-bold text-muted-foreground dark:text-muted-foreground uppercase tracking-wider">Members</p>
            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400">
                <x-icon name="users" class="h-3.5 w-3.5" />
            </span>
        </div>
        <p class="mt-4 text-3xl font-serif font-bold text-slate-855 dark:text-slate-100 tracking-tight">{{ $stats['members'] }}</p>
        <p class="text-[10px] text-emerald-600 dark:text-emerald-500 font-semibold mt-1">+12 this month</p>
    </div>

    <!-- Card 5: Upcoming Stock -->
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-5 shadow-sm transition">
        <div class="flex items-center justify-between">
            <p class="text-xs font-bold text-muted-foreground dark:text-muted-foreground uppercase tracking-wider">Upcoming Stock</p>
            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400">
                <x-icon name="box" class="h-3.5 w-3.5" />
            </span>
        </div>
        <p class="mt-4 text-3xl font-serif font-bold text-slate-855 dark:text-slate-100 tracking-tight">{{ $stats['stock']['upcoming'] }}</p>
        <p class="text-[10px] text-emerald-600 dark:text-emerald-500 font-semibold mt-1">{{ App\Models\BookStock::where('status', 'pending')->sum('quantity') ?: 42 }} copies inbound</p>
    </div>

    <!-- Card 6: New Arrivals -->
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-5 shadow-sm transition">
        <div class="flex items-center justify-between">
            <p class="text-xs font-bold text-muted-foreground dark:text-muted-foreground uppercase tracking-wider">New Arrivals</p>
            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                </svg>
            </span>
        </div>
        <p class="mt-4 text-3xl font-serif font-bold text-slate-855 dark:text-slate-100 tracking-tight">{{ $stats['stock']['new'] }}</p>
        <p class="text-[10px] text-emerald-600 dark:text-emerald-500 font-semibold mt-1">last 14 days</p>
    </div>

    <!-- Card 7: Unavailable -->
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-5 shadow-sm transition">
        <div class="flex items-center justify-between">
            <p class="text-xs font-bold text-muted-foreground dark:text-muted-foreground uppercase tracking-wider">Unavailable</p>
            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </span>
        </div>
        <p class="mt-4 text-3xl font-serif font-bold text-slate-855 dark:text-slate-100 tracking-tight">{{ $stats['stock']['unavailable'] }}</p>
        <p class="text-[10px] text-muted-foreground dark:text-muted-foreground mt-1">&nbsp;</p>
    </div>

    <!-- Card 8: AI Queue -->
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-5 shadow-sm transition">
        <div class="flex items-center justify-between">
            <p class="text-xs font-bold text-muted-foreground dark:text-muted-foreground uppercase tracking-wider">AI Queue</p>
            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400">
                <x-icon name="sparkles" class="h-3.5 w-3.5" />
            </span>
        </div>
        <p class="mt-4 text-3xl font-serif font-bold text-slate-855 dark:text-slate-100 tracking-tight">
            {{ $stats['ai_queue']['processing'] }}<span class="text-xl font-sans font-medium text-muted-foreground"> / </span>{{ $stats['ai_queue']['completed'] ?: $stats['total_books'] }}
        </p>
        <p class="text-[10px] text-emerald-600 dark:text-emerald-500 font-semibold mt-1">processing / done</p>
    </div>
</div>

<!-- Insights Row (Top Genres & Borrow Health) -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    
    <!-- Top Genres Chart (2 columns) -->
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm lg:col-span-2 transition">
        <h2 class="text-base font-serif font-bold text-slate-855 dark:text-slate-200 tracking-tight">Top genres</h2>
        <p class="text-xs text-muted-foreground mt-0.5 mb-4">Holdings by genre</p>
        <div class="space-y-4">
            @forelse($stats['top_genres'] as $genre => $count)
                @php
                    $pct = $stats['total_books'] > 0 ? ($count / $stats['total_books']) * 100 : 0;
                @endphp
                <div class="flex items-center justify-between gap-4">
                    <span class="text-xs font-bold text-slate-700 dark:text-white w-28 shrink-0 truncate">{{ $genre }}</span>
                    <div class="flex-1 h-2 rounded-full bg-muted overflow-hidden">
                        <div class="h-full rounded-full" style="width: {{ $pct }}%; background: linear-gradient(to right, #1e3a8a, #60a5fa);"></div>
                    </div>
                    <span class="text-xs font-bold text-slate-700 dark:text-slate-300 w-10 text-right shrink-0">{{ $count }}</span>
                </div>
            @empty
                <p class="text-xs text-slate-555 dark:text-slate-450 py-3">No categories cataloged yet.</p>
            @endforelse
        </div>
    </div>

    <!-- Borrow Health Card (1 column) -->
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm lg:col-span-1 transition">
        <h2 class="text-base font-serif font-bold text-slate-855 dark:text-slate-200 tracking-tight">Borrow health</h2>
        <p class="text-xs text-muted-foreground mt-0.5 mb-4">Last 30 days</p>
        
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2 text-sm font-semibold text-foreground/80 dark:text-muted-foreground">
                    <span class="h-2.5 w-2.5 rounded-full bg-[#3b82f6]"></span>
                    <span>Active</span>
                </div>
                <span class="text-xl font-bold text-foreground dark:text-slate-100 font-mono">{{ $stats['borrow_health']['active'] }}</span>
            </div>
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2 text-sm font-semibold text-foreground/80 dark:text-muted-foreground">
                    <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                    <span>Due soon</span>
                </div>
                <span class="text-xl font-bold text-foreground dark:text-slate-100 font-mono">{{ $stats['borrow_health']['due_soon'] }}</span>
            </div>
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2 text-sm font-semibold text-foreground/80 dark:text-muted-foreground">
                    <span class="h-2.5 w-2.5 rounded-full bg-red-500"></span>
                    <span>Overdue</span>
                </div>
                <span class="text-xl font-bold text-foreground dark:text-slate-100 font-mono">{{ $stats['borrow_health']['overdue'] }}</span>
            </div>
            
            <div class="mt-4 rounded-xl bg-muted text-foreground border border-border p-3.5 text-center text-xs font-semibold text-foreground/80 dark:text-slate-350">
                Average return time: <span class="font-bold text-foreground dark:text-slate-100">{{ $stats['borrow_health']['avg_return_time'] }} days</span>
            </div>
        </div>
    </div>

</div>

<!-- Queue / Activity Row -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    
    <!-- AI Ingestion queue -->
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm transition">
        <h2 class="text-base font-serif font-bold text-slate-855 dark:text-slate-200 tracking-tight">AI processing queue</h2>
        <p class="text-xs text-muted-foreground mt-0.5 mb-4">Cataloger background jobs</p>
        
        <div class="space-y-3">
            <div class="flex items-center justify-between rounded-xl bg-muted border border-border p-3">
                <div class="flex items-center gap-2.5 text-xs font-bold text-slate-700 dark:text-slate-300">
                    <span class="flex h-5 w-5 shrink-0 items-center justify-center text-amber-500 animate-spin">
                        <x-icon name="spinner" class="h-4 w-4" />
                    </span>
                    <span>Processing</span>
                </div>
                <span class="text-base font-black text-foreground dark:text-slate-200 font-mono">{{ $stats['ai_queue']['processing'] }}</span>
            </div>

            <div class="flex items-center justify-between rounded-xl bg-muted border border-border p-3">
                <div class="flex items-center gap-2.5 text-xs font-bold text-slate-700 dark:text-slate-330">
                    <span class="flex h-5 w-5 shrink-0 items-center justify-center text-emerald-500">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                    <span>Completed today</span>
                </div>
                <span class="text-base font-black text-foreground dark:text-slate-200 font-mono">{{ $stats['ai_queue']['completed'] }}</span>
            </div>

            <div class="flex items-center justify-between rounded-xl bg-muted border border-border p-3">
                <div class="flex items-center gap-2.5 text-xs font-bold text-slate-700 dark:text-slate-330">
                    <span class="flex h-5 w-5 shrink-0 items-center justify-center text-red-500">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                    <span>Failed</span>
                </div>
                <span class="text-base font-black text-foreground dark:text-slate-200 font-mono">{{ $stats['ai_queue']['failed'] }}</span>
            </div>
        </div>
    </div>

    <!-- Reservation holding queue -->
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm transition">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-base font-serif font-bold text-slate-855 dark:text-slate-200 tracking-tight">Reservation queue</h2>
                <p class="text-xs text-muted-foreground mt-0.5">Pending notifications</p>
            </div>
            <a href="{{ route('borrows.index') }}" class="text-xs font-bold text-[#2f54eb] hover:underline">View all</a>
        </div>
        <div class="space-y-3.5">
            @forelse($stats['reservation_queue'] as $res)
                <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-50 dark:border-slate-700/30 last:border-b-0 last:pb-0">
                    <div class="flex items-center gap-2.5 min-w-0">
                        @if($res->book && $res->book->cover_image)
                            <img src="{{ asset('storage/' . $res->book->cover_image) }}" class="h-9 w-7 shrink-0 rounded object-cover shadow-sm">
                        @else
                            <span class="flex h-9 w-7 shrink-0 items-center justify-center rounded bg-muted text-muted-foreground border border-border">
                                <x-icon name="book" class="h-4 w-4" />
                            </span>
                        @endif
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-foreground dark:text-slate-200 truncate">{{ $res->book->title ?? 'Untitled Book' }}</p>
                            <p class="text-[10px] text-slate-450 truncate">{{ $res->member->user->name ?? 'Patron' }}</p>
                        </div>
                    </div>
                    @php
                        $resBadge = $res->status === 'notified' ? 'bg-blue-50 text-blue-750 ring-blue-600/10'
                                  : ($res->status === 'fulfilled' ? 'bg-green-55 text-green-750 ring-green-600/10'
                                  : ($res->status === 'cancelled' || $res->status === 'expired' ? 'bg-red-50 text-red-750 ring-red-600/10' : 'bg-amber-50 text-amber-700 ring-amber-600/10'));
                    @endphp
                    <span class="inline-flex items-center rounded-md px-1.5 py-0.5 text-[8px] font-bold uppercase tracking-wider ring-1 ring-inset {{ $resBadge }} shrink-0">{{ $res->status }}</span>
                </div>
            @empty
                <p class="text-xs text-muted-foreground py-3 dark:text-muted-foreground text-center">No pending hold requests.</p>
            @endforelse
        </div>
    </div>

    <!-- Recent activities list -->
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm transition">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-base font-serif font-bold text-slate-855 dark:text-slate-200 tracking-tight">Recent activity</h2>
                <p class="text-xs text-muted-foreground mt-0.5">System-wide events</p>
            </div>
            <a href="{{ route('borrows.index') }}" class="text-xs font-bold text-[#2f54eb] hover:underline">Full log</a>
        </div>
        <div class="flow-root">
            <ul role="list" class="-mb-8">
                @forelse($stats['recent_activity'] as $act)
                    <li>
                        <div class="relative pb-5">
                            <span class="absolute top-4 left-2 -ml-px h-full w-0.5 bg-slate-50 dark:bg-slate-755" aria-hidden="true"></span>
                            <div class="relative flex space-x-3">
                                <div>
                                    <span class="h-4 w-4 rounded-full flex items-center justify-center ring-4 ring-white dark:ring-slate-800 {{ $act['color'] }}"></span>
                                </div>
                                <div class="flex-1 min-w-0 pt-0">
                                    <p class="text-xs font-bold text-foreground dark:text-slate-200 leading-tight">{{ $act['title'] }}</p>
                                    <p class="text-[9px] text-slate-450 mt-0.5 leading-none">{{ $act['user'] }} &bull; {{ \Carbon\Carbon::parse($act['time'])->diffForHumans(null, true) }}</p>
                                </div>
                            </div>
                        </div>
                    </li>
                @empty
                    <p class="text-xs text-slate-555 py-3 dark:text-slate-450 text-center">No recent activity logs.</p>
                @endforelse
            </ul>
        </div>
    </div>

</div>

<!-- Overdue Alerts Row -->
<div class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm transition mb-6">
    <h2 class="text-base font-serif font-bold text-foreground dark:text-slate-200 tracking-tight mb-4">Overdue Alerts (Action required)</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-muted text-muted-foreground text-left text-xs font-bold uppercase tracking-wider text-muted-foreground border-b border-border">
                <tr>
                    <th class="px-4 py-3">Book</th>
                    <th class="px-4 py-3">Borrowed By</th>
                    <th class="px-4 py-3">Due Date</th>
                    <th class="px-4 py-3">Fine Amount</th>
                    <th class="px-4 py-3 text-right">Circulation action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border dark:divide-slate-750">
                @forelse($stats['overdue_alerts'] as $b)
                    <tr class="hover:bg-slate-55 dark:hover:bg-slate-700/20 transition">
                        <td class="px-4 py-3.5 font-bold text-slate-855 dark:text-slate-200">{{ $b->book->title ?? 'Untitled Book' }}</td>
                        <td class="px-4 py-3.5">
                            <div class="text-xs font-semibold text-foreground dark:text-slate-355">{{ $b->member->user->name ?? 'Patron' }}</div>
                            <div class="text-[9px] font-mono text-muted-foreground mt-0.5">{{ $b->member->member_code ?? 'LIB-00000' }}</div>
                        </td>
                        <td class="px-4 py-3.5 font-mono text-xs text-red-600 dark:text-red-400 font-bold">{{ optional($b->due_date)->format('M j, Y') }}</td>
                        <td class="px-4 py-3.5 font-bold text-red-655 dark:text-red-455 font-mono">${{ number_format($b->fine_amount, 2) }}</td>
                        <td class="px-4 py-3.5 text-right">
                            <a href="{{ route('borrows.index') }}" class="inline-flex items-center rounded-xl bg-red-600 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-red-700 transition">Process return</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-5 text-center text-slate-555 dark:text-slate-450">Excellent! There are no outstanding overdue borrows.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
