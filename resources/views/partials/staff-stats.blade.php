<div class="grid grid-cols-2 gap-4 md:grid-cols-4">
    <div class="rounded-xl bg-white p-5 shadow">
        <p class="text-sm text-slate-500">Total Books</p>
        <p class="mt-1 text-3xl font-bold">{{ $stats['total_books'] }}</p>
    </div>
    <div class="rounded-xl bg-white p-5 shadow">
        <p class="text-sm text-slate-500">Active Borrows</p>
        <p class="mt-1 text-3xl font-bold">{{ $stats['active_borrows'] }}</p>
    </div>
    <div class="rounded-xl bg-white p-5 shadow">
        <p class="text-sm text-slate-500">Overdue</p>
        <p class="mt-1 text-3xl font-bold text-red-600">{{ $stats['overdue_count'] }}</p>
    </div>
    <div class="rounded-xl bg-white p-5 shadow">
        <p class="text-sm text-slate-500">Members</p>
        <p class="mt-1 text-3xl font-bold">{{ $stats['members'] }}</p>
    </div>
</div>

<div class="mt-6 grid gap-6 md:grid-cols-2">
    {{-- Stock Overview widget (AC-30, AC-71) --}}
    <div class="rounded-xl bg-white p-6 shadow">
        <h2 class="mb-4 text-lg font-semibold">Stock Overview</h2>
        <div class="grid grid-cols-2 gap-3">
            <div class="rounded-lg bg-blue-50 p-4">
                <p class="text-sm text-blue-700">Upcoming</p>
                <p class="text-2xl font-bold text-blue-700">{{ $stats['stock']['upcoming'] }}</p>
            </div>
            <div class="rounded-lg bg-green-50 p-4">
                <p class="text-sm text-green-700">New Arrivals</p>
                <p class="text-2xl font-bold text-green-700">{{ $stats['stock']['new'] }}</p>
            </div>
            <div class="rounded-lg bg-red-50 p-4">
                <p class="text-sm text-red-700">Unavailable</p>
                <p class="text-2xl font-bold text-red-700">{{ $stats['stock']['unavailable'] }}</p>
            </div>
            <div class="rounded-lg bg-slate-100 p-4">
                <p class="text-sm text-slate-600">Available</p>
                <p class="text-2xl font-bold text-slate-700">{{ $stats['stock']['available'] }}</p>
            </div>
        </div>
    </div>

    {{-- Top genres chart (AC-71) --}}
    <div class="rounded-xl bg-white p-6 shadow">
        <h2 class="mb-4 text-lg font-semibold">Top Genres</h2>
        @php $max = $stats['top_genres']->max() ?: 1; @endphp
        <div class="space-y-3">
            @forelse($stats['top_genres'] as $genre => $count)
                <div>
                    <div class="flex justify-between text-sm">
                        <span>{{ $genre }}</span><span class="text-slate-500">{{ $count }}</span>
                    </div>
                    <div class="mt-1 h-2 rounded bg-slate-100">
                        <div class="h-2 rounded bg-slate-800" style="width: {{ ($count / $max) * 100 }}%"></div>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500">No genre data yet.</p>
            @endforelse
        </div>
    </div>
</div>
