@extends('layouts.app')
@section('title', $member->user->name)

@section('content')
<div class="mb-4">
    <a href="{{ route('members.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-muted-foreground hover:text-[#2f54eb] transition">
        &larr; Back to members
    </a>
</div>

<div class="mt-4 grid gap-6 md:grid-cols-3">
    
    {{-- Member details card --}}
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm transition duration-250">
        <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-primary/10 text-primary mb-4">
            <x-icon name="users" class="h-6 w-6" />
        </span>
        <h1 class="text-xl font-bold text-foreground dark:text-slate-100 tracking-tight">{{ $member->user->name }}</h1>
        <p class="text-sm text-muted-foreground mt-0.5">{{ $member->user->email }}</p>

        @if($member->user->role === 'member')
            @php
                $membershipStatus = $member->membership_expires_at === null
                    ? 'No expiry date'
                    : ($member->hasExpiredMembership() ? 'Expired' : 'Active');
                $membershipStatusClass = $member->membership_expires_at === null
                    ? 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'
                    : ($member->hasExpiredMembership()
                        ? 'bg-red-50 text-red-700 border border-red-200 dark:bg-red-950/40 dark:text-red-400 dark:border-red-900/50'
                        : 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-400 dark:border-emerald-900/50');
            @endphp
        @endif
        
        <dl class="mt-5 space-y-3.5 text-sm border-t border-border pt-5">
            <div class="flex justify-between">
                <dt class="text-muted-foreground dark:text-muted-foreground font-medium">Member code</dt>
                <dd class="font-mono font-bold text-foreground dark:text-slate-200">{{ $member->member_code }}</dd>
            </div>
            @if($member->user->role === 'member')
                <div class="flex justify-between items-center gap-3">
                    <dt class="text-muted-foreground dark:text-muted-foreground font-medium">Membership status</dt>
                    <dd class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider {{ $membershipStatusClass }}">
                        {{ $membershipStatus }}
                    </dd>
                </div>
            @else
                <div class="flex justify-between">
                    <dt class="text-muted-foreground dark:text-muted-foreground font-medium">Account role</dt>
                    <dd class="font-bold text-foreground dark:text-slate-200">{{ ucfirst($member->user->role) }}</dd>
                </div>
            @endif
            <div class="flex justify-between">
                <dt class="text-muted-foreground dark:text-muted-foreground font-medium">Active borrows</dt>
                <dd class="font-bold text-foreground dark:text-slate-200">{{ $member->active_borrows_count }}</dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-muted-foreground dark:text-muted-foreground font-medium">Outstanding fine</dt>
                <dd class="font-bold text-red-650 dark:text-red-400">${{ number_format($member->fine_total, 2) }}</dd>
            </div>
            @if($member->user->role === 'member')
                <div class="flex justify-between">
                    <dt class="text-muted-foreground dark:text-muted-foreground font-medium">Expires</dt>
                    <dd class="font-semibold text-slate-700 dark:text-slate-300">{{ optional($member->membership_expires_at)->format('M j, Y') ?? '—' }}</dd>
                </div>
            @endif
        </dl>
    </div>

    {{-- Borrow History --}}
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm md:col-span-2 transition duration-250">
        <h2 class="mb-4 text-base font-bold text-foreground dark:text-slate-200 tracking-tight">Borrow History</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-muted text-muted-foreground text-left text-xs font-bold uppercase tracking-wider text-muted-foreground border-b border-border">
                    <tr>
                        <th class="px-4 py-3.5">Book</th>
                        <th class="px-4 py-3.5">Borrowed</th>
                        <th class="px-4 py-3.5">Due Date</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5">Fine</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border dark:divide-slate-750">
                    @forelse($member->borrows->sortByDesc('borrowed_at') as $b)
                        <tr class="hover:bg-slate-55 dark:hover:bg-slate-700/20 transition">
                            <td class="px-4 py-4 font-bold text-foreground dark:text-slate-200 max-w-[200px] truncate">{{ $b->book->title ?? '—' }}</td>
                            <td class="px-4 py-4 text-foreground/80 dark:text-muted-foreground font-mono text-xs">{{ optional($b->borrowed_at)->format('M j, Y') }}</td>
                            <td class="px-4 py-4 text-foreground/80 dark:text-muted-foreground font-mono text-xs">{{ optional($b->due_date)->format('M j, Y') }}</td>
                            <td class="px-4 py-4">
                                @php
                                    $cls = $b->status === 'returned' ? 'bg-muted text-foreground/80 dark:text-slate-350'
                                        : ($b->status === 'overdue' ? 'bg-red-100 dark:bg-red-950 text-red-750 dark:text-red-300 font-bold' : 'bg-blue-100 dark:bg-blue-950 text-blue-750 dark:text-blue-300 font-bold');
                                @endphp
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider {{ $cls }}">{{ $b->status }}</span>
                            </td>
                            <td class="px-4 py-4 {{ $b->fine_amount > 0 ? 'font-bold text-red-650 dark:text-red-400' : 'text-muted-foreground' }}">${{ number_format($b->fine_amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-muted-foreground dark:text-muted-foreground">No borrow history found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
