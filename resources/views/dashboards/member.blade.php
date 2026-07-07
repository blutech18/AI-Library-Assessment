@extends('layouts.app')
@section('title', 'Home')

@section('content')
@php
    $parts = explode(' ', auth()->user()->name);
    $firstName = count($parts) > 1 && in_array(strtolower($parts[0]), ['dr.', 'dr'], true) ? $parts[0] . ' ' . $parts[1] : $parts[0];
    $dueSoon = $activeBorrows->filter(fn($b) => $b->due_date && now()->diffInDays($b->due_date, false) <= 3 && now()->diffInDays($b->due_date, false) >= 0);
    $overdue = $activeBorrows->filter(fn($b) => $b->status === 'overdue' || ($b->due_date && now()->gt($b->due_date)));
@endphp

<div class="mx-auto max-w-6xl space-y-5">
    <section class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between rounded-2xl bg-white dark:blueprint-bg border border-border dark:border-white/10 p-6 shadow-sm mb-5">
        <div class="flex items-center gap-4">
            <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-primary dark:bg-white/10 text-xl font-extrabold text-white shadow-lg shadow-blue-500/20 dark:shadow-none border dark:border-white/20">
                {{ \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->map(fn($p) => mb_substr($p, 0, 1))->take(2)->implode('') }}
            </div>
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-primary dark:text-white/70">Adaptive Library</p>
                <h1 class="text-2xl font-extrabold text-foreground dark:text-white">Welcome back, {{ $firstName }}!</h1>
                <div class="mt-3 flex flex-wrap gap-2">
                    <span class="library-chip bg-blue-100 dark:bg-white/20 text-blue-700 dark:text-white dark:border dark:border-white/20">Library Card {{ $stats['member_code'] }}</span>
                    <span class="library-chip {{ $stats['membership_expired'] ? 'bg-red-100 dark:bg-red-500/30 text-red-700 dark:text-red-100 dark:border dark:border-red-400/30' : 'bg-emerald-100 dark:bg-emerald-500/30 text-emerald-800 dark:text-emerald-100 dark:border dark:border-emerald-400/30' }}">
                        {{ $stats['membership_expired'] ? 'Renewal needed' : 'Active member' }}
                    </span>
                </div>
            </div>
        </div>
    </section>

    @if($stats['outstanding_fine'] > 0 || $overdue->isNotEmpty())
        <div class="rounded-xl border border-red-200 dark:border-red-900/30 bg-red-50 dark:bg-red-900/20 px-4 py-3 text-sm font-semibold text-red-700 dark:text-red-400">
            {{ $overdue->count() }} {{ Str::plural('book', $overdue->count()) }} overdue. Outstanding fine: ${{ number_format($stats['outstanding_fine'], 2) }}.
        </div>
    @endif

    <section class="overflow-hidden rounded-2xl border border-border bg-card shadow-sm">
        <div class="bg-primary px-5 py-4 text-white">
            <p class="text-[10px] font-bold uppercase tracking-[0.1em] text-white/70">My Library Card</p>
            <h2 class="mt-1 text-lg font-extrabold">Current Library Status</h2>
        </div>
        <div class="grid gap-4 p-5 sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-border">
            <div class="space-y-1">
                <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-blue-600 dark:text-blue-400">Borrowed</p>
                <div class="h-9 flex items-baseline">
                    <span class="text-3xl font-extrabold text-foreground leading-none">{{ $stats['active_borrows'] }}</span>
                </div>
                <p class="text-xs text-muted-foreground">Max 3 active books</p>
            </div>
            <div class="space-y-1 sm:pl-4">
                <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-amber-600 dark:text-amber-500">Due Soon</p>
                <div class="h-9 flex items-baseline">
                    <span class="text-3xl font-extrabold text-foreground leading-none">{{ $dueSoon->count() }}</span>
                </div>
                <p class="text-xs text-muted-foreground">Next 3 days</p>
            </div>
            <div class="space-y-1 sm:pl-4">
                <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-purple-600 dark:text-purple-400">Reservations</p>
                <div class="h-9 flex items-baseline">
                    <span class="text-3xl font-extrabold text-foreground leading-none">{{ $stats['active_reservations'] }}</span>
                </div>
                <p class="text-xs text-muted-foreground">Pending holds</p>
            </div>
            <div class="space-y-1 sm:pl-4">
                <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-emerald-600 dark:text-emerald-400">Expires</p>
                <div class="h-9 flex items-baseline">
                    <span class="text-3xl font-extrabold text-foreground leading-none">{{ optional($stats['membership_expires_at'])->format('M d, Y') ?? 'No expiry' }}</span>
                </div>
                <p class="text-xs text-muted-foreground">Membership</p>
            </div>
        </div>
    </section>

    <section>
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-base font-bold text-foreground">Quick Actions</h2>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <a href="{{ route('books.index') }}" class="relative overflow-hidden rounded-2xl border border-blue-500/20 bg-gradient-to-br from-blue-500 to-indigo-600 p-5 text-white shadow-lg shadow-blue-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-blue-500/30 flex flex-col justify-between min-h-[120px] group">
                <div class="relative z-10">
                    <p class="text-base font-extrabold tracking-tight">Browse Catalog</p>
                    <p class="mt-1 text-[11px] font-medium text-white/80">Find books and authors</p>
                    <span class="mt-5 inline-flex rounded-xl bg-white/10 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider backdrop-blur-md ring-1 ring-inset ring-white/20 transition-colors group-hover:bg-white/20">Open</span>
                </div>
            </a>
            <a href="{{ route('reservations.index') }}" class="relative overflow-hidden rounded-2xl border border-purple-500/20 bg-gradient-to-br from-purple-500 to-fuchsia-600 p-5 text-white shadow-lg shadow-purple-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-purple-500/30 flex flex-col justify-between min-h-[120px] group">
                <div class="relative z-10">
                    <p class="text-base font-extrabold tracking-tight">Reservations</p>
                    <p class="mt-1 text-[11px] font-medium text-white/80">Track your hold queue</p>
                    <span class="mt-5 inline-flex rounded-xl bg-white/10 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider backdrop-blur-md ring-1 ring-inset ring-white/20 transition-colors group-hover:bg-white/20">View</span>
                </div>
            </a>
            <a href="{{ route('recommendations') }}" class="relative overflow-hidden rounded-2xl border border-emerald-500/20 bg-gradient-to-br from-emerald-500 to-teal-600 p-5 text-white shadow-lg shadow-emerald-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-emerald-500/30 flex flex-col justify-between min-h-[120px] group">
                <div class="relative z-10">
                    <p class="text-base font-extrabold tracking-tight">Recommended Books</p>
                    <p class="mt-1 text-[11px] font-medium text-white/80">Personalized picks</p>
                    <span class="mt-5 inline-flex rounded-xl bg-white/10 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider backdrop-blur-md ring-1 ring-inset ring-white/20 transition-colors group-hover:bg-white/20">Explore</span>
                </div>
            </a>
            <a href="{{ route('reviews.index') }}" class="relative overflow-hidden rounded-2xl border border-rose-500/20 bg-gradient-to-br from-rose-500 to-pink-600 p-5 text-white shadow-lg shadow-rose-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-rose-500/30 flex flex-col justify-between min-h-[120px] group">
                <div class="relative z-10">
                    <p class="text-base font-extrabold tracking-tight">My Reviews</p>
                    <p class="mt-1 text-[11px] font-medium text-white/80">Reading feedback</p>
                    <span class="mt-5 inline-flex rounded-xl bg-white/10 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider backdrop-blur-md ring-1 ring-inset ring-white/20 transition-colors group-hover:bg-white/20">Open</span>
                </div>
            </a>
        </div>
    </section>

    <section class="grid gap-5 lg:grid-cols-3">
        <div class="rounded-2xl border border-border bg-card p-5 shadow-sm lg:col-span-2 min-w-0">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-muted-foreground">Where you left off</p>
                    <h2 class="mt-1 text-base font-bold text-foreground">Borrowed Books</h2>
                </div>
                <a href="{{ route('borrows.index') }}" class="text-xs font-bold text-primary">View all</a>
            </div>
            <div class="space-y-3">
                @forelse($activeBorrows as $b)
                    @php
                        $daysLeft = $b->due_date ? now()->startOfDay()->diffInDays($b->due_date->copy()->startOfDay(), false) : null;
                        $isLate = $daysLeft !== null && $daysLeft < 0;
                    @endphp
                    <a href="{{ route('books.show', $b->book) }}" class="flex items-center gap-3 rounded-xl border border-border bg-white dark:bg-slate-900/50 p-3 transition hover:bg-muted/50">
                        <div class="h-12 w-9 shrink-0 overflow-hidden rounded-lg border border-border bg-muted">
                            @include('partials.book-cover', [
                                'cover_image' => $b->book?->cover_image,
                                'title' => $b->book?->title ?? 'Book',
                                'genre' => $b->book?->genre,
                                'imgClass' => 'h-full w-full object-cover'
                            ])
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-bold text-foreground">{{ $b->book->title ?? 'Untitled Book' }}</p>
                            <p class="truncate text-xs text-muted-foreground">{{ $b->book->author ?? 'Unknown Author' }}</p>
                        </div>
                        <span class="library-chip {{ $isLate ? 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400' : ($daysLeft !== null && $daysLeft <= 3 ? 'bg-amber-100 dark:bg-amber-900/30 text-amber-800 dark:text-amber-400' : 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400') }}">
                            {{ $isLate ? abs($daysLeft) . 'd overdue' : ($daysLeft === 0 ? 'Due today' : 'Due ' . optional($b->due_date)->format('M j')) }}
                        </span>
                    </a>
                @empty
                    <div class="py-10 text-center">
                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-primary/10 text-primary">
                            <x-icon name="book" class="h-6 w-6" />
                        </div>
                        <p class="mt-3 text-sm font-bold text-foreground">No books borrowed</p>
                        <p class="mt-1 text-xs text-muted-foreground">Books you borrow from the library will appear here.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <div class="space-y-5 min-w-0">
            <div class="rounded-2xl border border-border bg-card p-5 shadow-sm">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-base font-bold text-foreground">My Reservations</h2>
                    <a href="{{ route('reservations.index') }}" class="text-xs font-bold text-primary">View all</a>
                </div>
                <div class="space-y-2.5">
                    @forelse($reservations as $r)
                        <div class="rounded-xl bg-muted p-3">
                            <p class="truncate text-xs font-bold text-foreground">{{ $r->book->title ?? 'Book' }}</p>
                            <div class="mt-2 flex items-center justify-between">
                                <span class="text-[10px] font-semibold text-muted-foreground">Requested {{ $r->created_at->diffForHumans() }}</span>
                                <span class="library-chip {{ $r->status === 'borrowed' ? 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400' : ($r->status === 'cancelled' ? 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400' : 'bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400') }}">{{ ucfirst($r->status) }}</span>
                            </div>
                        </div>
                    @empty
                        <p class="py-4 text-center text-xs text-muted-foreground">No reservations yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-2xl border border-border bg-card p-5 shadow-sm">
                <h2 class="text-base font-bold text-foreground">Recent Reviews</h2>
                <div class="mt-4 space-y-2.5">
                    @forelse($reviews as $rv)
                        <div class="rounded-xl bg-muted p-3">
                            <p class="truncate text-xs font-bold text-foreground">{{ $rv->book->title ?? 'Book' }}</p>
                            <p class="mt-1 line-clamp-1 text-[11px] text-muted-foreground">{{ $rv->rating }} stars &middot; {{ $rv->comment ?: 'No comment' }}</p>
                        </div>
                    @empty
                        <p class="py-4 text-center text-xs text-muted-foreground">Reviews you write will appear here.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
