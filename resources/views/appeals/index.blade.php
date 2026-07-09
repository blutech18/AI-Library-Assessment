@extends('layouts.app')
@section('title', 'Overdue Appeals')

@section('content')
@php
    $filters = [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'all' => 'All',
    ];
@endphp

<div class="space-y-6">
    <div class="rounded-3xl border border-border bg-card p-6 shadow-sm flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <p class="text-[10px] font-extrabold uppercase tracking-widest text-muted-foreground">Risk review</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-foreground">Overdue Appeals</h1>
            <p class="mt-1 text-sm text-muted-foreground">Review member explanations and decide whether an overdue should be ignored for risk scoring.</p>
        </div>
        <a href="{{ route('borrows.setup') }}" class="inline-flex items-center justify-center rounded-xl border border-border bg-background px-4 py-2.5 text-sm font-bold text-foreground transition hover:bg-muted">
            Back to Risk Policy
        </a>
    </div>

    <div class="grid gap-4 md:grid-cols-4">
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm dark:border-amber-900/30 dark:bg-amber-950/20">
            <p class="text-[10px] font-extrabold uppercase tracking-widest text-amber-700 dark:text-amber-400">Pending</p>
            <p class="mt-2 text-3xl font-black text-foreground">{{ $stats['pending'] }}</p>
        </div>
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm dark:border-emerald-900/30 dark:bg-emerald-950/20">
            <p class="text-[10px] font-extrabold uppercase tracking-widest text-emerald-700 dark:text-emerald-400">Approved</p>
            <p class="mt-2 text-3xl font-black text-foreground">{{ $stats['approved'] }}</p>
        </div>
        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-5 shadow-sm dark:border-rose-900/30 dark:bg-rose-950/20">
            <p class="text-[10px] font-extrabold uppercase tracking-widest text-rose-700 dark:text-rose-400">Rejected</p>
            <p class="mt-2 text-3xl font-black text-foreground">{{ $stats['rejected'] }}</p>
        </div>
        <div class="rounded-2xl border border-border bg-card p-5 shadow-sm">
            <p class="text-[10px] font-extrabold uppercase tracking-widest text-muted-foreground">Total appeals</p>
            <p class="mt-2 text-3xl font-black text-foreground">{{ $stats['total'] }}</p>
        </div>
    </div>

    <div class="rounded-3xl border border-border bg-card p-6 shadow-sm">
        <div class="mb-4 flex flex-wrap gap-2">
            @foreach($filters as $value => $label)
                <a href="{{ route('appeals.index', ['status' => $value]) }}"
                   class="inline-flex items-center rounded-xl border px-4 py-2 text-xs font-bold transition {{ $status === $value ? 'border-primary bg-primary/5 text-primary' : 'border-border bg-background text-foreground hover:bg-muted' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div class="overflow-x-auto">
            <table class="library-data-table w-full min-w-[980px] text-sm">
                <thead class="border-b border-border bg-muted/20 text-left text-[10px] font-extrabold uppercase tracking-wider text-muted-foreground">
                    <tr>
                        <th class="px-5 py-3.5">Member</th>
                        <th class="px-5 py-3.5">Borrow</th>
                        <th class="px-5 py-3.5">Appeal</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">Reviewed By</th>
                        <th class="px-5 py-3.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/60">
                    @forelse($appeals as $appeal)
                        <tr class="align-top hover:bg-muted/30 transition">
                            <td class="px-5 py-4">
                                <div class="font-bold text-foreground">{{ $appeal->member->user->name ?? 'Unknown member' }}</div>
                                <div class="mt-0.5 text-xs text-muted-foreground">{{ $appeal->member->user->email ?? '' }}</div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-bold text-foreground">{{ $appeal->borrow->book->title ?? 'Unknown book' }}</div>
                                <div class="mt-0.5 text-xs text-muted-foreground">
                                    Due {{ optional($appeal->borrow->due_date)->format('M j, Y') }}
                                    @if($appeal->borrow->returned_at)
                                        , returned {{ optional($appeal->borrow->returned_at)->format('M j, Y') }}
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <p class="max-w-[320px] text-sm leading-relaxed text-foreground">{{ $appeal->reason }}</p>
                                @if($appeal->reviewed_notes)
                                    <p class="mt-2 max-w-[320px] text-[11px] leading-relaxed text-muted-foreground">
                                        Staff note: {{ $appeal->reviewed_notes }}
                                    </p>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <span class="library-chip {{ $appeal->status === 'approved' ? 'bg-emerald-100 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-400' : ($appeal->status === 'rejected' ? 'bg-rose-100 dark:bg-rose-950/30 text-rose-700 dark:text-rose-400' : 'bg-amber-100 dark:bg-amber-950/30 text-amber-700 dark:text-amber-400') }}">
                                    {{ ucfirst($appeal->status) }}
                                </span>
                                <div class="mt-1 text-[11px] text-muted-foreground">
                                    Submitted {{ optional($appeal->created_at)->diffForHumans() }}
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                @if($appeal->reviewedBy)
                                    <div class="font-bold text-foreground">{{ $appeal->reviewedBy->name }}</div>
                                    <div class="mt-0.5 text-xs text-muted-foreground">{{ optional($appeal->reviewed_at)->format('M j, Y g:i A') }}</div>
                                @else
                                    <span class="text-xs text-muted-foreground">Not reviewed yet</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right">
                                @if($appeal->status === 'pending')
                                    <div class="inline-flex flex-col gap-2">
                                        <form method="POST" action="{{ route('appeals.review', $appeal) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="approved">
                                            <input type="hidden" name="reviewed_notes" value="">
                                            <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-emerald-700">
                                                Approve
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('appeals.review', $appeal) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="rejected">
                                            <input type="hidden" name="reviewed_notes" value="">
                                            <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-border bg-background px-4 py-2 text-xs font-bold text-foreground transition hover:bg-muted">
                                                Reject
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-xs font-semibold text-muted-foreground">Reviewed</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-16 text-center">
                                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-slate-100 text-slate-500 shadow-sm dark:bg-slate-800/80 dark:text-slate-400">
                                    <x-icon name="document" class="h-8 w-8 opacity-75" />
                                </div>
                                <h3 class="text-base font-extrabold text-foreground">No appeals found</h3>
                                <p class="mx-auto mt-1 max-w-sm text-xs leading-relaxed text-muted-foreground">When members submit late-return appeals, they will appear here for review.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-5">
            {{ $appeals->links() }}
        </div>
    </div>
</div>
@endsection
