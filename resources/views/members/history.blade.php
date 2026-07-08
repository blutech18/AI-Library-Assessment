@extends('layouts.app')
@section('title', 'Borrow History')

@section('content')
<div class="mb-4 flex items-center justify-between gap-3">
    <div>
        <a href="{{ route('books.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-muted-foreground hover:text-[#2f54eb] transition">
            &larr; Back to catalog
        </a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-foreground">Borrow History</h1>
        <p class="mt-1 text-sm text-muted-foreground">Review all of your active and returned borrows in one place.</p>
    </div>
    <a href="{{ route('member.dashboard') }}" class="rounded-xl border border-border bg-card px-4 py-2 text-xs font-bold text-foreground shadow-sm hover:bg-muted transition">
        Back to dashboard
    </a>
</div>

<div class="grid gap-3 sm:grid-cols-4 mb-6">
    <div class="rounded-2xl border border-border bg-card p-4 shadow-sm">
        <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Member Code</p>
        <p class="mt-2 text-lg font-bold text-foreground">{{ $member->member_code }}</p>
    </div>
    <div class="rounded-2xl border border-border bg-card p-4 shadow-sm">
        <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Active Borrows</p>
        <p class="mt-2 text-lg font-bold text-foreground">{{ $stats['active_borrows'] }}</p>
    </div>
    <div class="rounded-2xl border border-border bg-card p-4 shadow-sm">
        <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Returned</p>
        <p class="mt-2 text-lg font-bold text-foreground">{{ $stats['returned_borrows'] }}</p>
    </div>
    <div class="rounded-2xl border border-border bg-card p-4 shadow-sm">
        <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Outstanding Fine</p>
        <p class="mt-2 text-lg font-bold text-foreground">${{ number_format($stats['outstanding_fine'], 2) }}</p>
    </div>
</div>

<div class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-foreground tracking-tight">Borrow Records</h2>
            <p class="mt-1 text-xs text-muted-foreground">Filter the same borrow history by status.</p>
        </div>
        <div class="inline-flex rounded-xl border border-border bg-muted p-1 shadow-sm">
            @foreach($borrowStatuses as $key => $label)
                <a href="{{ route('member.history', ['status' => $key]) }}"
                   class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $borrowStatus === $key ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="library-data-table w-full text-sm">
            <thead class="bg-muted text-left text-xs font-bold uppercase tracking-wider text-muted-foreground border-b border-border">
                <tr>
                    <th class="px-4 py-3.5">Book</th>
                    <th class="px-4 py-3.5">Borrowed</th>
                    <th class="px-4 py-3.5">Due Date</th>
                    <th class="px-4 py-3.5">Status</th>
                    <th class="px-4 py-3.5">Fine</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse($memberBorrows as $b)
                    <tr class="hover:bg-muted/40 transition">
                        <td class="px-4 py-4 font-bold text-foreground max-w-[240px] truncate">{{ $b->book->title ?? 'Unknown' }}</td>
                        <td class="px-4 py-4 text-foreground/80 font-mono text-xs">{{ optional($b->borrowed_at)->format('M j, Y') }}</td>
                        <td class="px-4 py-4 text-foreground/80 font-mono text-xs">{{ optional($b->due_date)->format('M j, Y') }}</td>
                        <td class="px-4 py-4">
                            @php
                                $cls = $b->status === 'returned'
                                    ? 'bg-muted text-foreground/85 border border-border'
                                    : ($b->status === 'overdue'
                                        ? 'bg-destructive/10 text-destructive font-bold'
                                        : 'bg-primary/10 text-primary font-bold');
                            @endphp
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider {{ $cls }}">{{ $b->status }}</span>
                        </td>
                        <td class="px-4 py-4 {{ $b->fine_amount > 0 ? 'font-bold text-destructive' : 'text-muted-foreground' }}">${{ number_format($b->fine_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-muted-foreground">No borrow history found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
