@extends('layouts.app')
@section('title', 'Transaction History')

@section('content')
@php
    $historyCards = [
        [
            'label' => 'Member Code',
            'value' => $member->member_code,
            'hint' => 'Library account',
            'icon' => 'credit-card',
            'gradient' => 'background: linear-gradient(135deg, #3b82f6 0%, #4f46e5 100%);',
            'surface' => 'bg-blue-50/80 dark:bg-blue-950/20 border-blue-200/70 dark:border-blue-900/40',
            'chip' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300',
            'shadow' => 'hover:shadow-blue-500/10',
        ],
        [
            'label' => 'Active Borrows',
            'value' => number_format($stats['active_borrows']),
            'hint' => 'Currently checked out',
            'icon' => 'borrows',
            'gradient' => 'background: linear-gradient(135deg, #8b5cf6 0%, #d946ef 100%);',
            'surface' => 'bg-violet-50/80 dark:bg-violet-950/20 border-violet-200/70 dark:border-violet-900/40',
            'chip' => 'bg-violet-100 text-violet-700 dark:bg-violet-900/40 dark:text-violet-300',
            'shadow' => 'hover:shadow-violet-500/10',
        ],
        [
            'label' => 'Returned',
            'value' => number_format($stats['returned_borrows']),
            'hint' => number_format($stats['total_borrows']) . ' total requests',
            'icon' => 'book',
            'gradient' => 'background: linear-gradient(135deg, #10b981 0%, #0d9488 100%);',
            'surface' => 'bg-emerald-50/80 dark:bg-emerald-950/20 border-emerald-200/70 dark:border-emerald-900/40',
            'chip' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
            'shadow' => 'hover:shadow-emerald-500/10',
        ],
        [
            'label' => 'Outstanding Fine',
            'value' => '$' . number_format($stats['outstanding_fine'], 2),
            'hint' => $stats['outstanding_fine'] > 0 ? 'Payment needed' : 'Clear balance',
            'icon' => 'credit-card',
            'gradient' => 'background: linear-gradient(135deg, #f97316 0%, #f43f5e 100%);',
            'surface' => 'bg-rose-50/80 dark:bg-rose-950/20 border-rose-200/70 dark:border-rose-900/40',
            'chip' => 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300',
            'shadow' => 'hover:shadow-rose-500/10',
        ],
    ];
@endphp

<div class="mb-4">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-foreground">Transaction History</h1>
        <p class="mt-1 text-sm text-muted-foreground">Review your borrow requests, returns, due dates, and fines in one place.</p>
    </div>
</div>

<div class="mb-6 grid gap-4 grid-cols-1 sm:grid-cols-2 lg:grid-cols-4">
    @foreach($historyCards as $card)
        <div class="rounded-xl border p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-lg {{ $card['surface'] }} {{ $card['shadow'] }}">
            <div class="flex items-start justify-between gap-3">
                <span class="flex h-[42px] w-[42px] shrink-0 items-center justify-center rounded-[14px] text-white" style="{{ $card['gradient'] }} box-shadow: 0 10px 20px rgba(15, 23, 42, 0.12);">
                    <x-icon :name="$card['icon']" class="h-5 w-5" />
                </span>
                <span class="library-chip {{ $card['chip'] }}">{{ $card['hint'] }}</span>
            </div>
            <p class="mt-4 text-[10px] font-bold uppercase tracking-wider text-muted-foreground">{{ $card['label'] }}</p>
            <p class="mt-1 break-words text-3xl font-extrabold text-foreground">{{ $card['value'] }}</p>
        </div>
    @endforeach
</div>

<div class="rounded-xl border border-border bg-card p-4 text-card-foreground shadow-sm">
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-muted-foreground">Filter requests</p>
            <h2 class="mt-1 text-base font-extrabold text-foreground">Borrow Requests</h2>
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
</div>

