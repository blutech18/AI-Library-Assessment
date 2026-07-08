@extends('layouts.app')
@section('title', 'Reservation Request')

@section('content')
<div x-data="reservationConfirm()" class="space-y-5">
    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-red-200 dark:border-red-900/30 bg-red-50 dark:bg-red-900/20 px-4 py-3 text-sm font-semibold text-red-700 dark:text-red-400">{{ session('error') }}</div>
    @endif

    @php
        $isStaff = auth()->user()->isStaff();
        $filters = $filters ?? ['search' => '', 'status' => 'all', 'date_filter' => 'all', 'sort' => 'latest'];
        $statusOptions = [
            'all' => ['label' => 'All', 'tone' => 'bg-primary text-white border-primary shadow-sm'],
            'pending' => ['label' => 'Pending', 'tone' => 'bg-indigo-600 text-white border-indigo-600 shadow-sm'],
            'borrowed' => ['label' => 'Borrowed', 'tone' => 'bg-blue-600 text-white border-blue-600 shadow-sm'],
            'cancelled' => ['label' => 'Cancelled', 'tone' => 'bg-red-600 text-white border-red-600 shadow-sm'],
        ];
        $dateOptions = [
            'all' => 'Any date',
            'today' => 'Today',
            'week' => 'This week',
            'month' => 'This month',
            'older' => 'Older than this month',
        ];
        $sortOptions = [
            'latest' => 'Newest first',
            'oldest' => 'Oldest first',
        ];
        $hasFilters = $filters['search'] !== '' || $filters['status'] !== 'all' || $filters['date_filter'] !== 'all' || $filters['sort'] !== 'latest';
    @endphp

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-start gap-3">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                <x-icon name="calendar" class="h-5 w-5" />
            </span>
            <div>
                <h1 class="text-xl font-extrabold tracking-tight text-foreground">Reservation Request</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ auth()->user()->isStaff() ? 'Review hold requests and approve books for issue.' : 'Track your borrow requests and cancel pending holds.' }}
                </p>
            </div>
        </div>
        @if($isStaff)
            <a href="{{ route('books.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-border bg-card px-4 text-sm font-semibold text-foreground shadow-sm transition hover:bg-accent">
                Browse Catalog
            </a>
        @endif
    </div>

    <div class="rounded-xl border border-border bg-card p-4 text-card-foreground shadow-sm">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-muted-foreground">{{ $isStaff ? 'Filter queue' : 'Filter requests' }}</p>
                <h2 class="mt-1 text-base font-extrabold text-foreground">{{ number_format($reservations->total()) }} {{ $reservations->total() === 1 ? 'reservation request' : 'reservation requests' }}</h2>
            </div>

            <div class="flex flex-wrap gap-2">
                @foreach($statusOptions as $status => $option)
                    @php $isActiveStatus = $filters['status'] === $status; @endphp
                    <a href="{{ route('reservations.index', array_merge(request()->except('page'), ['status' => $status])) }}"
                       class="inline-flex min-h-10 items-center gap-2 rounded-xl border px-3.5 text-xs font-extrabold transition hover:-translate-y-0.5 hover:shadow-sm {{ $isActiveStatus ? $option['tone'] : 'border-border bg-muted/40 text-foreground hover:bg-muted' }}">
                        <span>{{ $option['label'] }}</span>
                        <span class="rounded-full {{ $isActiveStatus ? 'bg-white/20 text-white' : 'bg-background text-muted-foreground' }} px-2 py-0.5 text-[11px]">
                            {{ number_format($statusCounts[$status] ?? 0) }}
                        </span>
                    </a>
                @endforeach
            </div>
        </div>

        <form method="GET" action="{{ route('reservations.index') }}" class="mt-4 grid gap-3 grid-cols-1 sm:grid-cols-2 lg:grid-cols-[minmax(260px,1fr)_180px_180px_auto]">
            <input type="hidden" name="status" value="{{ $filters['status'] }}">

            <label class="block">
                <span class="mb-1.5 block text-xs font-bold text-muted-foreground">Search</span>
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                    <input type="text"
                           name="search"
                           value="{{ $filters['search'] }}"
                           placeholder="{{ $isStaff ? 'Book, member, email, ISBN...' : 'Book title, author, ISBN...' }}"
                           @input.debounce.500ms="$el.form.submit()"
                           class="min-h-11 w-full rounded-xl border border-border bg-background pl-9 pr-3 text-sm font-medium text-foreground outline-none transition placeholder:text-muted-foreground/70 focus:border-primary focus:ring-2 focus:ring-primary/15">
                </div>
            </label>

            <label class="block">
                <span class="mb-1.5 block text-xs font-bold text-muted-foreground">Reserved</span>
                <select name="date_filter" @change="$el.form.submit()" class="min-h-11 w-full rounded-xl border border-border bg-background px-3 text-sm font-bold text-foreground outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/15">
                    @foreach($dateOptions as $value => $label)
                        <option value="{{ $value }}" @selected($filters['date_filter'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <label class="block">
                <span class="mb-1.5 block text-xs font-bold text-muted-foreground">Sort</span>
                <select name="sort" @change="$el.form.submit()" class="min-h-11 w-full rounded-xl border border-border bg-background px-3 text-sm font-bold text-foreground outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/15">
                    @foreach($sortOptions as $value => $label)
                        <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <div class="flex items-end">
                <a href="{{ route('reservations.index') }}"
                   class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-border bg-background px-4 text-sm font-bold text-foreground transition hover:bg-muted lg:w-auto {{ $hasFilters ? '' : 'pointer-events-none opacity-50' }}">
                    Clear
                </a>
            </div>
        </form>
    </div>

    <div class="overflow-hidden rounded-xl border border-border bg-card text-card-foreground shadow-sm">
        <div class="overflow-x-auto">
            <table class="library-data-table w-full min-w-[820px] text-sm">
                <thead class="border-b border-border bg-muted text-left text-[11px] font-bold uppercase tracking-[0.06em] text-muted-foreground">
                    <tr>
                        <th class="px-5 py-3.5">Book</th>
                        <th class="px-5 py-3.5">Member</th>
                        <th class="px-5 py-3.5">Reserved</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($reservations as $res)
                        <tr class="transition hover:bg-muted/45">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-12 w-9 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-border bg-muted text-muted-foreground">
                                        @include('partials.book-cover', [
                                            'cover_image' => $res->book->cover_image,
                                            'title' => $res->book->title,
                                            'genre' => $res->book->genre,
                                            'imgClass' => 'h-12 w-full object-cover'
                                        ])
                                    </div>
                                    <div class="min-w-0">
                                        <a href="{{ route('books.show', $res->book) }}" class="block max-w-[260px] truncate font-bold text-foreground transition hover:text-primary hover:underline">{{ $res->book->title }}</a>
                                        <div class="mt-0.5 text-xs font-medium text-muted-foreground">{{ $res->book->author }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="font-bold text-foreground">{{ $res->member->user->name }}</span>
                                <div class="mt-0.5 text-xs font-mono text-muted-foreground">{{ $res->member->member_code }}</div>
                            </td>
                            <td class="px-5 py-4 font-mono text-xs text-foreground/80">
                                {{ $res->created_at->format('M j, Y H:i') }}
                            </td>
                            <td class="px-5 py-4">
                                @if($res->status === 'pending')
                                    <span class="library-chip bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400">Pending</span>
                                    <div class="mt-1 text-[11px] font-medium text-muted-foreground">
                                        {{ auth()->user()->isStaff() ? 'Awaiting approval before issue.' : 'Waiting for staff approval.' }}
                                    </div>
                                @elseif($res->status === 'borrowed')
                                    <span class="library-chip bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400">Borrowed</span>
                                    @if($res->expires_at)
                                        <div class="mt-1 text-[11px] font-bold text-[#DC2626]">
                                            Issued {{ $res->expires_at->format('M j, Y H:i') }}
                                        </div>
                                    @endif
                                @elseif($res->status === 'cancelled')
                                    <span class="library-chip bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400">Cancelled</span>
                                    <div class="mt-1 text-[11px] font-medium text-muted-foreground">This request is closed.</div>
                                @else
                                    <span class="library-chip bg-muted text-muted-foreground">{{ ucfirst($res->status) }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                @if($res->status === 'pending' && auth()->user()->isStaff())
                                    <div class="flex justify-end gap-2">
                                        <button type="button"
                                                @click="open(@js(route('reservations.approve', $res)), @js('Approve reservation?'), @js('Approve this hold for ' . $res->member->user->name . '. Staff can issue the book after approval.'), @js('Approve'), @js('success'))"
                                                class="inline-flex min-h-10 items-center justify-center rounded-xl bg-primary px-4 text-xs font-bold text-primary-foreground shadow-sm shadow-primary/20 transition hover:opacity-90 active:scale-95">
                                            Approve
                                        </button>
                                        <button type="button"
                                                @click="open(@js(route('reservations.deny', $res)), @js('Deny reservation?'), @js('This will close the hold request for ' . $res->book->title . '.'), @js('Deny'), @js('danger'))"
                                                class="inline-flex min-h-10 items-center justify-center rounded-xl border border-border bg-background px-4 text-xs font-bold text-foreground shadow-sm transition hover:bg-muted active:scale-95">
                                            Deny
                                        </button>
                                    </div>
                                @elseif($res->status === 'pending' && !auth()->user()->isStaff() && $res->member_id === (auth()->user()->member->id ?? 0))
                                    <button type="button"
                                            @click="open(@js(route('reservations.cancel', $res)), @js('Cancel reservation?'), @js('This will remove your pending hold for ' . $res->book->title . '.'), @js('Cancel Reservation'), @js('danger'))"
                                            class="inline-flex min-h-10 items-center justify-center rounded-xl border border-red-200 dark:border-red-900/30 bg-red-50 dark:bg-red-900/20 px-3.5 text-xs font-bold text-red-700 dark:text-red-400 transition hover:bg-red-100 dark:hover:bg-red-900/40">
                                        Cancel
                                    </button>
                                @else
                                    <span class="text-muted-foreground/60">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-16 text-center">
                                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-slate-100 dark:bg-slate-800/80 text-slate-500 dark:text-slate-400 mb-4 shadow-sm">
                                    <x-icon name="calendar" class="h-8 w-8 opacity-75" />
                                </div>
                                <h3 class="text-base font-extrabold text-foreground">{{ $hasFilters ? 'No reservations found' : 'No reservations yet' }}</h3>
                                <p class="mt-1 text-xs text-muted-foreground max-w-sm mx-auto leading-relaxed">
                                    {{ $hasFilters ? 'Try a different status, date range, or search term.' : 'Borrow requests and hold queues will appear here.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $reservations->links() }}</div>

    <div x-show="openModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
        <div class="absolute inset-0 bg-slate-950/55" @click="close()"></div>
        <div class="relative w-full max-w-md rounded-2xl border border-border bg-white p-5 text-[#111827] shadow-2xl" x-transition.scale>
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full"
                      :class="tone === 'danger' ? 'bg-red-50 text-red-600' : 'bg-emerald-50 text-emerald-600'">
                    <x-icon name="calendar" class="h-5 w-5" />
                </span>
                <div>
                    <h2 class="text-base font-extrabold" x-text="title"></h2>
                    <p class="mt-1.5 text-sm leading-relaxed text-gray-600" x-text="message"></p>
                </div>
            </div>

            <form method="POST" :action="actionUrl" class="mt-6 flex justify-end gap-2.5">
                @csrf
                <button type="button" @click="close()" class="min-h-11 rounded-xl border border-gray-200 bg-white px-4 text-sm font-semibold text-gray-700 transition hover:bg-gray-50">
                    Keep
                </button>
                <button type="submit" class="min-h-11 rounded-xl px-4 text-sm font-bold text-white transition"
                        :class="tone === 'danger' ? 'bg-[#EF4444] hover:bg-[#DC2626]' : 'bg-[#22C55E] hover:bg-[#16A34A]'"
                        x-text="confirmLabel">
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function reservationConfirm() {
    return {
        openModal: false,
        actionUrl: '',
        title: '',
        message: '',
        confirmLabel: '',
        tone: 'success',
        open(actionUrl, title, message, confirmLabel, tone) {
            this.actionUrl = actionUrl;
            this.title = title;
            this.message = message;
            this.confirmLabel = confirmLabel;
            this.tone = tone;
            this.openModal = true;
        },
        close() {
            this.openModal = false;
        }
    };
}
</script>
@endsection
