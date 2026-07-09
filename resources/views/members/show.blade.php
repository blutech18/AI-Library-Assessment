@extends('layouts.app')
@section('title', $member->user->name)

@section('content')
<div class="mb-4">
    <a href="{{ route('members.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-muted-foreground hover:text-primary transition">
        &larr; Back to members
    </a>
</div>

@if(session('status'))
    <div class="mb-4 rounded-xl border border-green-200 bg-emerald-55 dark:bg-emerald-950/40 p-4 text-sm font-semibold text-emerald-800 dark:text-emerald-400">
        {{ session('status') }}
    </div>
@endif
@if($errors->any())
    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 dark:bg-red-950/40 p-4 text-sm font-semibold text-red-700 dark:text-red-400">
        {{ $errors->first() }}
    </div>
@endif

@php
    $initials = \Illuminate\Support\Str::of($member->user->name)->explode(' ')->map(fn($p) => mb_substr($p,0,1))->take(2)->implode('');
    $isExpired = $member->hasExpiredMembership();
    $isArchived = $member->user->status === 'archived';
@endphp

{{-- Member Hero Banner --}}
<div class="rounded-3xl border border-border bg-card p-6 shadow-sm mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-6 relative overflow-hidden">
    <div class="absolute inset-y-0 left-0 w-1 bg-gradient-to-y from-primary to-indigo-500"></div>
    <div class="flex items-center gap-4 relative z-10">
        <!-- Large circular avatar -->
        <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl border border-primary/20 bg-gradient-to-br from-blue-50 to-indigo-100 text-xl font-black uppercase text-primary shadow-sm dark:border-white/10 dark:from-[#234EF4] dark:to-[#4F6BFF] dark:text-white">
            {{ $initials }}
        </span>
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-xl font-extrabold tracking-tight text-foreground">{{ $member->user->name }}</h1>
                <span class="font-mono text-2xs font-bold uppercase tracking-wider text-muted-foreground bg-muted px-2.5 py-0.5 rounded-full border border-border">#{{ $member->member_code }}</span>
            </div>
            <p class="text-xs text-muted-foreground font-semibold mt-1">{{ $member->user->email }}</p>
            <div class="mt-2.5 flex flex-wrap gap-1.5">
                <!-- Status Badges -->
                @if($isArchived)
                    <span class="inline-flex rounded-full bg-slate-500/10 px-2 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-slate-650 dark:text-slate-400 border border-slate-500/20">Archived</span>
                @else
                    <span class="inline-flex rounded-full bg-emerald-500/10 px-2 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">Active Account</span>
                @endif

                @if($member->user->role === 'member')
                    @if($isExpired)
                        <span class="inline-flex rounded-full bg-rose-500/10 px-2 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-rose-600 dark:text-rose-400 border border-rose-500/20">Membership Expired</span>
                    @else
                        <span class="inline-flex rounded-full bg-emerald-500/10 px-2 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">Membership Active</span>
                    @endif
                @endif

                <span class="inline-flex rounded-full bg-primary/10 px-2.5 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-primary border border-primary/20">{{ ucfirst($member->user->role) }}</span>
            </div>
        </div>
    </div>
    
    <!-- Quick Stats Grid -->
    <div class="grid grid-cols-2 gap-4 md:gap-6 min-w-[200px] md:min-w-[280px]">
        <div class="rounded-2xl border border-border bg-muted/20 p-3.5 flex flex-col justify-center">
            <span class="text-[9px] font-extrabold uppercase tracking-wider text-muted-foreground">Active Loans</span>
            <span class="text-xl font-black text-foreground mt-1">{{ $member->active_borrows_count }}</span>
        </div>
        <div class="rounded-2xl border border-border bg-muted/20 p-3.5 flex flex-col justify-center">
            <span class="text-[9px] font-extrabold uppercase tracking-wider text-muted-foreground">Fines Due</span>
            <span class="text-xl font-black mt-1 {{ $member->live_fine_total > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                {{ library_money($member->live_fine_total) }}
            </span>
        </div>
    </div>
</div>

{{-- Visit Stats --}}
<div class="mb-6 rounded-3xl border border-border bg-card text-card-foreground shadow-sm overflow-hidden">
    <div class="flex flex-col gap-3 border-b border-border bg-muted/20 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-base font-black text-foreground">Library Visit Activity</h2>
            <p class="mt-0.5 text-xs font-semibold text-muted-foreground">Physical check-in/out history and dwell time for this member.</p>
        </div>
        @if($visitStats['active'] > 0)
            <span class="inline-flex w-fit rounded-full bg-emerald-500/10 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-600 ring-1 ring-emerald-500/20">Currently Inside</span>
        @endif
    </div>
    <div class="grid gap-4 p-6 md:grid-cols-4">
        <div class="rounded-2xl border border-sky-500/20 bg-sky-500/10 p-4">
            <p class="text-[10px] font-black uppercase tracking-wider text-sky-700 dark:text-sky-300">Total Visits</p>
            <p class="mt-2 text-2xl font-black text-foreground">{{ $visitStats['total'] }}</p>
        </div>
        <div class="rounded-2xl border border-emerald-500/20 bg-emerald-500/10 p-4">
            <p class="text-[10px] font-black uppercase tracking-wider text-emerald-700 dark:text-emerald-300">This Month</p>
            <p class="mt-2 text-2xl font-black text-foreground">{{ $visitStats['this_month'] }}</p>
        </div>
        <div class="rounded-2xl border border-violet-500/20 bg-violet-500/10 p-4">
            <p class="text-[10px] font-black uppercase tracking-wider text-violet-700 dark:text-violet-300">Avg Dwell</p>
            <p class="mt-2 text-2xl font-black text-foreground">{{ $visitStats['average_minutes'] }}m</p>
        </div>
        <div class="rounded-2xl border border-amber-500/20 bg-amber-500/10 p-4">
            <p class="text-[10px] font-black uppercase tracking-wider text-amber-700 dark:text-amber-300">Last Visit</p>
            <p class="mt-2 text-sm font-black text-foreground">{{ optional($visitStats['last_visit']?->checked_in_at)->format('M j, g:i A') ?: 'None yet' }}</p>
        </div>
    </div>
    <div class="border-t border-border">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-border bg-muted/10 text-left text-[10px] font-black uppercase tracking-wider text-muted-foreground">
                    <tr>
                        <th class="px-6 py-3">Purpose</th>
                        <th class="px-6 py-3">Checked In</th>
                        <th class="px-6 py-3">Checked Out</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3">Duration</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($memberVisits as $visit)
                        <tr>
                            <td class="px-6 py-4 font-semibold text-foreground">{{ $visit->purpose ?: 'N/A' }}</td>
                            <td class="px-6 py-4 font-mono text-xs text-muted-foreground">{{ optional($visit->checked_in_at)->format('M j, Y g:i A') }}</td>
                            <td class="px-6 py-4 font-mono text-xs text-muted-foreground">{{ optional($visit->checked_out_at)->format('M j, Y g:i A') ?: '-' }}</td>
                            <td class="px-6 py-4">
                                @if($visit->checked_out_at)
                                    <span class="rounded-full bg-sky-500/10 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-sky-700 ring-1 ring-sky-500/20 dark:text-sky-300">Checked Out</span>
                                @elseif($visit->duration_minutes >= 240)
                                    <span class="rounded-full bg-amber-500/10 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-amber-700 ring-1 ring-amber-500/20 dark:text-amber-300">Long Visit</span>
                                @else
                                    <span class="rounded-full bg-emerald-500/10 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-700 ring-1 ring-emerald-500/20 dark:text-emerald-300">Inside</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 font-bold text-foreground">{{ $visit->duration_label }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-sm font-semibold text-muted-foreground">No library visits recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 gap-6 items-start">
    <div class="space-y-6">
        
        {{-- Latest Borrow Receipt --}}
        @if($latestBorrowReceipt)
            <div class="rounded-2xl border border-primary/20 bg-primary/5 p-6 shadow-sm relative overflow-hidden">
                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-primary to-indigo-500"></div>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <p class="text-[10px] font-extrabold uppercase tracking-wider text-primary">Latest Issue Receipt</p>
                        <h2 class="mt-1 text-lg font-black tracking-tight text-foreground">{{ $latestBorrowReceipt->book->title ?? 'Borrowed book' }}</h2>
                        <p class="mt-1 text-xs font-semibold text-muted-foreground">Checkout record for {{ $member->user->name }}.</p>
                    </div>
                    <span class="inline-flex w-fit rounded-full px-3 py-1 text-[10px] font-black uppercase tracking-wider {{ $latestBorrowReceipt->display_status_badge_class }}">
                        {{ $latestBorrowReceipt->display_status_label }}
                    </span>
                </div>
                <div class="mt-4 grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-xl border border-border bg-card p-3 shadow-sm">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Receipt No.</p>
                        <p class="mt-1 font-mono font-bold text-foreground">BR-{{ str_pad($latestBorrowReceipt->id, 5, '0', STR_PAD_LEFT) }}</p>
                    </div>
                    <div class="rounded-xl border border-border bg-card p-3 shadow-sm">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Borrowed</p>
                        <p class="mt-1 font-mono font-bold text-foreground">{{ optional($latestBorrowReceipt->borrowed_at)->format('M j, Y') }}</p>
                    </div>
                    <div class="rounded-xl border border-border bg-card p-3 shadow-sm">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Due</p>
                        <p class="mt-1 font-mono font-bold text-foreground">{{ optional($latestBorrowReceipt->due_date)->format('M j, Y') }}</p>
                    </div>
                    <div class="rounded-xl border border-border bg-card p-3 shadow-sm">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Fine</p>
                        <p class="mt-1 font-bold {{ $latestBorrowReceipt->display_fine_amount > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-muted-foreground' }}">{{ library_money($latestBorrowReceipt->display_fine_amount) }}</p>
                    </div>
                </div>
            </div>
        @endif

        {{-- Borrow History List --}}
        <div class="rounded-3xl border border-border bg-card text-card-foreground shadow-sm overflow-hidden flex flex-col h-full">
            <div class="px-6 py-5 border-b border-border flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-muted/20">
                <div>
                    <h2 class="text-base font-bold text-foreground dark:text-slate-200 tracking-tight">Borrow History</h2>
                    <p class="mt-0.5 text-xs text-muted-foreground">Filter loans without leaving the page.</p>
                </div>
                <div class="inline-flex rounded-xl border border-border bg-muted p-1 shadow-sm shrink-0">
                    @foreach($borrowStatuses as $key => $label)
                        <a href="{{ route('members.show', ['member' => $member, 'status' => $key]) }}"
                           class="rounded-lg px-3 py-1 text-xs font-bold transition {{ $borrowStatus === $key ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="library-data-table w-full text-sm">
                    <thead class="bg-muted/10 text-left text-[10px] font-extrabold uppercase tracking-wider text-muted-foreground border-b border-border select-none">
                        <tr>
                            <th class="px-5 py-3.5">Book Details</th>
                            <th class="px-5 py-3.5">Borrowed Date</th>
                            <th class="px-5 py-3.5">Due Date</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Fine</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse($memberBorrows as $b)
                            <tr class="transition hover:bg-muted/45 align-middle group">
                                <td class="px-5 py-4 max-w-[240px]">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-12 w-9 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-border bg-muted text-muted-foreground shadow-sm">
                                            @include('partials.book-cover', [
                                                'cover_image' => $b->book->cover_image,
                                                'title' => $b->book->title,
                                                'genre' => $b->book->genre,
                                                'imgClass' => 'h-12 w-full object-cover'
                                            ])
                                        </div>
                                        <div class="min-w-0">
                                            <a href="{{ route('books.show', $b->book) }}" class="block max-w-[200px] truncate font-bold text-foreground transition hover:text-primary hover:underline">{{ $b->book->title ?? '—' }}</a>
                                            <div class="mt-0.5 text-xs font-medium text-muted-foreground">{{ $b->book->author }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4 font-mono text-xs text-foreground/80">{{ optional($b->borrowed_at)->format('M j, Y') }}</td>
                                <td class="px-5 py-4 font-mono text-xs text-foreground/80">{{ optional($b->due_date)->format('M j, Y') }}</td>
                                <td class="px-5 py-4">
                                    <span class="library-chip {{ $b->display_status_badge_class }}">{{ $b->display_status_label }}</span>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <span class="font-bold {{ $b->display_fine_amount > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-muted-foreground' }}">{{ library_money($b->display_fine_amount) }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center text-muted-foreground">
                                    No borrow history found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
@endsection
