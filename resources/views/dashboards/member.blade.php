@extends('layouts.app')
@section('title', 'My Dashboard')

@section('content')
@php
    $isExpired = $member ? $member->hasExpiredMembership() : false;
    $fineTotal = $member ? $member->fine_total : 0;
    $activeCount = $member ? $member->active_borrows_count : 0;
    $memberCode = $member ? $member->member_code : '—';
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
        <h1 class="text-3xl font-extrabold tracking-tight text-foreground dark:text-slate-100">Welcome back, {{ $firstName }}</h1>
        <p class="text-sm text-muted-foreground mt-1">Here's your circulation statistics and active borrows summary.</p>
    </div>
    <div>
        <a href="{{ route('books.index') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-[#2f54eb] px-4.5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-500/10 hover:bg-blue-600 transition">
            <x-icon name="collection" class="h-4.5 w-4.5" />
            <span>Browse Catalog</span>
        </a>
    </div>
</div>

<!-- Dynamic Metrics -->
<div class="grid grid-cols-1 gap-6 md:grid-cols-3 mb-8">
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-5 shadow-sm transition">
        <p class="text-xs font-bold text-slate-450 dark:text-muted-foreground uppercase tracking-wider">Member Code</p>
        <p class="mt-2 text-2xl font-black font-mono text-slate-850 dark:text-slate-200">{{ $memberCode }}</p>
    </div>
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-5 shadow-sm transition">
        <p class="text-xs font-bold text-slate-455 dark:text-muted-foreground uppercase tracking-wider">Active Borrows</p>
        <p class="mt-2 text-2xl font-black text-slate-855 dark:text-slate-200 font-mono">{{ $activeCount }} <span class="text-sm font-semibold text-muted-foreground">/ 3 limit</span></p>
    </div>
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-5 shadow-sm transition">
        <p class="text-xs font-bold text-slate-455 dark:text-muted-foreground uppercase tracking-wider">Outstanding Fine</p>
        <p class="mt-2 text-2xl font-black {{ $fineTotal > 0 ? 'text-red-655 font-bold' : 'text-slate-850 dark:text-slate-200' }} font-mono">${{ number_format($fineTotal, 2) }}</p>
    </div>
</div>

<!-- Active Borrows Section -->
<div class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm transition">
    <h2 class="text-base font-bold text-slate-850 dark:text-slate-200 tracking-tight mb-4">My active borrows</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @forelse($activeBorrows as $b)
            <div class="flex items-center justify-between rounded-xl bg-muted p-4 border border-border">
                <div class="flex items-center gap-3 min-w-0">
                    @if($b->book && $b->book->cover_image)
                        <img src="{{ asset('storage/' . $b->book->cover_image) }}" class="h-12 w-9 shrink-0 rounded object-cover shadow-sm">
                    @else
                        <span class="flex h-12 w-9 shrink-0 items-center justify-center rounded bg-muted text-muted-foreground border border-border">
                            <x-icon name="book" class="h-4.5 w-4.5" />
                        </span>
                    @endif
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-850 dark:text-slate-200 truncate">{{ $b->book->title ?? 'Untitled Book' }}</p>
                        <p class="text-[10px] text-slate-450 mt-0.5 truncate">
                            Due: <span class="font-mono">{{ optional($b->due_date)->format('M j, Y') }}</span>
                        </p>
                    </div>
                </div>
                @php
                    $statusBadge = $b->status === 'overdue' ? 'bg-red-50 text-red-750 ring-red-600/10' : 'bg-blue-50 text-blue-750 ring-blue-600/10';
                @endphp
                <span class="inline-flex items-center rounded-md px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider ring-1 ring-inset {{ $statusBadge }} shrink-0">{{ $b->status }}</span>
            </div>
        @empty
            <div class="md:col-span-2 text-center py-6 text-slate-550 dark:text-slate-450">
                <p class="text-sm font-medium">You have no active borrowings.</p>
                <a href="{{ route('books.index') }}" class="mt-2 inline-block text-xs font-bold text-[#2f54eb] hover:underline">Find a book in the catalog &rarr;</a>
            </div>
        @endforelse
    </div>
</div>
@endsection
