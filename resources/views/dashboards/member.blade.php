@extends('layouts.app')
@section('title', 'Member Dashboard')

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
        <p class="text-sm text-slate-450 mt-1">Here is a summary of your library account and current checkouts.</p>
    </div>
</div>

<!-- Summary Metrics Grid (4 compact cards) -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-3.5 mb-6">
    <!-- Card 1: Member Code -->
    <div class="rounded-xl border border-border bg-card p-3 shadow-sm transition hover:shadow-md duration-150">
        <div class="flex items-center justify-between">
            <p class="text-[9px] font-bold text-muted-foreground uppercase tracking-wider">Member Code</p>
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                <x-icon name="users" class="h-3.5 w-3.5" />
            </span>
        </div>
        <p class="text-xl font-bold text-foreground font-serif tracking-tight mt-1">{{ $stats['member_code'] }}</p>
        <p class="text-[9px] text-emerald-600 dark:text-emerald-500 font-semibold mt-0.5">Active Account</p>
    </div>

    <!-- Card 2: Active Borrows -->
    <div class="rounded-xl border border-border bg-card p-3 shadow-sm transition hover:shadow-md duration-150">
        <div class="flex items-center justify-between">
            <p class="text-[9px] font-bold text-muted-foreground uppercase tracking-wider">Active Borrows</p>
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400">
                <x-icon name="borrows" class="h-3.5 w-3.5" />
            </span>
        </div>
        <p class="text-xl font-bold text-foreground font-serif tracking-tight mt-1">{{ $stats['active_borrows'] }}</p>
        <p class="text-[9px] text-slate-500 dark:text-slate-400 font-semibold mt-0.5">Max limit: 3 active borrows</p>
    </div>

    <!-- Card 3: Outstanding Fine -->
    <div class="rounded-xl border border-border bg-card p-3 shadow-sm transition hover:shadow-md duration-150">
        <div class="flex items-center justify-between">
            <p class="text-[9px] font-bold text-muted-foreground uppercase tracking-wider">Outstanding Fine</p>
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </span>
        </div>
        <p class="text-xl font-bold text-foreground font-serif tracking-tight mt-1 {{ $stats['outstanding_fine'] > 0 ? 'text-red-600 dark:text-red-400' : '' }}">${{ number_format($stats['outstanding_fine'], 2) }}</p>
        <p class="text-[9px] font-semibold mt-0.5 {{ $stats['outstanding_fine'] > 0 ? 'text-red-650 dark:text-red-455' : 'text-slate-500 dark:text-slate-400' }}">
            {{ $stats['outstanding_fine'] > 0 ? 'Payment required' : 'Account clear' }}
        </p>
    </div>

    <!-- Card 4: Membership Expiry -->
    <div class="rounded-xl border border-border bg-card p-3 shadow-sm transition hover:shadow-md duration-150">
        <div class="flex items-center justify-between">
            <p class="text-[9px] font-bold text-muted-foreground uppercase tracking-wider">Membership Expires</p>
            <span class="flex h-7 w-7 items-center justify-center rounded-lg {{ $stats['membership_expired'] ? 'bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400' : 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400' }}">
                <x-icon name="calendar" class="h-3.5 w-3.5" />
            </span>
        </div>
        <p class="text-xl font-bold text-foreground font-serif tracking-tight mt-1">
            {{ optional($stats['membership_expires_at'])->format('M d, Y') ?? 'No expiry' }}
        </p>
        <p class="text-[9px] font-semibold mt-0.5 {{ $stats['membership_expired'] ? 'text-red-650 dark:text-red-455' : 'text-slate-500 dark:text-slate-400' }}">
            {{ $stats['membership_expired'] ? 'Renewal required' : $stats['active_reservations'] . ' active holds' }}
        </p>
    </div>
</div>