<div class="mt-5 overflow-hidden rounded-xl border border-border bg-card text-card-foreground shadow-sm">
    <div class="overflow-x-auto">
        <table class="library-data-table w-full min-w-[980px] text-sm">
            <thead class="border-b border-border bg-muted text-left text-[11px] font-bold uppercase tracking-[0.06em] text-muted-foreground">
                <tr>
                    <th class="px-5 py-3.5">Book</th>
                    <th class="px-5 py-3.5">Borrowed</th>
                    <th class="px-5 py-3.5">Due Date</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5">Appeal</th>
                    <th class="px-5 py-3.5">Report</th>
                    <th class="px-5 py-3.5 text-right">Fine</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse($memberBorrows as $b)
                    <tr class="transition hover:bg-muted/45">
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-3">
                                <div class="flex h-12 w-9 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-border bg-muted text-muted-foreground">
                                    @if($b->book)
                                        @include('partials.book-cover', [
                                            'cover_image' => $b->book->cover_image,
                                            'title' => $b->book->title,
                                            'genre' => $b->book->genre,
                                            'imgClass' => 'h-12 w-full object-cover'
                                        ])
                                    @else
                                        <x-icon name="book" class="h-5 w-5 opacity-60" />
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    @if($b->book)
                                        <a href="{{ route('books.show', $b->book) }}" class="block max-w-[260px] truncate font-bold text-foreground transition hover:text-primary hover:underline">{{ $b->book->title }}</a>
                                        <div class="mt-0.5 text-xs font-medium text-muted-foreground">{{ $b->book->author }}</div>
                                    @else
                                        <span class="block max-w-[260px] truncate font-bold text-foreground">Unknown</span>
                                        <div class="mt-0.5 text-xs font-medium text-muted-foreground">Book record unavailable</div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-4 font-mono text-xs text-foreground/80">{{ optional($b->borrowed_at)->format('M j, Y') }}</td>
                        <td class="px-5 py-4 font-mono text-xs text-foreground/80">{{ optional($b->due_date)->format('M j, Y') }}</td>
                        <td class="px-5 py-4">
                            @php
                            @endphp
                            <span class="library-chip {{ $b->display_status_badge_class }}">{{ $b->display_status_label }}</span>
                            <div class="mt-1 text-[11px] font-medium text-muted-foreground">
                                @if($b->display_status === 'late_return')
                                    Late returned book.
                                @elseif($b->status === 'returned')
                                    Completed transaction.
                                @elseif($b->status === 'lost')
                                    Staff marked this item as lost.
                                @elseif($b->status === 'unreturned')
                                    Still unreturned after the 15-day warning.
                                @elseif($b->status === 'overdue')
                                    Return is past due.
                                @else
                                    Currently checked out.
                                @endif
                                </div>
                            </td>
                        <td class="px-5 py-4">
                            @php $issueReport = $b->issueReport; @endphp
                            @php $appeal = $b->appeal; @endphp
                            @if($appeal)
                                <div class="space-y-1">
                                    <span class="library-chip {{ $appeal->status === 'approved' ? 'bg-emerald-100 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-400' : ($appeal->status === 'rejected' ? 'bg-rose-100 dark:bg-rose-950/30 text-rose-700 dark:text-rose-400' : 'bg-amber-100 dark:bg-amber-950/30 text-amber-700 dark:text-amber-400') }}">
                                        {{ ucfirst($appeal->status) }}
                                    </span>
                                    <div class="text-[11px] text-muted-foreground leading-relaxed">
                                        @if(in_array($appeal->status, ['approved', 'rejected'], true))
                                            Already appealed.
                                        @else
                                            Waiting for staff review.
                                        @endif
                                    </div>
                                </div>
                            @elseif(! $issueReport && ($b->wasReturnedLate() || in_array($b->status, [\App\Models\Borrow::STATUS_OVERDUE, \App\Models\Borrow::STATUS_UNRETURNED, \App\Models\Borrow::STATUS_LOST], true)))
                                <a href="{{ route('member.appeals.create', $b) }}" class="inline-flex items-center rounded-xl bg-foreground px-3 py-2 text-xs font-bold text-background transition hover:opacity-90 active:scale-95">
                                    Submit Appeal
                                </a>
                                <p class="mt-1 text-[10px] text-muted-foreground leading-relaxed">Explain the valid cause for the late return.</p>
                            @else
                                <span class="text-[11px] text-muted-foreground">Not needed</span>
                            @endif
                        </td>
                        <td class="px-5 py-4">
                            @if($issueReport)
                                <div class="space-y-1">
                                    <span class="library-chip {{ $issueReport->status === 'approved' ? 'bg-emerald-100 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-400' : ($issueReport->status === 'rejected' ? 'bg-rose-100 dark:bg-rose-950/30 text-rose-700 dark:text-rose-400' : 'bg-amber-100 dark:bg-amber-950/30 text-amber-700 dark:text-amber-400') }}">
                                        {{ ucfirst($issueReport->status) }}
                                    </span>
                                    <div class="text-[11px] text-muted-foreground leading-relaxed">
                                        {{ ucfirst($issueReport->issue_type) }} report submitted.
                                    </div>
                                </div>
                            @elseif(in_array($b->status, [\App\Models\Borrow::STATUS_ACTIVE, \App\Models\Borrow::STATUS_OVERDUE, \App\Models\Borrow::STATUS_UNRETURNED, \App\Models\Borrow::STATUS_LOST], true))
                                <a href="{{ route('member.issue-reports.create', $b) }}" class="inline-flex items-center rounded-xl bg-foreground px-3 py-2 text-xs font-bold text-background transition hover:opacity-90 active:scale-95">
                                    Report Issue
                                </a>
                                <p class="mt-1 text-[10px] text-muted-foreground leading-relaxed">Use this if the borrowed item is lost or damaged.</p>
                            @else
                                <span class="text-[11px] text-muted-foreground">Not needed</span>
                            @endif
                        </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap {{ $b->display_fine_amount > 0 ? 'font-bold text-destructive' : 'font-mono text-xs text-muted-foreground' }}">
                            {{ library_money($b->display_fine_amount) }}
                            </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-16 text-center">
                            <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-slate-100 text-slate-500 shadow-sm dark:bg-slate-800/80 dark:text-slate-400">
                                <x-icon name="borrows" class="h-8 w-8 opacity-75" />
                            </div>
                            <h3 class="text-base font-extrabold text-foreground">No borrow requests found</h3>
                            <p class="mx-auto mt-1 max-w-sm text-xs leading-relaxed text-muted-foreground">Try a different status filter, or check back after a book has been borrowed.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
