@extends('layouts.app')
@section('title', $member->user->name)

@section('content')
<div class="mb-4">
    <a href="{{ route('members.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-muted-foreground hover:text-[#2f54eb] transition">
        &larr; Back to members
    </a>
</div>

@if(session('status'))
    <div class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-700">
        {{ session('status') }}
    </div>
@endif
@if($errors->any())
    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
        {{ $errors->first() }}
    </div>
@endif

<div class="mt-4 grid gap-6 md:grid-cols-3">
    
    {{-- Member details card --}}
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm transition duration-250 min-w-0">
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
                        ? 'bg-red-50 dark:bg-red-950/40 text-red-700 dark:text-red-400 border border-red-200 dark:border-red-900/50'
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
                <dt class="text-muted-foreground dark:text-muted-foreground font-medium">Fine balance</dt>
                <dd class="font-bold text-red-650 dark:text-red-400">${{ number_format($member->live_fine_total, 2) }}</dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-muted-foreground dark:text-muted-foreground font-medium">Fine paid</dt>
                <dd class="font-bold text-foreground dark:text-slate-200">${{ number_format($member->fine_paid_total, 2) }}</dd>
            </div>
            @if($member->user->role === 'member')
                <div class="flex justify-between">
                    <dt class="text-muted-foreground dark:text-muted-foreground font-medium">Expires</dt>
                    <dd class="font-semibold text-slate-700 dark:text-slate-300">{{ optional($member->membership_expires_at)->format('M j, Y') ?? '—' }}</dd>
                </div>
                <div class="pt-2">
                    <div class="rounded-2xl border border-border bg-muted/40 p-4">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Record fine payment</p>
                                <p class="mt-1 text-xs text-muted-foreground">Balance due: <span class="font-bold text-foreground">${{ number_format($member->live_fine_total, 2) }}</span></p>
                            </div>
                            <span class="rounded-full bg-primary/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-primary">
                                Staff only
                            </span>
                        </div>

                        @if($member->live_fine_total > 0)
                            <form method="POST" action="{{ route('members.payments.store', $member) }}" class="mt-4 space-y-3">
                                @csrf
                                <div>
                                    <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Amount</label>
                                    <input
                                        type="number"
                                        name="amount"
                                        min="0.01"
                                        max="{{ number_format($member->live_fine_total, 2, '.', '') }}"
                                        step="0.01"
                                        value="{{ old('amount', number_format($member->live_fine_total, 2, '.', '')) }}"
                                        class="w-full rounded-xl border border-input bg-background px-3 py-2 text-sm font-semibold text-foreground shadow-sm focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring"
                                    >
                                </div>
                                <div>
                                    <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Notes</label>
                                    <textarea
                                        name="notes"
                                        rows="2"
                                        placeholder="Optional note for the payment..."
                                        class="w-full rounded-xl border border-input bg-background px-3 py-2 text-sm text-foreground shadow-sm focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring"
                                    >{{ old('notes') }}</textarea>
                                </div>
                                <button class="w-full rounded-xl bg-[#2f54eb] px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-blue-600">
                                    Record Payment
                                </button>
                            </form>
                        @else
                            <p class="mt-3 text-xs text-muted-foreground">This account has no outstanding fine balance.</p>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('members.renew', $member) }}" onsubmit="return confirm('Renew this membership for the selected number of years?');">
                        @csrf
                        <label class="mb-2 block text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Renew years</label>
                        <div class="flex items-center gap-2">
                            <input
                                type="number"
                                name="years"
                                min="1"
                                max="10"
                                value="{{ old('years', 1) }}"
                                class="w-24 rounded-xl border border-input bg-background px-3 py-2 text-sm font-semibold text-foreground shadow-sm focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring"
                            >
                            <button class="flex-1 rounded-xl bg-[#2f54eb] px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-blue-600">
                                Renew Membership
                            </button>
                        </div>
                    </form>
                    <p class="mt-2 text-[11px] text-muted-foreground">
                        Choose how many years to add. The new expiry is calculated from the current expiry if the membership is active, otherwise from today.
                    </p>
                    @if($member->finePayments->isNotEmpty())
                        <div class="mt-4">
                            <p class="mb-2 text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Recent fine payments</p>
                            <div class="space-y-2">
                                @foreach($member->finePayments->sortByDesc('paid_at')->take(5) as $payment)
                                    <div class="rounded-xl border border-border bg-card px-3 py-2.5 text-xs">
                                        <div class="flex items-center justify-between gap-3">
                                            <span class="font-bold text-foreground">${{ number_format($payment->amount, 2) }}</span>
                                            <span class="font-mono text-[10px] text-muted-foreground">{{ optional($payment->paid_at)->format('M j, Y') }}</span>
                                        </div>
                                        @if($payment->notes)
                                            <p class="mt-1 text-[11px] text-muted-foreground">{{ $payment->notes }}</p>
                                        @endif
                                        <p class="mt-1 text-[10px] text-muted-foreground">
                                            Recorded by {{ $payment->recordedBy->name ?? 'System' }}
                                        </p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </dl>
    </div>

    {{-- Borrow History --}}
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm md:col-span-2 transition duration-250 min-w-0">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-foreground dark:text-slate-200 tracking-tight">Borrow History</h2>
                <p class="mt-1 text-xs text-muted-foreground">Filter the same history by status without splitting the page.</p>
            </div>
            <div class="inline-flex rounded-xl border border-border bg-muted p-1 shadow-sm">
                @foreach($borrowStatuses as $key => $label)
                    <a href="{{ route('members.show', ['member' => $member, 'status' => $key]) }}"
                       class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $borrowStatus === $key ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-border bg-muted text-left text-[11px] font-bold uppercase tracking-[0.06em] text-muted-foreground">
                    <tr>
                        <th class="px-5 py-3.5">Book Details</th>
                        <th class="px-5 py-3.5">Borrowed</th>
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
                                    <div class="flex h-12 w-9 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-border bg-muted text-muted-foreground">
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
                                @php
                                    $cls = $b->status === 'returned' ? 'bg-muted text-muted-foreground'
                                        : ($b->status === 'overdue' ? 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400' : 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400');
                                @endphp
                                <span class="library-chip {{ $cls }}">{{ ucfirst($b->status) }}</span>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <span class="font-bold {{ $b->fine_amount > 0 ? 'text-foreground' : 'text-muted-foreground' }}">${{ number_format($b->fine_amount, 2) }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-6 text-center text-muted-foreground dark:text-muted-foreground">No borrow history found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
