@extends('layouts.app')
@section('title', 'Calendar')

@section('content')
@php
    $typeStyles = [
        'due' => 'border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-500/20 dark:bg-blue-500/15 dark:text-blue-200',
        'overdue' => 'border-red-200 bg-red-50 text-red-700 dark:border-red-500/25 dark:bg-red-500/15 dark:text-red-200',
        'returned' => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/15 dark:text-emerald-200',
        'reservation_pending' => 'border-indigo-200 bg-indigo-50 text-indigo-700 dark:border-indigo-500/20 dark:bg-indigo-500/15 dark:text-indigo-200',
        'reservation_borrowed' => 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-500/20 dark:bg-sky-500/15 dark:text-sky-200',
        'reservation_cancelled' => 'border-slate-200 bg-slate-50 text-slate-600 dark:border-white/10 dark:bg-white/10 dark:text-slate-200',
        'stock_expected' => 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-500/20 dark:bg-amber-500/15 dark:text-amber-200',
        'stock_received' => 'border-teal-200 bg-teal-50 text-teal-700 dark:border-teal-500/20 dark:bg-teal-500/15 dark:text-teal-200',
        'review' => 'border-fuchsia-200 bg-fuchsia-50 text-fuchsia-700 dark:border-fuchsia-500/20 dark:bg-fuchsia-500/15 dark:text-fuchsia-200',
    ];
    $typeDots = [
        'due' => 'bg-blue-500',
        'overdue' => 'bg-red-500',
        'returned' => 'bg-emerald-500',
        'reservation_pending' => 'bg-indigo-500',
        'reservation_borrowed' => 'bg-sky-500',
        'reservation_cancelled' => 'bg-slate-400',
        'stock_expected' => 'bg-amber-500',
        'stock_received' => 'bg-teal-500',
        'review' => 'bg-fuchsia-500',
    ];
    $arrow = '<span class="text-muted-foreground/50 mx-0.5">→</span>';
    $typeStatusHtml = [
        'due' => '<span class="text-blue-600 dark:text-blue-400">Borrowed</span>',
        'overdue' => '<span class="text-blue-600 dark:text-blue-400">Borrowed</span>' . $arrow . '<span class="text-red-600 dark:text-red-400">Overdue</span>',
        'returned' => '<span class="text-blue-600 dark:text-blue-400">Borrowed</span>' . $arrow . '<span class="text-emerald-600 dark:text-emerald-400">Returned</span>',
        'reservation_pending' => '<span class="text-indigo-600 dark:text-indigo-400">Pending</span>',
        'reservation_borrowed' => '<span class="text-indigo-600 dark:text-indigo-400">Pending</span>' . $arrow . '<span class="text-sky-600 dark:text-sky-400">Borrowed</span>',
        'reservation_cancelled' => '<span class="text-indigo-600 dark:text-indigo-400">Pending</span>' . $arrow . '<span class="text-slate-500 dark:text-slate-400">Cancelled</span>',
        'stock_expected' => '<span class="text-amber-600 dark:text-amber-400">On order</span>',
        'stock_received' => '<span class="text-amber-600 dark:text-amber-400">Expected</span>' . $arrow . '<span class="text-teal-600 dark:text-teal-400">Received</span>',
        'review' => '<span class="text-fuchsia-600 dark:text-fuchsia-400">Reviewed</span>',
    ];
    $roleSubtitle = $isStaff
        ? 'Track due returns, reservation queues, reviews, and inventory movement across the library.'
        : 'Track your due dates, reservation status, returns, and reading activity in one place.';
@endphp