<!-- Detailed Split Content Rows -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    
    <!-- Left Side: Active Borrows Table (2 Columns) -->
    <div class="lg:col-span-2 rounded-2xl border border-border bg-card text-card-foreground p-5 shadow-sm transition">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-base font-serif font-bold text-slate-855 dark:text-slate-200 tracking-tight">Currently Borrowed</h2>
                <p class="text-xs text-muted-foreground mt-0.5">Your currently checked out materials</p>
            </div>
            @if($stats['active_borrows'] > 0)
                <span class="text-xs font-bold text-[#2f54eb]">Status active</span>
            @endif
        </div>

        <div class="overflow-x-auto border border-border rounded-xl">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 dark:bg-slate-900 text-muted-foreground text-[10px] font-bold uppercase tracking-wider border-b border-border select-none">
                    <tr>
                        <th class="px-4 py-2.5">Book Title</th>
                        <th class="px-4 py-2.5">Borrowed Date</th>
                        <th class="px-4 py-2.5">Due Date</th>
                        <th class="px-4 py-2.5">Fine Status</th>
                        <th class="px-4 py-2.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border bg-card">
                    @forelse($activeBorrows as $b)
                        <tr class="hover:bg-slate-50/40 dark:hover:bg-slate-850/30 transition-colors duration-150">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-6.5 shrink-0 items-center justify-center overflow-hidden rounded bg-slate-50 dark:bg-slate-900 border border-border text-muted-foreground shadow-sm">
                                        @include('partials.book-cover', [
                                            'cover_image' => $b->book?->cover_image,
                                            'title' => $b->book?->title ?? 'Book',
                                            'genre' => $b->book?->genre,
                                            'imgClass' => 'h-full w-full object-contain p-0.5'
                                        ])
                                    </div>
                                    <div class="min-w-0">
                                        <span class="font-bold text-slate-900 dark:text-white text-[12px] truncate block max-w-[170px]">
                                            {{ $b->book->title ?? 'Untitled Book' }}
                                        </span>
                                        <p class="text-[9px] text-muted-foreground truncate">{{ $b->book->author ?? 'Unknown Author' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-700 dark:text-slate-300 font-medium">
                                {{ optional($b->borrowed_at)->format('M d, Y') ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-700 dark:text-slate-300 font-semibold font-mono">
                                {{ optional($b->due_date)->format('M d, Y') ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap font-bold text-slate-900 dark:text-white">
                                ${{ number_format($b->fine_amount ?: 0.00, 2) }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($b->status === 'overdue')
                                    <span class="inline-flex items-center gap-1 rounded-full bg-red-50 text-red-700 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider">
                                        <span class="h-1 w-1 rounded-full bg-red-700"></span> Overdue
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 text-blue-700 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider">
                                        <span class="h-1 w-1 rounded-full bg-blue-700"></span> Active
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400 font-medium">
                                <p class="text-xs">You have no active borrowings in your account.</p>
                                <a href="{{ route('books.index') }}" class="mt-1.5 inline-block text-xs font-bold text-[#2f54eb] hover:underline">Find a book in the catalog &rarr;</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Right Side: Personal hold queues and Reviews (1 Column) -->
    <div class="flex flex-col gap-6">
        
        <!-- My Reservations Queue -->
        <div class="rounded-2xl border border-border bg-card text-card-foreground p-5 shadow-sm transition">
            <div class="flex items-center justify-between mb-3.5">
                <div>
                    <h2 class="text-base font-serif font-bold text-slate-855 dark:text-slate-200 tracking-tight">My Reservations</h2>
                    <p class="text-xs text-muted-foreground mt-0.5">Your hold requests</p>
                </div>
                <a href="{{ route('reservations.index') }}" class="text-xs font-bold text-[#2f54eb] hover:underline">View all</a>
            </div>

            <div class="space-y-2.5">
                @forelse($reservations as $r)
                    <div class="flex items-center justify-between gap-3 p-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-border transition hover:bg-slate-100/50">
                        <div class="min-w-0">
                            <span class="text-xs font-bold text-slate-850 dark:text-slate-200 truncate block leading-snug">
                                {{ $r->book->title ?? 'Book' }}
                            </span>
                            <span class="text-[9px] text-muted-foreground uppercase tracking-wide font-semibold font-sans">
                                Requested {{ $r->created_at->diffForHumans() }}
                            </span>
                        </div>
                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[8px] font-bold uppercase tracking-wider ring-1 ring-inset {{
                            $r->status === 'borrowed' ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/10' :
                            ($r->status === 'cancelled' ? 'bg-red-50 text-red-750 ring-red-650/10' : 'bg-amber-50 text-amber-700 ring-amber-600/10')
                        }} shrink-0">
                            {{ $r->status }}
                        </span>
                    </div>
                @empty
                    <p class="text-xs text-slate-500 py-3 font-medium text-center">No reservations placed yet.</p>
                @endforelse
            </div>
        </div>

        <!-- My Reviews List -->
        <div class="rounded-2xl border border-border bg-card text-card-foreground p-5 shadow-sm transition">
            <div class="flex items-center justify-between mb-3.5">
                <div>
                    <h2 class="text-base font-serif font-bold text-slate-855 dark:text-slate-200 tracking-tight">My Reviews</h2>
                    <p class="text-xs text-muted-foreground mt-0.5">Your reading history feedback</p>
                </div>
                <a href="{{ route('reviews.index') }}" class="text-xs font-bold text-[#2f54eb] hover:underline">View all</a>
            </div>

            <div class="space-y-2.5">
                @forelse($reviews as $rv)
                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-border space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-850 dark:text-slate-200 truncate block max-w-[130px] leading-snug">
                                {{ $rv->book->title ?? 'Book' }}
                            </span>
                            <div class="flex gap-0.5 text-amber-500 dark:text-amber-400 shrink-0">
                                @for($i = 1; $i <= 5; $i++)
                                    <svg class="h-2.5 w-2.5 {{ $i <= $rv->rating ? 'fill-current' : 'text-slate-300 dark:text-slate-700' }}" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                    </svg>
                                @endfor
                            </div>
                        </div>
                        <p class="text-[10px] text-slate-500 line-clamp-1 italic">
                            "{{ $rv->comment }}"
                        </p>
                    </div>
                @empty
                    <p class="text-xs text-slate-500 py-3 font-medium text-center">You haven't written any reviews yet.</p>
                @endforelse
            </div>
        </div>

    </div>
</div>
@endsection
