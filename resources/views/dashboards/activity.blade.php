@extends('layouts.app')
@section('title', 'Audit Logs')

@section('content')
@php
    $statCards = [
        ['label' => 'All Histories', 'value' => number_format($stats['total'] ?? 0), 'hint' => 'Every captured record', 'tone' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200'],
        ['label' => 'Borrowing & Holds', 'value' => number_format($stats['borrowing'] ?? 0), 'hint' => 'Borrows and reservations', 'tone' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300'],
        ['label' => 'Returns & Overdue', 'value' => number_format($stats['returns'] ?? 0), 'hint' => 'Returned or marked overdue', 'tone' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300'],
        ['label' => 'Cancellations', 'value' => number_format($stats['cancellations'] ?? 0), 'hint' => 'Cancelled requests', 'tone' => 'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300'],
    ];

    $statusTone = [
        'success' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-900/40',
        'warning' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-900/40',
        'error' => 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/40 dark:text-red-300 dark:border-red-900/40',
    ];

    $eventTone = [
        'borrowed' => 'bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300',
        'returned' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300',
        'reserved' => 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-300',
        'approved' => 'bg-cyan-50 text-cyan-700 dark:bg-cyan-950/40 dark:text-cyan-300',
        'cancelled' => 'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300',
        'marked_overdue' => 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300',
        'payment_recorded' => 'bg-teal-50 text-teal-700 dark:bg-teal-950/40 dark:text-teal-300',
    ];

    $roleTabs = collect(['all' => 'All Actors'])
        ->merge($actorRoles->mapWithKeys(fn ($role) => [$role => ucfirst($role)]));

    $filterLabels = [
        'module' => $filters['module'] === 'all' ? 'All histories' : $filters['module'],
        'event_type' => $filters['event_type'] === 'all' ? 'All actions' : ucfirst(str_replace('_', ' ', $filters['event_type'])),
        'actor_role' => $filters['actor_role'] === 'all' ? 'All roles' : ucfirst($filters['actor_role']),
        'actor_id' => 'Everyone',
        'member_id' => 'All members',
        'date' => 'Any time',
        'group_by' => $filters['group_by'] === 'actor' ? 'By actor' : 'Timeline',
    ];

    if ($filters['actor_id'] === 'system') {
        $filterLabels['actor_id'] = 'System';
    } elseif ($filters['actor_id'] !== 'all') {
        $filterLabels['actor_id'] = optional($actors->firstWhere('actor_id', (int) $filters['actor_id']))->actor_name_snapshot ?? 'Selected actor';
    }

    if ($filters['member_id'] !== 'all') {
        $selectedMember = $members->firstWhere('id', (int) $filters['member_id']);
        $filterLabels['member_id'] = $selectedMember
            ? (($selectedMember->user->name ?? 'Member') . ' #' . $selectedMember->member_code)
            : 'Selected member';
    }

    if ($filters['start_date'] !== '' && $filters['end_date'] !== '') {
        $filterLabels['date'] = \Illuminate\Support\Carbon::parse($filters['start_date'])->format('M j, Y') . ' - ' . \Illuminate\Support\Carbon::parse($filters['end_date'])->format('M j, Y');
    } elseif ($filters['start_date'] !== '') {
        $filterLabels['date'] = 'Starting from ' . \Illuminate\Support\Carbon::parse($filters['start_date'])->format('M j, Y');
    } elseif ($filters['end_date'] !== '') {
        $filterLabels['date'] = 'Until ' . \Illuminate\Support\Carbon::parse($filters['end_date'])->format('M j, Y');
    }

    $quickTabs = [
        ['label' => 'All', 'module' => 'all', 'event' => 'all'],
        ['label' => 'Borrowing', 'module' => 'Borrowing', 'event' => 'all'],
        ['label' => 'Reservations', 'module' => 'Reservations', 'event' => 'all'],
        ['label' => 'Returns', 'module' => 'all', 'event' => 'returned'],
        ['label' => 'Cancellations', 'module' => 'all', 'event' => 'cancelled'],
        ['label' => 'Warnings', 'module' => 'all', 'event' => 'marked_overdue'],
    ];

    $hasFilters = $filters['search'] !== ''
        || $filters['module'] !== 'all'
        || $filters['event_type'] !== 'all'
        || $filters['actor_role'] !== 'all'
        || $filters['actor_id'] !== 'all'
        || $filters['member_id'] !== 'all'
        || $filters['start_date'] !== ''
        || $filters['end_date'] !== ''
        || $filters['group_by'] !== 'timeline';
@endphp

<div class="space-y-6" x-data="auditFilters()">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="text-[11px] font-extrabold uppercase tracking-[0.14em] text-muted-foreground">Complete History</p>
            <h1 class="mt-1 text-2xl font-black tracking-tight text-foreground">Audit Logs</h1>
            <p class="mt-1 max-w-3xl text-sm font-medium text-muted-foreground">Browse borrowing, returns, reservations, cancellations, payments, chat, catalog, and account history from the system tables.</p>
        </div>
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
            <a href="{{ route('system.activity.export', request()->query()) }}"
               class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-primary px-4 text-xs font-black text-primary-foreground shadow-sm shadow-primary/20 transition hover:opacity-90">
                <x-icon name="download" class="h-4 w-4" />
                Export CSV
            </a>
            <div class="rounded-2xl border border-border bg-card px-4 py-3 text-right shadow-sm">
                <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Current Time</p>
                <p class="mt-1 font-mono text-sm font-black text-foreground">{{ now()->format('M j, Y h:i:s A') }}</p>
            </div>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach($statCards as $card)
            <div class="rounded-2xl border border-border bg-card p-5 shadow-sm">
                <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-extrabold {{ $card['tone'] }}">{{ $card['hint'] }}</span>
                <p class="mt-4 text-[11px] font-bold uppercase tracking-wider text-muted-foreground">{{ $card['label'] }}</p>
                <p class="mt-1 text-3xl font-black text-foreground">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </div>

    <form x-ref="form" method="GET" action="{{ route('system.activity') }}" class="rounded-2xl border border-border bg-card shadow-sm">
        <div class="flex flex-col gap-3 border-b border-border px-4 py-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex gap-1 overflow-x-auto no-scrollbar">
                @foreach($quickTabs as $tab)
                    @php
                        $isTabActive = $filters['module'] === $tab['module'] && $filters['event_type'] === $tab['event'];
                        $tabUrl = route('system.activity', array_merge(request()->except(['page', 'module', 'event_type', 'module_choice', 'event_choice', 'actor_role_choice']), [
                            'module' => $tab['module'],
                            'event_type' => $tab['event'],
                        ]));
                    @endphp
                    <a href="{{ $tabUrl }}"
                       class="shrink-0 rounded-lg px-3 py-1.5 text-sm font-bold transition {{ $isTabActive ? 'bg-primary text-primary-foreground shadow-sm shadow-primary/20' : 'text-muted-foreground hover:bg-muted hover:text-foreground' }}">
                        {{ $tab['label'] }}
                    </a>
                @endforeach
            </div>

            <label class="relative block w-full lg:max-w-sm">
                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground">
                    <x-icon name="search" class="h-4 w-4" />
                </span>
                <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Search audit logs..."
                       @input.debounce.450ms="submit"
                       class="h-10 w-full rounded-full border border-border bg-background pl-9 pr-3 text-sm font-semibold text-foreground outline-none transition placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-primary/15">
            </label>
        </div>

        <div class="flex flex-wrap items-center gap-2 px-4 py-3">
            <div class="relative" @click.outside="open = open === 'date' ? null : open">
                <button type="button" @click="toggle('date')" class="inline-flex h-8 items-center gap-2 rounded-full border border-border bg-background px-3 text-xs font-black text-foreground transition hover:bg-muted">
                    <span class="flex h-4 w-4 items-center justify-center rounded-full bg-muted text-muted-foreground">&times;</span>
                    <span class="text-muted-foreground">Date</span>
                    <span class="text-primary">{{ $filterLabels['date'] }}</span>
                    <span class="text-muted-foreground">v</span>
                </button>
                <div x-show="open === 'date'" x-cloak x-transition class="absolute left-0 z-30 mt-2 w-[min(22rem,calc(100vw-2rem))] rounded-2xl border border-border bg-popover p-4 text-popover-foreground shadow-2xl">
                    <p class="text-sm font-black text-foreground">Filter by date</p>
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-1 block text-[11px] font-bold text-muted-foreground">Start</span>
                            <input type="date" name="start_date" value="{{ $filters['start_date'] }}" class="h-10 w-full rounded-xl border border-border bg-background px-3 text-xs font-bold text-foreground outline-none focus:border-primary focus:ring-2 focus:ring-primary/15">
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[11px] font-bold text-muted-foreground">End</span>
                            <input type="date" name="end_date" value="{{ $filters['end_date'] }}" class="h-10 w-full rounded-xl border border-border bg-background px-3 text-xs font-bold text-foreground outline-none focus:border-primary focus:ring-2 focus:ring-primary/15">
                        </label>
                    </div>
                    <button class="mt-4 h-10 w-full rounded-xl bg-primary text-sm font-black text-primary-foreground transition hover:opacity-90">Apply</button>
                </div>
            </div>

            <div class="relative" @click.outside="open = open === 'module' ? null : open">
                <button type="button" @click="toggle('module')" class="inline-flex h-8 items-center gap-2 rounded-full border border-border bg-background px-3 text-xs font-black text-foreground transition hover:bg-muted">
                    <span class="flex h-4 w-4 items-center justify-center rounded-full bg-muted text-muted-foreground">&times;</span>
                    <span class="text-muted-foreground">Type</span>
                    <span class="text-primary">{{ $filterLabels['module'] }}</span>
                    <span class="text-muted-foreground">v</span>
                </button>
                <div x-show="open === 'module'" x-cloak x-transition class="absolute left-0 z-30 mt-2 w-72 rounded-2xl border border-border bg-popover p-4 text-popover-foreground shadow-2xl">
                    <p class="text-sm font-black text-foreground">Filter by history type</p>
                    <div class="mt-3 max-h-72 space-y-1 overflow-y-auto">
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-2 text-sm font-bold hover:bg-muted">
                            <input type="radio" name="module" value="all" @checked($filters['module'] === 'all') class="h-4 w-4 accent-primary">
                            All histories
                        </label>
                        @foreach($modules as $module)
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-2 text-sm font-bold hover:bg-muted">
                                <input type="radio" name="module" value="{{ $module }}" @checked($filters['module'] === $module) class="h-4 w-4 accent-primary">
                                {{ $module }}
                            </label>
                        @endforeach
                    </div>
                    <button class="mt-4 h-10 w-full rounded-xl bg-primary text-sm font-black text-primary-foreground transition hover:opacity-90">Apply</button>
                </div>
            </div>

            <div class="relative" @click.outside="open = open === 'event' ? null : open">
                <button type="button" @click="toggle('event')" class="inline-flex h-8 items-center gap-2 rounded-full border border-border bg-background px-3 text-xs font-black text-foreground transition hover:bg-muted">
                    <span class="flex h-4 w-4 items-center justify-center rounded-full bg-muted text-muted-foreground">&times;</span>
                    <span class="text-muted-foreground">Action</span>
                    <span class="text-primary">{{ $filterLabels['event_type'] }}</span>
                    <span class="text-muted-foreground">v</span>
                </button>
                <div x-show="open === 'event'" x-cloak x-transition class="absolute left-0 z-30 mt-2 w-80 rounded-2xl border border-border bg-popover p-4 text-popover-foreground shadow-2xl">
                    <p class="text-sm font-black text-foreground">Filter by action</p>
                    <div class="mt-3 max-h-80 space-y-1 overflow-y-auto">
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-2 text-sm font-bold hover:bg-muted">
                            <input type="radio" name="event_type" value="all" @checked($filters['event_type'] === 'all') class="h-4 w-4 accent-primary">
                            All actions
                        </label>
                        @foreach($eventTypes as $eventType)
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-2 text-sm font-bold hover:bg-muted">
                                <input type="radio" name="event_type" value="{{ $eventType }}" @checked($filters['event_type'] === $eventType) class="h-4 w-4 accent-primary">
                                {{ ucfirst(str_replace('_', ' ', $eventType)) }}
                            </label>
                        @endforeach
                    </div>
                    <button class="mt-4 h-10 w-full rounded-xl bg-primary text-sm font-black text-primary-foreground transition hover:opacity-90">Apply</button>
                </div>
            </div>

            <div class="relative" @click.outside="open = open === 'actor' ? null : open">
                <button type="button" @click="toggle('actor')" class="inline-flex h-8 items-center gap-2 rounded-full border border-border bg-background px-3 text-xs font-black text-foreground transition hover:bg-muted">
                    <span class="flex h-4 w-4 items-center justify-center rounded-full bg-muted text-muted-foreground">&times;</span>
                    <span class="text-muted-foreground">Actor</span>
                    <span class="text-primary">{{ \Illuminate\Support\Str::limit($filterLabels['actor_id'], 22) }}</span>
                    <span class="text-muted-foreground">v</span>
                </button>
                <div x-show="open === 'actor'" x-cloak x-transition class="absolute left-0 z-30 mt-2 w-80 rounded-2xl border border-border bg-popover p-4 text-popover-foreground shadow-2xl">
                    <p class="text-sm font-black text-foreground">Filter by actor</p>
                    <select name="actor_id" class="mt-3 h-10 w-full rounded-xl border border-border bg-background px-3 text-xs font-bold text-foreground outline-none focus:border-primary focus:ring-2 focus:ring-primary/15">
                        <option value="all">Everyone</option>
                        <option value="system" @selected($filters['actor_id'] === 'system')>System</option>
                        @foreach($actors as $actor)
                            @if($actor->actor_id)
                                <option value="{{ $actor->actor_id }}" @selected($filters['actor_id'] === (string) $actor->actor_id)>
                                    {{ $actor->actor_name_snapshot }} - {{ ucfirst($actor->actor_role_snapshot ?? 'user') }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                    <p class="mt-4 text-xs font-black uppercase tracking-wider text-muted-foreground">Role</p>
                    <div class="mt-2 grid gap-1">
                        @foreach($roleTabs as $role => $label)
                            @php $count = $role === 'all' ? ($stats['total'] ?? 0) : ($actorRoleCounts[$role] ?? 0); @endphp
                            <label class="flex cursor-pointer items-center justify-between rounded-lg px-2 py-2 text-sm font-bold hover:bg-muted">
                                <span class="flex items-center gap-2">
                                    <input type="radio" name="actor_role" value="{{ $role }}" @checked($filters['actor_role'] === $role) class="h-4 w-4 accent-primary">
                                    {{ $label }}
                                </span>
                                <span class="text-xs text-muted-foreground">{{ number_format($count) }}</span>
                            </label>
                        @endforeach
                    </div>
                    <button class="mt-4 h-10 w-full rounded-xl bg-primary text-sm font-black text-primary-foreground transition hover:opacity-90">Apply</button>
                </div>
            </div>

            <div class="relative" @click.outside="open = open === 'member' ? null : open">
                <button type="button" @click="toggle('member')" class="inline-flex h-8 items-center gap-2 rounded-full border border-border bg-background px-3 text-xs font-black text-foreground transition hover:bg-muted">
                    <span class="flex h-4 w-4 items-center justify-center rounded-full bg-muted text-muted-foreground">&times;</span>
                    <span class="text-muted-foreground">Member</span>
                    <span class="text-primary">{{ \Illuminate\Support\Str::limit($filterLabels['member_id'], 26) }}</span>
                    <span class="text-muted-foreground">v</span>
                </button>
                <div x-show="open === 'member'" x-cloak x-transition class="absolute left-0 z-30 mt-2 w-96 max-w-[calc(100vw-2rem)] rounded-2xl border border-border bg-popover p-4 text-popover-foreground shadow-2xl">
                    <p class="text-sm font-black text-foreground">Filter by member history</p>
                    <p class="mt-1 text-xs font-semibold text-muted-foreground">Includes member actions and records tied to the member, even when staff processed the action.</p>
                    <select name="member_id" class="mt-3 h-10 w-full rounded-xl border border-border bg-background px-3 text-xs font-bold text-foreground outline-none focus:border-primary focus:ring-2 focus:ring-primary/15">
                        <option value="all">All members</option>
                        @foreach($members as $member)
                            <option value="{{ $member->id }}" @selected($filters['member_id'] === (string) $member->id)>
                                {{ $member->user->name ?? 'Member' }} - {{ $member->member_code }}
                            </option>
                        @endforeach
                    </select>
                    <button class="mt-4 h-10 w-full rounded-xl bg-primary text-sm font-black text-primary-foreground transition hover:opacity-90">Apply</button>
                </div>
            </div>

            <div class="relative" @click.outside="open = open === 'view' ? null : open">
                <button type="button" @click="toggle('view')" class="inline-flex h-8 items-center gap-2 rounded-full border border-border bg-background px-3 text-xs font-black text-foreground transition hover:bg-muted">
                    <span class="text-muted-foreground">View</span>
                    <span class="text-primary">{{ $filterLabels['group_by'] }}</span>
                    <span class="text-muted-foreground">v</span>
                </button>
                <div x-show="open === 'view'" x-cloak x-transition class="absolute left-0 z-30 mt-2 w-56 rounded-2xl border border-border bg-popover p-4 text-popover-foreground shadow-2xl">
                    <p class="text-sm font-black text-foreground">Divide view</p>
                    <label class="mt-3 flex cursor-pointer items-center gap-2 rounded-lg px-2 py-2 text-sm font-bold hover:bg-muted">
                        <input type="radio" name="group_by" value="timeline" @checked($filters['group_by'] === 'timeline') @change="submit" class="h-4 w-4 accent-primary">
                        Timeline
                    </label>
                    <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-2 text-sm font-bold hover:bg-muted">
                        <input type="radio" name="group_by" value="actor" @checked($filters['group_by'] === 'actor') @change="submit" class="h-4 w-4 accent-primary">
                        By actor
                    </label>
                </div>
            </div>

            <span class="ml-auto text-xs font-bold text-muted-foreground">{{ number_format($logs->total()) }} results</span>
            @if($hasFilters)
                <a href="{{ route('system.activity') }}" class="inline-flex h-8 items-center gap-1 rounded-full px-2 text-xs font-black text-muted-foreground transition hover:bg-muted hover:text-foreground">
                    <span class="text-base leading-none">&times;</span>
                    Clear filters
                </a>
            @endif
        </div>
    </form>

    @if($filters['group_by'] === 'actor')
        <div class="space-y-4">
            @forelse($groupedLogs as $actorKey => $actorLogs)
                @php
                    [$actorName, $actorRole] = array_pad(explode('|', $actorKey, 2), 2, 'system');
                @endphp
                <section class="overflow-hidden rounded-2xl border border-border bg-card shadow-sm">
                    <header class="flex flex-col gap-3 border-b border-border bg-muted/40 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-primary/20 bg-primary/10 text-xs font-black uppercase text-primary">
                                {{ \Illuminate\Support\Str::of($actorName)->explode(' ')->map(fn($part) => mb_substr($part, 0, 1))->take(2)->implode('') ?: 'SY' }}
                            </span>
                            <div>
                                <h2 class="text-sm font-black text-foreground">{{ $actorName }}</h2>
                                <p class="text-xs font-bold text-muted-foreground">{{ ucfirst($actorRole) }} actor</p>
                            </div>
                        </div>
                        <span class="rounded-full bg-background px-3 py-1 text-[11px] font-black text-muted-foreground">{{ $actorLogs->count() }} records on this page</span>
                    </header>
                    <div class="divide-y divide-border">
                        @foreach($actorLogs as $log)
                            @php
                                $tone = $statusTone[$log->status] ?? $statusTone['success'];
                                $actionTone = $eventTone[$log->event_type] ?? 'bg-primary/10 text-primary';
                            @endphp
                            <article class="grid gap-3 px-5 py-4 lg:grid-cols-[190px_170px_minmax(0,1fr)_110px]">
                                <div>
                                    <p class="font-mono text-xs font-black text-foreground">{{ $log->created_at->format('M j, Y') }}</p>
                                    <p class="mt-1 font-mono text-[11px] font-bold text-muted-foreground">{{ $log->created_at->format('h:i:s A') }}</p>
                                </div>
                                <div>
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-black uppercase tracking-wider {{ $actionTone }}">{{ str_replace('_', ' ', $log->event_type) }}</span>
                                    <p class="mt-2 text-xs font-bold text-muted-foreground">{{ $log->module }}</p>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-black text-foreground">{{ $log->target_label ?? '-' }}</p>
                                    <p class="mt-1 text-sm font-semibold leading-relaxed text-foreground/85">{{ $log->description }}</p>
                                    @if($log->target instanceof \App\Models\Borrow || $log->target instanceof \App\Models\Reservation)
                                        <p class="mt-2 text-xs font-bold text-muted-foreground">
                                            {{ $log->target->book->title ?? 'Untitled book' }} - {{ $log->target->member->user->name ?? 'Member' }}
                                        </p>
                                    @elseif($log->target instanceof \App\Models\FinePayment)
                                        <p class="mt-2 text-xs font-bold text-muted-foreground">
                                            Payment for {{ $log->target->member->user->name ?? 'Member' }} - {{ library_money((float) $log->target->amount) }}
                                        </p>
                                    @elseif($log->target instanceof \App\Models\FineAdjustment)
                                        <p class="mt-2 text-xs font-bold text-muted-foreground">
                                            Fine {{ $log->target->type }} for {{ $log->target->member->user->name ?? 'Member' }} - {{ library_money((float) $log->target->amount) }}
                                        </p>
                                    @endif
                                </div>
                                <div class="lg:text-right">
                                    <span class="inline-flex rounded-full border px-2.5 py-1 text-[10px] font-black uppercase tracking-wider {{ $tone }}">{{ $log->status }}</span>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @empty
                <div class="rounded-2xl border border-border bg-card px-5 py-16 text-center shadow-sm">
                    <h3 class="text-base font-black text-foreground">No audit logs found</h3>
                    <p class="mt-1 text-xs font-medium text-muted-foreground">Try another actor, action, or date range.</p>
                </div>
            @endforelse
        </div>
    @else
        <div class="overflow-hidden rounded-2xl border border-border bg-card shadow-sm">
            <div class="overflow-x-auto">
                <table class="library-data-table w-full min-w-[1160px] text-left text-sm">
                    <thead class="border-b border-border bg-muted text-[11px] font-black uppercase tracking-[0.08em] text-muted-foreground">
                        <tr>
                            <th class="px-5 py-4">Date & Time</th>
                            <th class="px-5 py-4">Actor</th>
                            <th class="px-5 py-4">Action</th>
                            <th class="px-5 py-4">Target</th>
                            <th class="px-5 py-4">Details From Tables</th>
                            <th class="px-5 py-4">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse($logs as $log)
                            @php
                                $oldValues = collect($log->old_values ?? []);
                                $newValues = collect($log->new_values ?? []);
                                $tone = $statusTone[$log->status] ?? $statusTone['success'];
                                $actionTone = $eventTone[$log->event_type] ?? 'bg-primary/10 text-primary';
                            @endphp
                            <tr class="align-top transition hover:bg-muted/35">
                                <td class="px-5 py-4">
                                    <p class="font-mono text-xs font-black text-foreground">{{ $log->created_at->format('M j, Y') }}</p>
                                    <p class="mt-1 font-mono text-[11px] font-bold text-muted-foreground">{{ $log->created_at->format('h:i:s A') }}</p>
                                    <p class="mt-1 text-[10px] font-bold text-muted-foreground">{{ $log->created_at->diffForHumans() }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="max-w-[170px] truncate text-sm font-black text-foreground">{{ $log->actor_name_snapshot ?? 'System' }}</p>
                                    <span class="mt-1 inline-flex rounded-full bg-muted px-2 py-0.5 text-[10px] font-extrabold text-muted-foreground">{{ ucfirst($log->actor_role_snapshot ?? 'system') }}</span>
                                    @if($log->ip_address)
                                        <p class="mt-2 font-mono text-[10px] font-bold text-muted-foreground">{{ $log->ip_address }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-black uppercase tracking-wider {{ $actionTone }}">{{ str_replace('_', ' ', $log->event_type) }}</span>
                                    <p class="mt-2 text-xs font-bold text-muted-foreground">{{ $log->module }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="max-w-[210px] break-words text-sm font-black text-foreground">{{ $log->target_label ?? '-' }}</p>
                                    @if($log->target_type)
                                        <p class="mt-1 font-mono text-[10px] font-bold text-muted-foreground">{{ class_basename($log->target_type) }} #{{ $log->target_id }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <p class="max-w-xl text-sm font-semibold leading-relaxed text-foreground">{{ $log->description }}</p>
                                    @if($log->target instanceof \App\Models\Borrow)
                                        <div class="mt-3 grid gap-2 rounded-xl bg-muted/40 p-3 text-[11px] font-bold text-muted-foreground sm:grid-cols-2">
                                            <p><span class="text-foreground">Book:</span> {{ $log->target->book->title ?? 'Untitled' }}</p>
                                            <p><span class="text-foreground">Member:</span> {{ $log->target->member->user->name ?? 'Member' }}</p>
                                            <p><span class="text-foreground">Borrowed:</span> {{ optional($log->target->borrowed_at)->format('M j, Y h:i A') ?? '-' }}</p>
                                            <p><span class="text-foreground">Due:</span> {{ optional($log->target->due_date)->format('M j, Y h:i A') ?? '-' }}</p>
                                            <p><span class="text-foreground">Returned:</span> {{ optional($log->target->returned_at)->format('M j, Y h:i A') ?? '-' }}</p>
                                            <p><span class="text-foreground">Fine:</span> {{ library_money((float) $log->target->fine_amount) }}</p>
                                        </div>
                                    @elseif($log->target instanceof \App\Models\Reservation)
                                        <div class="mt-3 grid gap-2 rounded-xl bg-muted/40 p-3 text-[11px] font-bold text-muted-foreground sm:grid-cols-2">
                                            <p><span class="text-foreground">Book:</span> {{ $log->target->book->title ?? 'Untitled' }}</p>
                                            <p><span class="text-foreground">Member:</span> {{ $log->target->member->user->name ?? 'Member' }}</p>
                                            <p><span class="text-foreground">Reserved:</span> {{ optional($log->target->reserved_at)->format('M j, Y h:i A') ?? '-' }}</p>
                                            <p><span class="text-foreground">Expires:</span> {{ optional($log->target->expires_at)->format('M j, Y h:i A') ?? '-' }}</p>
                                            <p><span class="text-foreground">Approved By:</span> {{ $log->target->approver->name ?? '-' }}</p>
                                            <p><span class="text-foreground">Approved At:</span> {{ optional($log->target->approved_at)->format('M j, Y h:i A') ?? '-' }}</p>
                                        </div>
                                    @elseif($log->target instanceof \App\Models\FinePayment)
                                        <div class="mt-3 grid gap-2 rounded-xl bg-muted/40 p-3 text-[11px] font-bold text-muted-foreground sm:grid-cols-2">
                                            <p><span class="text-foreground">Member:</span> {{ $log->target->member->user->name ?? 'Member' }}</p>
                                            <p><span class="text-foreground">Amount:</span> {{ library_money((float) $log->target->amount) }}</p>
                                            <p><span class="text-foreground">Recorded By:</span> {{ $log->target->recordedBy->name ?? '-' }}</p>
                                            <p><span class="text-foreground">Paid At:</span> {{ optional($log->target->paid_at)->format('M j, Y h:i A') ?? '-' }}</p>
                                        </div>
                                    @elseif($log->target instanceof \App\Models\FineAdjustment)
                                        <div class="mt-3 grid gap-2 rounded-xl bg-muted/40 p-3 text-[11px] font-bold text-muted-foreground sm:grid-cols-2">
                                            <p><span class="text-foreground">Member:</span> {{ $log->target->member->user->name ?? 'Member' }}</p>
                                            <p><span class="text-foreground">Amount:</span> {{ library_money((float) $log->target->amount) }}</p>
                                            <p><span class="text-foreground">Type:</span> {{ ucfirst($log->target->type) }}</p>
                                            <p><span class="text-foreground">Recorded By:</span> {{ $log->target->recordedBy->name ?? '-' }}</p>
                                        </div>
                                    @endif
                                    @if($oldValues->isNotEmpty() || $newValues->isNotEmpty())
                                        <details class="mt-2">
                                            <summary class="cursor-pointer text-xs font-black text-primary">View full stored fields</summary>
                                            <div class="mt-2 grid gap-2 text-[11px] lg:grid-cols-2">
                                                @if($oldValues->isNotEmpty())
                                                    <div class="rounded-xl bg-muted/50 p-3">
                                                        <p class="mb-1 font-black text-muted-foreground">Before</p>
                                                        @foreach($oldValues as $key => $value)
                                                            <p class="break-words font-mono"><span class="font-bold">{{ $key }}:</span> {{ \Illuminate\Support\Str::limit((string) $value, 140) }}</p>
                                                        @endforeach
                                                    </div>
                                                @endif
                                                @if($newValues->isNotEmpty())
                                                    <div class="rounded-xl bg-muted/50 p-3">
                                                        <p class="mb-1 font-black text-muted-foreground">After</p>
                                                        @foreach($newValues as $key => $value)
                                                            <p class="break-words font-mono"><span class="font-bold">{{ $key }}:</span> {{ \Illuminate\Support\Str::limit((string) $value, 140) }}</p>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        </details>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full border px-2.5 py-1 text-[10px] font-black uppercase tracking-wider {{ $tone }}">{{ $log->status }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-16 text-center">
                                    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-muted text-muted-foreground">
                                        <x-icon name="document" class="h-8 w-8" />
                                    </div>
                                    <h3 class="text-base font-black text-foreground">No audit logs found</h3>
                                    <p class="mt-1 text-xs font-medium text-muted-foreground">Try another actor, action, or date range.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div>{{ $logs->links() }}</div>
</div>

<script>
function auditFilters() {
    return {
        open: null,
        toggle(name) {
            this.open = this.open === name ? null : name;
        },
        submit() {
            this.$nextTick(() => this.$refs.form.submit());
        },
    };
}
</script>
@endsection
