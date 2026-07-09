@extends('layouts.app')
@section('title', 'Fine Ledger')

@section('content')
<div class="mb-4">
    <a href="{{ route('member.history') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-muted-foreground hover:text-[#2f54eb] transition">
        &larr; Borrow History
    </a>
</div>

<div class="mb-6 flex items-end justify-between gap-4">
    <div>
        <p class="text-[10px] font-bold uppercase tracking-[0.3em] text-muted-foreground">My Records</p>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-foreground">Fine Ledger</h1>
        <p class="mt-1 text-sm text-muted-foreground">Track payments, manual adjustments, and the balance that remains on the account.</p>
    </div>
    <div class="rounded-2xl border border-border bg-card px-4 py-3 text-right shadow-sm">
        <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Outstanding fine</p>
        <p class="mt-2 text-lg font-bold text-foreground">{{ library_money($stats['outstanding_fine']) }}</p>
    </div>
</div>

<div class="mb-6 grid gap-4 md:grid-cols-4">
    <div class="rounded-2xl border border-border bg-card p-5 shadow-sm">
        <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Payments recorded</p>
        <p class="mt-2 text-2xl font-bold text-foreground">{{ $stats['payment_count'] }}</p>
    </div>
    <div class="rounded-2xl border border-border bg-card p-5 shadow-sm">
        <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Total paid</p>
        <p class="mt-2 text-2xl font-bold text-foreground">{{ library_money($stats['total_paid']) }}</p>
    </div>
    <div class="rounded-2xl border border-border bg-card p-5 shadow-sm">
        <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Adjustments</p>
        <p class="mt-2 text-2xl font-bold text-foreground">{{ $stats['adjustment_count'] }}</p>
    </div>
    <div class="rounded-2xl border border-border bg-card p-5 shadow-sm">
        <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Last payment</p>
        <p class="mt-2 text-2xl font-bold text-foreground">
            {{ $stats['last_payment_at'] ? $stats['last_payment_at']->format('M j, Y') : 'None yet' }}
        </p>
    </div>
</div>

<div class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm">
    @if(!empty($canManage) && $canManage)
        <div class="mb-6 grid gap-4 lg:grid-cols-2">
            <div class="rounded-2xl border border-border bg-muted/20 p-4 shadow-sm">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold tracking-tight text-foreground">Record Payment Entry</h2>
                        <p class="mt-1 text-xs text-muted-foreground">Apply a payment against the member's current balance.</p>
                    </div>
                    <span class="rounded-full bg-primary/10 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-primary">Staff only</span>
                </div>

                @if($member->live_fine_total > 0)
                    <form method="POST" action="{{ route('members.payments.store', $member) }}" class="space-y-3">
                        @csrf
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Amount</label>
                                <input
                                    type="number"
                                    name="amount"
                                    min="0.01"
                                    max="{{ number_format($member->live_fine_total, 2, '.', '') }}"
                                    step="0.01"
                                    value="{{ old('amount', number_format($member->live_fine_total, 2, '.', '')) }}"
                                    class="w-full rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm font-semibold text-foreground shadow-sm focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring"
                                >
                            </div>
                            <div>
                                <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Notes</label>
                                <input
                                    type="text"
                                    name="notes"
                                    value="{{ old('notes') }}"
                                    placeholder="Optional note..."
                                    class="w-full rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm text-foreground shadow-sm focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring"
                                >
                            </div>
                        </div>
                        <button class="w-full rounded-xl bg-[#2f54eb] hover:bg-blue-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition active:scale-95">
                            Record Payment
                        </button>
                    </form>
                @else
                    <p class="text-sm text-muted-foreground">This account has no outstanding fine balance.</p>
                @endif
            </div>

            <div class="rounded-2xl border border-border bg-muted/20 p-4 shadow-sm">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold tracking-tight text-foreground">Record Fine Adjustment</h2>
                        <p class="mt-1 text-xs text-muted-foreground">Apply a charge or waiver with an audit trail.</p>
                    </div>
                    <span class="rounded-full bg-amber-500/10 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400">Staff only</span>
                </div>

                <form method="POST" action="{{ route('members.fine-adjustments.store', $member) }}" class="space-y-3">
                    @csrf
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Type</label>
                            <select name="type" class="w-full rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm font-semibold text-foreground shadow-sm focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring">
                                <option value="charge" {{ old('type') === 'waive' ? '' : 'selected' }}>Charge</option>
                                <option value="waive" {{ old('type') === 'waive' ? 'selected' : '' }}>Waive</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Amount</label>
                            <input
                                type="number"
                                name="amount"
                                min="0.01"
                                step="0.01"
                                value="{{ old('amount') }}"
                                class="w-full rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm font-semibold text-foreground shadow-sm focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring"
                            >
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Reason</label>
                        <input
                            type="text"
                            name="reason"
                            value="{{ old('reason') }}"
                            placeholder="Lost item fee, manual waiver, etc."
                            class="w-full rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm text-foreground shadow-sm focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring"
                        >
                    </div>
                    <div>
                        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Notes</label>
                        <textarea
                            name="notes"
                            rows="2"
                            placeholder="Optional note..."
                            class="w-full rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm text-foreground shadow-sm focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring"
                        >{{ old('notes') }}</textarea>
                    </div>
                    <button class="w-full rounded-xl bg-amber-600 hover:bg-amber-500 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition active:scale-95">
                        Record Adjustment
                    </button>
                </form>
            </div>
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-2">
        <div class="rounded-2xl border border-border bg-muted/15 p-4 shadow-sm">
            <div class="mb-4 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold tracking-tight text-foreground">Payment Entries</h2>
                    <p class="mt-1 text-xs text-muted-foreground">These entries were captured by staff when part of the balance was settled.</p>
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
                        <td class="px-4 py-4 font-bold text-foreground">{{ library_money($payment->amount) }}</td>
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

        <div class="rounded-2xl border border-border bg-muted/15 p-4 shadow-sm">
            <div class="mb-4 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold tracking-tight text-foreground">Fine Adjustments</h2>
                    <p class="mt-1 text-xs text-muted-foreground">Manual charges and waivers that change the remaining balance.</p>
                </div>
                <span class="rounded-full bg-amber-500/10 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400">
                    Ledger view
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="library-data-table w-full text-sm">
                    <thead class="border-b border-border bg-muted text-left text-xs font-bold uppercase tracking-wider text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3.5">Adjusted At</th>
                            <th class="px-4 py-3.5">Type</th>
                            <th class="px-4 py-3.5">Amount</th>
                            <th class="px-4 py-3.5">Reason</th>
                            <th class="px-4 py-3.5">Recorded By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse($adjustments as $adjustment)
                            <tr class="hover:bg-slate-55 transition">
                                <td class="px-4 py-4 font-mono text-xs text-foreground/80">{{ optional($adjustment->adjusted_at)->format('M j, Y g:i A') }}</td>
                                <td class="px-4 py-4">
                                    <span class="rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider {{ $adjustment->type === 'waive' ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'bg-amber-500/10 text-amber-600 dark:text-amber-400' }}">
                                        {{ $adjustment->type }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 font-bold {{ $adjustment->type === 'waive' ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                    {{ $adjustment->type === 'waive' ? '-' : '+' }}{{ library_money($adjustment->amount) }}
                                </td>
                                <td class="px-4 py-4 text-foreground/80">{{ $adjustment->reason }}</td>
                                <td class="px-4 py-4 text-foreground/80">{{ $adjustment->recordedBy->name ?? 'System' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-muted-foreground">
                                    No fine adjustments have been recorded yet.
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
