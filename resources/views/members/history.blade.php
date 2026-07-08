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
        <table class="library-data-table w-full min-w-[820px] text-sm">
            <thead class="border-b border-border bg-muted text-left text-[11px] font-bold uppercase tracking-[0.06em] text-muted-foreground">
                <tr>
                    <th class="px-5 py-3.5">Book</th>
                    <th class="px-5 py-3.5">Borrowed</th>
                    <th class="px-5 py-3.5">Due Date</th>
                    <th class="px-5 py-3.5">Status</th>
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
                                $cls = $b->status === 'returned'
                                    ? 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300'
                                    : ($b->status === 'overdue'
                                        ? 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400'
                                        : 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400');
                            @endphp
                            <span class="library-chip {{ $cls }}">{{ ucfirst($b->status) }}</span>
                            <div class="mt-1 text-[11px] font-medium text-muted-foreground">
                                @if($b->status === 'returned')
                                    Completed transaction.
                                @elseif($b->status === 'overdue')
                                    Return is past due.
                                @else
                                    Currently checked out.
                                @endif
                            </div>
                        </td>
                        <td class="px-5 py-4 text-right whitespace-nowrap {{ $b->fine_amount > 0 ? 'font-bold text-destructive' : 'font-mono text-xs text-muted-foreground' }}">
                            ${{ number_format($b->fine_amount, 2) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-16 text-center">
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
