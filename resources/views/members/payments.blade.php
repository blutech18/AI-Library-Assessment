@extends('layouts.app')
@section('title', 'Payment History')

@section('content')
<div class="mb-4">
    <a href="{{ route('member.history') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-muted-foreground hover:text-[#2f54eb] transition">
        &larr; Borrow History
    </a>
</div>

<div class="mb-6 flex items-end justify-between gap-4">
    <div>
        <p class="text-[10px] font-bold uppercase tracking-[0.3em] text-muted-foreground">My Records</p>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-foreground">Payment History</h1>
        <p class="mt-1 text-sm text-muted-foreground">Track how much has been paid toward overdue fines and when each payment was recorded.</p>
    </div>
    <div class="rounded-2xl border border-border bg-card px-4 py-3 text-right shadow-sm">
        <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Outstanding fine</p>
        <p class="mt-2 text-lg font-bold text-foreground">${{ number_format($stats['outstanding_fine'], 2) }}</p>
    </div>
</div>

<div class="mb-6 grid gap-4 md:grid-cols-3">
    <div class="rounded-2xl border border-border bg-card p-5 shadow-sm">
        <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Payments recorded</p>
        <p class="mt-2 text-2xl font-bold text-foreground">{{ $stats['payment_count'] }}</p>
    </div>
    <div class="rounded-2xl border border-border bg-card p-5 shadow-sm">
        <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Total paid</p>
        <p class="mt-2 text-2xl font-bold text-foreground">${{ number_format($stats['total_paid'], 2) }}</p>
    </div>
    <div class="rounded-2xl border border-border bg-card p-5 shadow-sm">
        <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Last payment</p>
        <p class="mt-2 text-2xl font-bold text-foreground">
            {{ $stats['last_payment_at'] ? $stats['last_payment_at']->format('M j, Y') : 'None yet' }}
        </p>
    </div>
</div>

<div class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm">
    <div class="mb-4 flex items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-bold tracking-tight text-foreground">Recorded Payments</h2>
            <p class="mt-1 text-xs text-muted-foreground">These entries were captured by staff when your balance was settled.</p>
        </div>
        <span class="rounded-full bg-primary/10 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-primary">
            Member view
        </span>
    </div>

    <div class="overflow-x-auto">
        <table class="library-data-table w-full text-sm">
            <thead class="border-b border-border bg-muted text-left text-xs font-bold uppercase tracking-wider text-muted-foreground">
                <tr>
                    <th class="px-4 py-3.5">Paid At</th>
                    <th class="px-4 py-3.5">Amount</th>
                    <th class="px-4 py-3.5">Recorded By</th>
                    <th class="px-4 py-3.5">Notes</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse($payments as $payment)
                    <tr class="hover:bg-slate-55 transition">
                        <td class="px-4 py-4 font-mono text-xs text-foreground/80">{{ optional($payment->paid_at)->format('M j, Y g:i A') }}</td>
                        <td class="px-4 py-4 font-bold text-foreground">${{ number_format($payment->amount, 2) }}</td>
                        <td class="px-4 py-4 text-foreground/80">{{ $payment->recordedBy->name ?? 'System' }}</td>
                        <td class="px-4 py-4 text-foreground/80">{{ $payment->notes ?: 'No note provided' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-sm text-muted-foreground">
                            No payments have been recorded yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
