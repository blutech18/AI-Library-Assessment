@extends('layouts.app')
@section('title', 'Borrows')

@section('content')
@php
    $isStaff = auth()->user()->isStaff();
@endphp
<div x-data="borrowManager()">

    {{-- Operational header --}}
    <div class="mb-6 library-card px-4 sm:px-6 py-5">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-6">
            <div class="flex items-start gap-3">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                    <x-icon name="borrows" class="h-6 w-6" />
                </span>
                <div>
                    <h1 class="text-xl font-extrabold tracking-tight text-foreground">{{ $isStaff ? 'Circulation' : 'Borrowing History' }}</h1>
                    <p class="text-sm text-muted-foreground mt-1">{{ $isStaff ? 'Issue books, process returns, and review active loans.' : 'Review your active loans and completed reading history.' }}</p>
                </div>
            </div>
        </div>
        
        {{-- Stats Row --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
            <!-- Card 1: Today (Blue) -->
            <div class="rounded-xl bg-[#234EF4] p-4 text-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md flex flex-col justify-between min-h-[90px]">
                <p class="text-[9px] font-bold uppercase tracking-wider text-white/80">Today</p>
                <p class="text-xl font-extrabold mt-1">{{ now()->format('M j, Y') }}</p>
            </div>
            <!-- Card 2: Borrowed (Purple) -->
            <div class="rounded-xl bg-[#8B3FD9] p-4 text-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md flex flex-col justify-between min-h-[90px]">
                <p class="text-[9px] font-bold uppercase tracking-wider text-white/80">Borrowed</p>
                <p class="text-xl font-extrabold mt-1">{{ $counts['active'] }}</p>
            </div>
            <!-- Card 3: Overdue (Orange) -->
            <div class="rounded-xl bg-[#F5A623] p-4 text-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md flex flex-col justify-between min-h-[90px]">
                <p class="text-[9px] font-bold uppercase tracking-wider text-white/80">Overdue</p>
                <p class="text-xl font-extrabold mt-1">{{ $counts['overdue'] }}</p>
            </div>
            <!-- Card 4: Returned (Pink/Red) -->
            <div class="rounded-xl bg-[#D1437A] p-4 text-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md flex flex-col justify-between min-h-[90px]">
                <p class="text-[9px] font-bold uppercase tracking-wider text-white/80">Returned</p>
                <p class="text-xl font-extrabold mt-1">{{ $counts['returned'] }}</p>
            </div>
        </div>
    </div>

    <div class="grid gap-6 {{ $isStaff ? 'lg:grid-cols-3' : 'grid-cols-1' }}">
        @if($isStaff)
            {{-- Issue form --}}
            <div class="lg:col-span-1 min-w-0">
                <div class="rounded-2xl border border-border bg-card text-card-foreground shadow-sm overflow-hidden">
                    <div class="flex items-center gap-2 border-b border-border px-5 py-4 bg-muted">
                        <x-icon name="plus" class="h-4 w-4 text-primary" />
                        <h2 class="font-bold text-foreground text-sm">Issue Book</h2>
                    </div>
                    <div class="p-5">
                        <div x-show="message" x-cloak class="mb-4 rounded-xl px-3 py-2.5 text-sm font-semibold"
                             :class="error ? 'bg-destructive/10 text-destructive' : 'bg-success/10 text-success'" x-text="message"></div>

                        <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Member</label>
                        <select id="member-select" x-model="memberId" class="mt-1.5 block w-full rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm text-foreground shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring">
                            <option value="">Select member</option>
                            @foreach($members as $m)
                                <option value="{{ $m->id }}">{{ $m->member_code }} — {{ $m->user->name }}</option>
                            @endforeach
                        </select>

                        <label class="mt-4 block text-xs font-bold text-muted-foreground uppercase tracking-wider">Book</label>
                        <select x-model="bookId" class="mt-1.5 block w-full rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm text-foreground shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring">
                            <option value="">Select available book</option>
                            @foreach($books as $b)
                                <option value="{{ $b->id }}">{{ $b->title }} ({{ $b->available_copies }} avail.)</option>
                            @endforeach
                        </select>

                        <button @click="issue" :disabled="busy"
                                class="mt-5 flex w-full items-center justify-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground transition hover:bg-primary/90 shadow-sm disabled:opacity-50">
                            <x-icon name="borrows" class="h-4 w-4" />
                            Issue Book (+14 days)
                        </button>
                        <p class="mt-2.5 text-center text-xs text-muted-foreground font-sans">Due date is automatically set 14 days out.</p>
                    </div>
                </div>
            </div>
        @endif

        {{-- Borrow list --}}
        <div class="{{ $isStaff ? 'lg:col-span-2' : 'col-span-1' }} min-w-0">
            <div class="overflow-hidden rounded-2xl border border-border bg-card text-card-foreground shadow-sm">
                <div class="border-b border-border px-5 py-4 bg-muted">
                    <h2 class="font-bold text-foreground text-sm">{{ $isStaff ? 'Borrowed Books' : 'Borrowing History' }}</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-muted text-left text-xs font-bold uppercase tracking-wider text-muted-foreground border-b border-border">
                            <tr>
                                <th class="px-5 py-3.5">Book</th>
                                @if($isStaff)
                                    <th class="px-3 py-3.5">Member</th>
                                @endif
                                <th class="px-3 py-3.5">Due</th>
                                <th class="px-3 py-3.5">Status</th>
                                <th class="px-3 py-3.5">Fine</th>
                                @if($isStaff)
                                    <th class="px-5 py-3.5 text-right">Action</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @forelse($borrows as $b)
                                @php
                                    $displayStatus = $b->display_status;
                                    $displayFine = $b->live_fine_amount;
                                    $lateReferenceDate = $b->returned_at ?? now();
                                @endphp
                                <tr class="hover:bg-muted/50 transition">
                                    <td class="px-5 py-4 font-semibold text-foreground max-w-[200px] truncate">
                                        <a href="{{ route('books.show', $b->book) }}" class="hover:text-primary transition-colors">
                                            {{ $b->book->title ?? '—' }}
                                        </a>
                                    </td>
                                    @if($isStaff)
                                        <td class="px-3 py-4 text-foreground/80">{{ $b->member->user->name ?? '—' }}</td>
                                    @endif
                                    <td class="px-3 py-4 text-foreground/80 font-mono text-xs">
                                        {{ optional($b->due_date)->format('M j, Y') }}
                                        @if($displayStatus === 'overdue' && $b->due_date)
                                            <span class="block text-[10px] font-bold text-destructive">{{ $b->due_date->copy()->startOfDay()->diffInDays($lateReferenceDate->copy()->startOfDay()) }}d late</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-4">
                                        @php
                                            $cls = $displayStatus === 'returned' ? 'bg-muted text-foreground/85 border border-border'
                                                : ($displayStatus === 'overdue' ? 'bg-destructive/10 text-destructive font-bold' : 'bg-primary/10 text-primary font-bold');
                                        @endphp
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider {{ $cls }}">{{ $displayStatus }}</span>
                                    </td>
                                    <td class="px-3 py-4 {{ $displayFine > 0 ? 'font-bold text-destructive' : 'text-muted-foreground' }}">${{ number_format($displayFine, 2) }}</td>
                                    @if($isStaff)
                                        <td class="px-5 py-4 text-right">
                                            @if($b->status !== 'returned')
                                                @php $payload = ['id' => $b->id, 'book' => $b->book->title ?? '—', 'member' => $b->member->user->name ?? '—', 'due' => optional($b->due_date)->format('M j, Y')]; @endphp
                                                <button @click="openReturn({{ \Illuminate\Support\Js::from($payload) }})"
                                                    class="inline-flex items-center gap-1.5 rounded-xl bg-success px-3.5 py-1.5 text-xs font-semibold text-success-foreground hover:bg-success/90 transition shadow-sm">
                                                    <x-icon name="borrows" class="h-3.5 w-3.5" /> Return
                                                </button>
                                            @else
                                                <span class="text-xs text-muted-foreground font-medium">Completed</span>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $isStaff ? 6 : 4 }}" class="px-5 py-16 text-center">
                                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-slate-100 dark:bg-slate-800/80 text-slate-500 dark:text-slate-400 mb-4 shadow-sm">
                                            <x-icon name="borrows" class="h-8 w-8 opacity-75" />
                                        </div>
                                        <h3 class="text-base font-extrabold text-foreground">No borrow records yet</h3>
                                        <p class="mt-1 text-xs text-muted-foreground max-w-sm mx-auto leading-relaxed">Active loans and historical borrow transactions will appear here.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-border px-5 py-3 bg-muted">{{ $borrows->links() }}</div>
            </div>
        </div>
    </div>

    @if($isStaff)
        {{-- Return modal with live fine preview (AC-44 / AC-79) --}}
        <div x-show="returnOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="returnOpen = false"></div>
            <div class="relative w-full max-w-md rounded-2xl bg-card text-card-foreground shadow-2xl border border-border overflow-hidden" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" @keydown.escape.window="returnOpen = false">
                <div class="bg-gradient-to-r from-emerald-500/10 to-emerald-600/5 px-6 py-5 border-b border-border">
                    <div class="flex items-start gap-4">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 shadow-sm">
                            <x-icon name="borrows" class="h-5 w-5" />
                        </span>
                        <div>
                            <h3 class="text-base font-bold text-foreground">Return book</h3>
                            <p class="mt-1 text-sm text-muted-foreground">
                                <span class="font-semibold text-foreground/90" x-text="active.book"></span>
                                <span class="mx-1 text-muted-foreground/40">&middot;</span>
                                <span x-text="active.member"></span>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="p-6 space-y-4">
                    <div class="flex items-center justify-between rounded-xl border border-blue-200/70 bg-gradient-to-r from-blue-50 to-blue-50/50 px-4 py-3 text-sm dark:border-blue-900/50 dark:from-blue-950/30 dark:to-blue-950/10">
                        <span class="text-blue-700 dark:text-blue-300 font-semibold flex items-center gap-2">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            Date Today
                        </span>
                        <span class="font-bold text-blue-900 dark:text-blue-100">{{ now()->format('M j, Y') }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-xl bg-muted/50 px-4 py-3 text-sm">
                        <span class="text-muted-foreground font-medium">Due date</span>
                        <span class="font-bold text-foreground" x-text="active.due"></span>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-1.5">Return date</label>
                        <input type="date" x-model="when" @change="previewFine()"
                               class="block w-full rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm text-foreground shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring">
                    </div>
                    <div class="flex items-center justify-between rounded-xl border px-4 py-3.5"
                         :class="fine > 0 ? 'border-destructive/20 bg-destructive/10 text-destructive' : 'border-success/20 bg-success/10 text-success'">
                         <span class="text-sm font-semibold flex items-center gap-1.5">
                             <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                 <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                             </svg>
                             Calculated fine
                         </span>
                         <span class="text-lg font-bold" x-text="'$' + fine.toFixed(2)"></span>
                    </div>
                </div>

                <div class="px-6 py-4 bg-muted/30 border-t border-border flex justify-end gap-2.5">
                    <button @click="returnOpen = false" class="rounded-xl border border-border bg-card px-4 py-2.5 text-sm font-semibold text-foreground/85 hover:bg-accent transition">Cancel</button>
                    <button @click="confirmReturn" :disabled="busy"
                            class="inline-flex items-center gap-2 rounded-xl bg-success hover:bg-success/90 px-4 py-2.5 text-sm font-semibold text-success-foreground shadow-sm hover:shadow-md transition-all duration-200 disabled:opacity-50">
                        <x-icon name="spinner" x-show="busy" x-cloak class="h-4 w-4 animate-spin" />
                        Confirm return
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

<script>
function borrowManager() {
    return {
        memberId: '', bookId: '', message: '', error: false, busy: false,
        returnOpen: false, active: { id: null, book: '', member: '', due: '' },
        when: new Date().toISOString().slice(0, 10), fine: 0,

        async issue() {
            if (!this.memberId || !this.bookId) { this.error = true; this.message = 'Select a member and a book.'; return; }
            this.busy = true;
            const { ok, data } = await api('/borrows', { method: 'POST', body: { member_id: this.memberId, book_id: this.bookId } });
            this.busy = false;
            this.error = !ok;
            this.message = ok ? 'Book issued successfully.' : (data?.message || 'Could not issue book.');
            if (ok) setTimeout(() => location.reload(), 700);
        },

        openReturn(borrow) {
            this.active = borrow;
            this.when = new Date().toISOString().slice(0, 10);
            this.fine = 0;
            this.returnOpen = true;
            this.previewFine();
        },
        async previewFine() {
            const { data } = await api('/borrows/' + this.active.id + '/fine-preview?return_date=' + this.when);
            this.fine = data?.fine_amount ?? 0;
        },
        async confirmReturn() {
            this.busy = true;
            const { ok, data } = await api('/borrows/' + this.active.id + '/return', {
                method: 'PUT',
                body: { return_date: this.when }
            });
            this.busy = false;
            if (ok) { location.reload(); }
            else { this.returnOpen = false; this.error = true; this.message = data?.message || 'Could not return book.'; }
        }
    };
}
</script>
@endsection