<script>
function calendarFormatStatus(type) {
    const parts = {
        due: [{ text: 'Borrowed', cls: 'text-blue-600 dark:text-blue-400' }],
        overdue: [{ text: 'Borrowed', cls: 'text-blue-600 dark:text-blue-400' }, { text: 'Overdue', cls: 'text-red-600 dark:text-red-400' }],
        returned: [{ text: 'Borrowed', cls: 'text-blue-600 dark:text-blue-400' }, { text: 'Returned', cls: 'text-emerald-600 dark:text-emerald-400' }],
        reservation_pending: [{ text: 'Pending', cls: 'text-indigo-600 dark:text-indigo-400' }],
        reservation_borrowed: [{ text: 'Pending', cls: 'text-indigo-600 dark:text-indigo-400' }, { text: 'Borrowed', cls: 'text-sky-600 dark:text-sky-400' }],
        reservation_cancelled: [{ text: 'Pending', cls: 'text-indigo-600 dark:text-indigo-400' }, { text: 'Cancelled', cls: 'text-slate-500 dark:text-slate-400' }],
        stock_expected: [{ text: 'On order', cls: 'text-amber-600 dark:text-amber-400' }],
        stock_received: [{ text: 'Expected', cls: 'text-amber-600 dark:text-amber-400' }, { text: 'Received', cls: 'text-teal-600 dark:text-teal-400' }],
        review: [{ text: 'Reviewed', cls: 'text-fuchsia-600 dark:text-fuchsia-400' }],
    };
    const p = parts[type] || [];
    return p.map((part, i) => (i ? '<span class="text-muted-foreground/50 mx-0.5">\u2192</span>' : '') + '<span class="' + part.cls + '">' + part.text + '</span>').join('');
}
</script>
<div class="space-y-5" x-data="{ modalOpen: false, modalTitle: '', modalEvents: [], isFullscreen: false, formatStatus: (type) => calendarFormatStatus(type), openModal(title, events) { this.modalTitle = title; this.modalEvents = events; this.modalOpen = true }, toggleFullscreen() { if (!document.fullscreenElement) { document.documentElement.requestFullscreen().then(() => this.isFullscreen = true).catch(() => {}) } else { document.exitFullscreen().then(() => this.isFullscreen = false).catch(() => {}) } } }" @open-day-modal.window="openModal($event.detail.title, $event.detail.events)" @fullscreenchange.window="isFullscreen = !!document.fullscreenElement">
    <div class="overflow-hidden rounded-2xl border border-border bg-card text-card-foreground shadow-sm">
        <div class="relative overflow-hidden border-b border-border bg-gradient-to-br from-blue-50 via-white to-indigo-50 px-5 py-5 text-foreground dark:border-white/10 dark:from-slate-950 dark:via-slate-900 dark:to-[#10205C]">
            <div class="absolute inset-y-0 right-0 w-1/3 bg-primary/10 blur-3xl dark:bg-blue-400/10"></div>
            <div class="relative flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-start gap-3">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-primary text-primary-foreground shadow-sm ring-1 ring-primary/15 dark:bg-blue-500 dark:ring-white/10">
                        <x-icon name="calendar" class="h-6 w-6" />
                    </span>
                    <div>
                        <p class="text-[11px] font-extrabold uppercase tracking-[0.14em] text-primary dark:text-blue-200">{{ $isStaff ? 'Library operations' : 'My library' }}</p>
                        <h1 class="mt-1 text-2xl font-extrabold tracking-tight">Calendar</h1>
                        <p class="mt-1 max-w-2xl text-sm font-medium text-muted-foreground dark:text-slate-300">{{ $roleSubtitle }}</p>
                    </div>
                </div>

                <div class="flex flex-col gap-3 sm:items-end">
                    <div class="flex items-center gap-2">
                        <a href="{{ route('calendar.index', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}"
                           class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-border bg-white text-foreground shadow-sm transition hover:bg-muted dark:border-white/10 dark:bg-white/10 dark:text-white dark:hover:bg-white/15" aria-label="Previous month">
                            <span class="text-xl leading-none">&lt;</span>
                        </a>
                        <a href="{{ route('calendar.index') }}"
                           class="inline-flex min-h-11 items-center justify-center rounded-xl bg-primary px-4 text-sm font-extrabold text-primary-foreground shadow-sm transition hover:bg-primary/90 dark:bg-blue-500 dark:text-white dark:hover:bg-blue-400">
                            Today
                        </a>
                         <a href="{{ route('calendar.index', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}"
                            class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-border bg-white text-foreground shadow-sm transition hover:bg-muted dark:border-white/10 dark:bg-white/10 dark:text-white dark:hover:bg-white/15" aria-label="Next month">
                            <span class="text-xl leading-none">&gt;</span>
                        </a>
                        <button type="button" x-on:click="toggleFullscreen()"
                                class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-border bg-white text-foreground shadow-sm transition hover:bg-muted dark:border-white/10 dark:bg-white/10 dark:text-white dark:hover:bg-white/15"
                                :title="isFullscreen ? 'Exit full screen' : 'Full screen'">
                            <span x-show="!isFullscreen" class="text-lg leading-none">⛶</span>
                            <span x-show="isFullscreen" class="text-lg leading-none">✕</span>
                        </button>
                    </div>

                    <div class="grid w-full gap-2 sm:w-auto sm:grid-cols-2">
                        <form method="GET" action="{{ route('calendar.index') }}">
                            <label class="block">
                                <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-[0.12em] text-muted-foreground dark:text-slate-300">Month</span>
                                <input type="month"
                                       name="month"
                                       value="{{ $month->format('Y-m') }}"
                                       onchange="this.form.submit()"
                                       class="min-h-11 w-full rounded-xl border border-border bg-white px-3 text-sm font-bold text-foreground shadow-sm outline-none transition [color-scheme:light] focus:border-primary focus:ring-2 focus:ring-primary/15 dark:border-white/10 dark:bg-slate-950/70 dark:text-white dark:[color-scheme:dark] dark:focus:border-blue-400 dark:focus:ring-blue-400/20">
                            </label>
                        </form>
                        <form method="GET" action="{{ route('calendar.index') }}">
                            <label class="block">
                                <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-[0.12em] text-muted-foreground dark:text-slate-300">Jump to date</span>
                                <input type="date"
                                       name="date"
                                       value="{{ $selectedDate ? $selectedDate->format('Y-m-d') : '' }}"
                                       onchange="this.form.submit()"
                                       class="min-h-11 w-full rounded-xl border border-border bg-white px-3 text-sm font-bold text-foreground shadow-sm outline-none transition [color-scheme:light] focus:border-primary focus:ring-2 focus:ring-primary/15 dark:border-white/10 dark:bg-slate-950/70 dark:text-white dark:[color-scheme:dark] dark:focus:border-blue-400 dark:focus:ring-blue-400/20">
                            </label>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-border bg-background p-4">
                <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-muted-foreground">This view</p>
                <p class="mt-2 text-2xl font-extrabold text-foreground">{{ number_format($summary['total']) }}</p>
                <p class="text-xs font-medium text-muted-foreground">tracked items</p>
            </div>
            <div class="rounded-xl border border-border bg-background p-4">
                <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-muted-foreground">Due attention</p>
                <p class="mt-2 text-2xl font-extrabold text-red-600 dark:text-red-300">{{ number_format($summary['urgent']) }}</p>
                <p class="text-xs font-medium text-muted-foreground">due or overdue</p>
            </div>
            <div class="rounded-xl border border-border bg-background p-4">
                <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-muted-foreground">Reservations</p>
                <p class="mt-2 text-2xl font-extrabold text-indigo-600 dark:text-indigo-300">{{ number_format($summary['holds']) }}</p>
                <p class="text-xs font-medium text-muted-foreground">hold updates</p>
            </div>
            <div class="rounded-xl border border-border bg-background p-4">
                <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-muted-foreground">{{ $isStaff ? 'Inventory' : 'Activity' }}</p>
                <p class="mt-2 text-2xl font-extrabold text-amber-600 dark:text-amber-300">{{ number_format($isStaff ? $summary['stock'] : $events->where('type', 'review')->count()) }}</p>
                <p class="text-xs font-medium text-muted-foreground">{{ $isStaff ? 'stock movements' : 'reviews posted' }}</p>
            </div>
        </div>
    </div>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_360px]">
        <section class="rounded-2xl border border-border bg-card text-card-foreground shadow-sm">
            <div class="flex flex-col gap-3 border-b border-border px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-extrabold text-foreground">{{ $month->format('F Y') }}</h2>
                    <p class="text-xs font-medium text-muted-foreground">Click any item to open its source page.</p>
                </div>
                <div class="flex flex-wrap gap-2 text-[11px] font-bold text-muted-foreground">
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-red-500"></span>Overdue</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-blue-500"></span>Due</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-indigo-500"></span>Holds</span>
                    @if($isStaff)
                        <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-amber-500"></span>Stock</span>
                    @endif
                </div>
            </div>

            <div class="hidden sm:grid grid-cols-7 overflow-hidden rounded-t-2xl border-b border-border bg-muted/70 text-center text-[11px] font-extrabold uppercase tracking-[0.08em] text-muted-foreground">
                @foreach(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday)
                    <div class="px-2 py-3">{{ $weekday }}</div>
                @endforeach
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-7">
                @foreach($calendarDays as $day)
                    @php
                        $column = $loop->index % 7;
                        $row = intdiv($loop->index, 7);
                        $horizontalPopoverClass = match (true) {
                            $column <= 1 => 'sm:left-2 sm:right-auto',
                            $column >= 5 => 'sm:right-2 sm:left-auto',
                            default => 'sm:left-1/2 sm:right-auto sm:-translate-x-1/2',
                        };
                        $verticalPopoverClass = $row >= 4 ? 'bottom-10' : 'top-10';
                    @endphp
                    <div class="group/day relative min-w-0 min-h-[150px] border-b border-border p-2 hover:z-40 focus-within:z-40 sm:border-r {{ $day['inMonth'] ? 'bg-card' : 'bg-muted/30 text-muted-foreground' }}"
                         tabindex="{{ $day['events']->isNotEmpty() ? '0' : '-1' }}">
                        <div class="mb-2 flex items-center justify-between">
                            <span class="flex h-7 w-7 items-center justify-center rounded-full text-xs font-extrabold {{ $day['isSelected'] ? 'bg-amber-400 text-slate-950 ring-2 ring-amber-200' : ($day['isToday'] ? 'bg-primary text-primary-foreground' : 'text-foreground') }}">
                                {{ $day['date']->day }}
                            </span>
                            @if($day['events']->count() > 2)
                                <span class="rounded-full bg-muted px-2 py-0.5 text-[10px] font-bold text-muted-foreground">{{ $day['events']->count() }}</span>
                            @endif
                        </div>

                        <div class="space-y-1.5">
                            @forelse($day['events']->take(3) as $event)
                                <a href="{{ $event['href'] }}"
                                   class="block min-w-0 overflow-hidden rounded-lg border px-2 py-1.5 text-left transition hover:-translate-y-0.5 hover:shadow-sm {{ $typeStyles[$event['type']] ?? 'border-border bg-muted text-foreground' }}">
                                    <span class="flex min-w-0 items-center gap-1.5 text-[11px] font-extrabold leading-tight">
                                        <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $typeDots[$event['type']] ?? 'bg-muted-foreground' }}"></span>
                                        <span class="min-w-0 truncate">{{ $event['title'] }}</span>
                                    </span>
                                    <span class="mt-0.5 block truncate text-[10px] font-semibold opacity-80">{{ $event['subtitle'] }}</span>
                                </a>
                            @empty
                                <span class="hidden text-[11px] font-medium text-muted-foreground/70 sm:block">No items</span>
                            @endforelse

                            @if($day['events']->count() > 3)
                                <span class="block text-[10px] font-bold text-muted-foreground">+{{ $day['events']->count() - 3 }} more</span>
                            @endif
                        </div>

                        @if($day['events']->isNotEmpty())
                            <div class="pointer-events-auto absolute left-2 right-2 {{ $verticalPopoverClass }} z-50 hidden rounded-2xl border border-border bg-popover p-3 text-popover-foreground shadow-2xl ring-1 ring-black/5 group-hover/day:block hover:block group-focus-within/day:block dark:border-white/10 dark:ring-white/10 sm:w-80 {{ $horizontalPopoverClass }}">
                                <div class="mb-3 flex items-start justify-between gap-3 border-b border-border pb-2">
                                    <div>
                                        <p class="text-[10px] font-extrabold uppercase tracking-[0.12em] text-muted-foreground">{{ $day['date']->format('l') }}</p>
                                        <div class="flex items-center gap-2 mt-0.5">
                                            <h3 class="text-sm font-extrabold text-foreground">{{ $day['date']->format('F j, Y') }}</h3>
                                            <span class="rounded-full bg-primary/10 px-2.5 py-0.5 text-[10px] font-extrabold text-primary">{{ $day['events']->count() }}</span>
                                        </div>
                                    </div>
                                    <div class="flex items-center">
                                        <button type="button"
                                                data-day-title="{{ $day['date']->format('F j, Y') }}"
                                                data-day-events="{{ json_encode($day['events']->values()) }}"
                                                @click.stop="window.dispatchEvent(new CustomEvent('open-day-modal', { detail: { title: $el.dataset.dayTitle, events: JSON.parse($el.dataset.dayEvents) } }))"
                                                class="inline-flex h-7 w-7 items-center justify-center rounded-xl bg-primary/10 text-primary hover:bg-primary/25 hover:text-primary-focus transition-all shadow-sm active:scale-90 cursor-pointer"
                                                title="View detailed list">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>

                                <div class="max-h-72 space-y-2 overflow-y-auto overscroll-contain pr-1.5 [&::-webkit-scrollbar]:w-1.5 [&::-webkit-scrollbar-track]:bg-slate-100/80 dark:[&::-webkit-scrollbar-track]:bg-slate-900/50 [&::-webkit-scrollbar-thumb]:bg-slate-400 dark:[&::-webkit-scrollbar-thumb]:bg-slate-600 [&::-webkit-scrollbar-thumb]:rounded-full hover:[&::-webkit-scrollbar-thumb]:bg-slate-500 dark:hover:[&::-webkit-scrollbar-thumb]:bg-slate-500">
                                    @foreach($day['events'] as $event)
                                        <a href="{{ $event['href'] }}"
                                           class="pointer-events-auto flex gap-2.5 rounded-xl border border-border bg-background p-2.5 text-left transition hover:border-primary/30 hover:bg-accent">
                                            <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full {{ $typeDots[$event['type']] ?? 'bg-muted-foreground' }}"></span>
                                            <span class="min-w-0 flex-1">
                                                <div class="flex items-start justify-between gap-2">
                                                    <span class="min-w-0">
                                                        <span class="block truncate text-xs font-extrabold text-foreground">{{ $event['title'] }}</span>
                                                        <span class="mt-0.5 block text-[11px] font-medium leading-snug text-muted-foreground">{{ $event['subtitle'] }}</span>
                                                    </span>
                                                    @if($event['meta'])
                                                        <span class="shrink-0 text-[10px] font-bold text-muted-foreground bg-muted/60 px-1.5 py-0.5 rounded">{{ $event['meta'] }}</span>
                                                    @endif
                                                </div>
                                                @if(isset($typeStatusHtml[$event['type']]))
                                                    <span class="mt-1 block text-[10px] font-semibold">{!! $typeStatusHtml[$event['type']] !!}</span>
                                                @endif
                                            </span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        <aside class="space-y-5">
            <div class="rounded-2xl border border-border bg-card p-4 text-card-foreground shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-muted-foreground">Selected date</p>
                        <h2 class="mt-1 text-lg font-extrabold text-foreground">{{ $selectedDate ? $selectedDate->format('F j, Y') : 'Choose any date' }}</h2>
                    </div>
                    @if($selectedDate)
                        <a href="{{ route('calendar.index', ['month' => $month->format('Y-m')]) }}" class="rounded-xl border border-border bg-background px-3 py-2 text-xs font-bold text-foreground transition hover:bg-muted">
                            Clear
                        </a>
                    @endif
                </div>

                <div class="mt-4 space-y-2.5">
                    @if($selectedDate)
                        @forelse($selectedEvents as $event)
                            <a href="{{ $event['href'] }}" class="group flex gap-3 rounded-xl border border-border bg-background p-3 transition hover:border-primary/30 hover:bg-accent">
                                <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full {{ $typeDots[$event['type']] ?? 'bg-muted-foreground' }}"></span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-extrabold text-foreground group-hover:text-primary">{{ $event['title'] }}</p>
                                            <p class="mt-1 truncate text-xs font-medium text-muted-foreground">{{ $event['subtitle'] }}</p>
                                        </div>
                                        @if($event['meta'])
                                            <span class="shrink-0 text-[10px] font-bold text-muted-foreground bg-muted/60 px-1.5 py-0.5 rounded">{{ $event['meta'] }}</span>
                                        @endif
                                    </div>
                                    @if(isset($typeStatusHtml[$event['type']]))
                                        <span class="mt-1 block text-[10px] font-semibold">{!! $typeStatusHtml[$event['type']] !!}</span>
                                    @endif
                                </div>
                            </a>
                        @empty
                            <div class="rounded-xl border border-dashed border-border bg-background p-5 text-center">
                                <p class="text-sm font-extrabold text-foreground">No tracked items</p>
                                <p class="mt-1 text-xs font-medium text-muted-foreground">Nothing is scheduled on this date.</p>
                            </div>
                        @endforelse
                    @else
                        <div class="rounded-xl border border-dashed border-border bg-background p-5 text-center">
                            <p class="text-sm font-extrabold text-foreground">Jump to a date</p>
                            <p class="mt-1 text-xs font-medium text-muted-foreground">Use the date field above to inspect a specific day.</p>
                        </div>
                    @endif
                </div>
            </div>

            <div class="rounded-2xl border border-border bg-card p-4 text-card-foreground shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-muted-foreground">Next up</p>
                        <h2 class="mt-1 text-lg font-extrabold text-foreground">Agenda</h2>
                    </div>
                    <span class="rounded-full bg-primary/10 px-3 py-1 text-xs font-extrabold text-primary">{{ $agendaEvents->count() }}</span>
                </div>

                <div class="mt-4 space-y-2.5">
                    @forelse($agendaEvents as $event)
                        <a href="{{ $event['href'] }}" class="group flex gap-3 rounded-xl border border-border bg-background p-3 transition hover:border-primary/30 hover:bg-accent">
                            <div class="w-12 shrink-0 rounded-xl border border-border bg-card py-2 text-center">
                                <div class="text-[10px] font-extrabold uppercase text-muted-foreground">{{ \Illuminate\Support\Carbon::parse($event['date'])->format('M') }}</div>
                                <div class="text-lg font-extrabold text-foreground">{{ \Illuminate\Support\Carbon::parse($event['date'])->format('j') }}</div>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span class="h-2 w-2 rounded-full {{ $typeDots[$event['type']] ?? 'bg-muted-foreground' }}"></span>
                                            <p class="truncate text-sm font-extrabold text-foreground group-hover:text-primary">{{ $event['title'] }}</p>
                                        </div>
                                        <p class="mt-1 truncate text-xs font-medium text-muted-foreground">{{ $event['subtitle'] }}</p>
                                    </div>
                                    @if($event['meta'])
                                        <span class="shrink-0 text-[10px] font-bold text-muted-foreground bg-muted/60 px-1.5 py-0.5 rounded">{{ $event['meta'] }}</span>
                                    @endif
                                </div>
                                @if(isset($typeStatusHtml[$event['type']]))
                                    <span class="mt-1 block text-[10px] font-semibold">{!! $typeStatusHtml[$event['type']] !!}</span>
                                @endif
                            </div>
                        </a>
                    @empty
                        <div class="rounded-xl border border-dashed border-border bg-background p-6 text-center">
                            <x-icon name="calendar" class="mx-auto h-8 w-8 text-muted-foreground/60" />
                            <h3 class="mt-3 text-sm font-extrabold text-foreground">Nothing scheduled</h3>
                            <p class="mt-1 text-xs font-medium text-muted-foreground">Calendar items will appear here when there is something to track.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="rounded-2xl border border-border bg-card p-4 text-card-foreground shadow-sm">
                <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-muted-foreground">Role view</p>
                <h2 class="mt-1 text-base font-extrabold text-foreground">{{ $isStaff ? 'Staff calendar' : 'Member calendar' }}</h2>
                <p class="mt-2 text-sm font-medium leading-relaxed text-muted-foreground">
                    {{ $isStaff ? 'Staff see return queue deadlines, member holds, review activity, and inventory dates.' : 'Members see only their own due dates, holds, returns, and reviews.' }}
                </p>
            </div>
        </aside>
    </div>
    <!-- Detailed Day Modal -->
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-[9999] flex items-center justify-center p-4 sm:p-6"
         x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
        <div class="fixed inset-0 z-[9999] bg-background/80 backdrop-blur-sm" @click="modalOpen = false"></div>
        
        <div class="relative z-[10000] w-full max-w-2xl rounded-3xl bg-card border border-border p-6 sm:p-8 shadow-2xl"
             x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
            
            <div class="mb-6 flex items-center justify-between border-b border-border pb-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary/10 text-primary">
                        <x-icon name="calendar" class="h-5 w-5" />
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-foreground" x-text="modalTitle"></h3>
                        <p class="text-xs text-muted-foreground mt-0.5" x-text="`${modalEvents.length} items tracked`"></p>
                    </div>
                </div>
                <button @click="modalOpen = false" class="rounded-xl border border-border bg-background p-2 text-foreground hover:bg-muted transition-colors">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="max-h-[60vh] space-y-3 overflow-y-auto pr-1.5 [&::-webkit-scrollbar]:w-1.5 [&::-webkit-scrollbar-track]:bg-slate-100/80 dark:[&::-webkit-scrollbar-track]:bg-slate-900/50 [&::-webkit-scrollbar-thumb]:bg-slate-400 dark:[&::-webkit-scrollbar-thumb]:bg-slate-600 [&::-webkit-scrollbar-thumb]:rounded-full">
                <template x-for="event in modalEvents" :key="event.title + event.subtitle">
                    <div class="flex items-start justify-between gap-4 rounded-2xl border border-border bg-background p-4 transition hover:border-primary/30 hover:bg-accent/40">
                        <div class="flex gap-3 min-w-0 flex-1">
                            <span :class="`mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full`" :style="{
                                due: 'background-color: #3b82f6',
                                overdue: 'background-color: #ef4444',
                                returned: 'background-color: #10b981',
                                reservation_pending: 'background-color: #6366f1',
                                reservation_borrowed: 'background-color: #0ea5e9',
                                reservation_cancelled: 'background-color: #94a3b8',
                                stock_expected: 'background-color: #f59e0b',
                                stock_received: 'background-color: #14b8a6',
                                review: 'background-color: #d946ef'
                            }[event.type] || 'background-color: #94a3b8'"></span>
                            <div class="min-w-0 flex-1">
                                <span class="block text-sm font-extrabold text-foreground" x-text="event.title"></span>
                                <span class="mt-0.5 block text-xs font-medium text-muted-foreground leading-normal" x-text="event.subtitle"></span>
                                <span class="mt-1.5 block text-[10px] font-semibold" x-show="event.type" x-html="formatStatus(event.type)"></span>
                            </div>
                        </div>
                        <div class="flex flex-col items-end gap-2 shrink-0">
                            <template x-if="event.meta">
                                <span class="text-[10px] font-bold text-muted-foreground bg-muted/60 px-2 py-0.5 rounded" x-text="event.meta"></span>
                            </template>
                            <a :href="event.href" class="rounded-xl bg-primary px-3.5 py-1.5 text-xs font-bold text-primary-foreground transition hover:opacity-90 active:scale-95">
                                Manage
                            </a>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>
@endsection
