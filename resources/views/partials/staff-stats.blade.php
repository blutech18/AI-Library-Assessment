<div class="grid grid-cols-2 gap-4 md:grid-cols-4">
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-5 shadow-sm transition duration-250">
        <p class="text-[10px] font-bold text-muted-foreground dark:text-muted-foreground uppercase tracking-wider">Total Books</p>
        <p class="mt-1.5 text-3xl font-extrabold text-foreground dark:text-slate-100">{{ $stats['total_books'] }}</p>
    </div>
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-5 shadow-sm transition duration-250">
        <p class="text-[10px] font-bold text-muted-foreground dark:text-muted-foreground uppercase tracking-wider">Active Borrows</p>
        <p class="mt-1.5 text-3xl font-extrabold text-foreground dark:text-slate-100">{{ $stats['active_borrows'] }}</p>
    </div>
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-5 shadow-sm transition duration-250">
        <p class="text-[10px] font-bold text-muted-foreground dark:text-muted-foreground uppercase tracking-wider">Overdue Items</p>
        <p class="mt-1.5 text-3xl font-extrabold text-red-600 dark:text-red-500">{{ $stats['overdue_count'] }}</p>
    </div>
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-5 shadow-sm transition duration-250">
        <p class="text-[10px] font-bold text-muted-foreground dark:text-muted-foreground uppercase tracking-wider">Total Members</p>
        <p class="mt-1.5 text-3xl font-extrabold text-foreground dark:text-slate-100">{{ $stats['members'] }}</p>
    </div>
</div>

<div class="mt-6 grid gap-6 md:grid-cols-2">
    {{-- Stock Overview widget (AC-30, AC-71) --}}
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm transition duration-250">
        <h2 class="mb-4 text-base font-bold text-foreground dark:text-slate-200 tracking-tight">Stock Overview</h2>
        <div class="grid grid-cols-2 gap-3">
            <div class="rounded-xl bg-blue-50 dark:bg-blue-900/20 p-4 border border-blue-100/10">
                <p class="text-xs font-semibold text-blue-700 dark:text-blue-300">Upcoming</p>
                <p class="text-2xl font-extrabold text-blue-800 dark:text-blue-200 mt-1">{{ $stats['stock']['upcoming'] }}</p>
            </div>
            <div class="rounded-xl bg-green-50 dark:bg-green-900/20 p-4 border border-green-100/10">
                <p class="text-xs font-semibold text-green-700 dark:text-green-300">New Arrivals</p>
                <p class="text-2xl font-extrabold text-green-800 dark:text-green-200 mt-1">{{ $stats['stock']['new'] }}</p>
            </div>
            <div class="rounded-xl bg-red-50 dark:bg-red-900/20 p-4 border border-red-100/10">
                <p class="text-xs font-semibold text-red-700 dark:text-red-300">Unavailable</p>
                <p class="text-2xl font-extrabold text-red-800 dark:text-red-200 mt-1">{{ $stats['stock']['unavailable'] }}</p>
            </div>
            <div class="rounded-xl bg-slate-50 dark:bg-slate-700/20 p-4 border border-slate-200/10">
                <p class="text-xs font-semibold text-foreground/80 dark:text-muted-foreground">Available</p>
                <p class="text-2xl font-extrabold text-slate-700 dark:text-slate-350 mt-1">{{ $stats['stock']['available'] }}</p>
            </div>
        </div>
    </div>

    {{-- Top genres chart (AC-71) --}}
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm transition duration-250">
        <h2 class="mb-4 text-base font-bold text-foreground dark:text-slate-200 tracking-tight">Top Genres</h2>
        @php $max = $stats['top_genres']->max() ?: 1; @endphp
        <div class="space-y-4">
            @forelse($stats['top_genres'] as $genre => $count)
                <div>
                    <div class="flex justify-between text-xs font-semibold text-slate-705 dark:text-slate-300">
                        <span>{{ $genre }}</span>
                        <span class="text-muted-foreground font-mono">{{ $count }}</span>
                    </div>
                    <div class="mt-1.5 h-2 rounded-full bg-muted">
                        <div class="h-2 rounded-full bg-primary text-primary-foreground" style="width: {{ ($count / $max) * 100 }}%"></div>
                    </div>
                </div>
            @empty
                <p class="text-sm text-muted-foreground">No genre data yet.</p>
            @endforelse
        </div>
    </div>
</div>
