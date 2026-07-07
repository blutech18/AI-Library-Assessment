@extends('layouts.app')
@section('title', 'Borrows')

@section('content')
@php
    $isStaff = auth()->user()->isStaff();
    $queue ??= $isStaff ? 'borrow' : 'history';
    $isReturnQueue = $isStaff && $queue === 'return';
    $pageTitle = $isStaff ? ($isReturnQueue ? 'Return Queue' : 'Borrow Queue') : 'Borrowing History';
    $pageSubtitle = $isStaff
        ? ($isReturnQueue ? 'Process active and overdue book returns.' : 'Issue books and review recent borrow transactions.')
        : 'Review your active loans and completed reading history.';
    $listTitle = $isStaff ? ($isReturnQueue ? 'Books Awaiting Return' : 'Borrow Transactions') : 'Borrowing History';
@endphp
<div x-data="borrowManager()">

    {{-- Operational header --}}
    <div class="mb-6 rounded-3xl border border-border bg-card/60 backdrop-blur-xl text-card-foreground shadow-sm px-5 sm:px-8 py-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
            <div class="flex items-center gap-4">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-primary/20 to-primary/5 text-primary ring-1 ring-inset ring-primary/20 shadow-inner">
                    <x-icon name="borrows" class="h-7 w-7" />
                </div>
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-foreground">{{ $pageTitle }}</h1>
                    <p class="text-sm text-muted-foreground mt-1 font-medium">{{ $pageSubtitle }}</p>
                </div>
            </div>
        </div>
        
        {{-- Stats Row --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <!-- Card 1: Today (Blue) -->
            <div class="relative overflow-hidden rounded-2xl border border-blue-500/20 bg-gradient-to-br from-blue-500 to-indigo-600 p-5 text-white shadow-lg shadow-blue-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-blue-500/30 flex flex-col justify-between min-h-[110px] group">
                <div class="relative z-10">
                    <p class="text-[10px] font-extrabold uppercase tracking-widest text-white/80">Today</p>
                    <p class="text-2xl font-black tracking-tight mt-1">{{ now()->format('M j, Y') }}</p>
                </div>
            </div>
            <!-- Card 2: Borrowed (Purple) -->
            <div class="relative overflow-hidden rounded-2xl border border-purple-500/20 bg-gradient-to-br from-purple-500 to-fuchsia-600 p-5 text-white shadow-lg shadow-purple-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-purple-500/30 flex flex-col justify-between min-h-[110px] group">
                <div class="relative z-10">
                    <p class="text-[10px] font-extrabold uppercase tracking-widest text-white/80">Borrowed</p>
                    <p class="text-2xl font-black tracking-tight mt-1">{{ $counts['active'] }}</p>
                </div>
            </div>
            <!-- Card 3: Overdue (Orange) -->
            <div class="relative overflow-hidden rounded-2xl border border-amber-500/20 bg-gradient-to-br from-amber-500 to-orange-600 p-5 text-white shadow-lg shadow-amber-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-amber-500/30 flex flex-col justify-between min-h-[110px] group">
                <div class="relative z-10">
                    <p class="text-[10px] font-extrabold uppercase tracking-widest text-white/80">Overdue</p>
                    <p class="text-2xl font-black tracking-tight mt-1">{{ $counts['overdue'] }}</p>
                </div>
            </div>
            <!-- Card 4: Returned (Pink/Red) -->
            <div class="relative overflow-hidden rounded-2xl border border-rose-500/20 bg-gradient-to-br from-rose-500 to-pink-600 p-5 text-white shadow-lg shadow-rose-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-rose-500/30 flex flex-col justify-between min-h-[110px] group">
                <div class="relative z-10">
                    <p class="text-[10px] font-extrabold uppercase tracking-widest text-white/80">Returned</p>
                    <p class="text-2xl font-black tracking-tight mt-1">{{ $counts['returned'] }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="grid gap-6 {{ $isStaff && ! $isReturnQueue ? 'lg:grid-cols-3' : 'grid-cols-1' }}">
        @if($isStaff && ! $isReturnQueue)
            {{-- Issue form --}}
            <div class="lg:col-span-1 min-w-0">
                <div class="rounded-3xl border border-border bg-card/80 backdrop-blur-md text-card-foreground shadow-sm overflow-hidden flex flex-col h-full relative">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-primary to-indigo-500"></div>
                    <div class="p-6">
                        <div class="flex items-center gap-3 mb-6">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                                <x-icon name="plus" class="h-5 w-5" />
                            </span>
                            <h2 class="text-lg font-extrabold tracking-tight text-foreground">Issue Book</h2>
                        </div>
                        
                        <div x-show="message" x-cloak class="mb-5 rounded-2xl px-4 py-3 text-sm font-semibold border"
                             :class="error ? 'border-destructive/20 bg-destructive/10 text-destructive' : 'border-success/20 bg-success/10 text-success'" x-text="message"></div>

                        <div class="space-y-5">
                            <div>
                                <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">Member</label>
                                <select id="member-select" x-model="memberId" class="block w-full rounded-2xl border border-input bg-background dark:bg-slate-900 px-4 py-3 text-sm font-medium text-foreground shadow-sm transition-all hover:bg-background focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                                    <option value="">Select member...</option>
                                    @foreach($members as $m)
                                        <option value="{{ $m->id }}">{{ $m->member_code }} — {{ $m->user->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">Book</label>
                                <select x-model="bookId" class="block w-full rounded-2xl border border-input bg-background dark:bg-slate-900 px-4 py-3 text-sm font-medium text-foreground shadow-sm transition-all hover:bg-background focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                                    <option value="">Select available book...</option>
                                    @foreach($books as $b)
                                        <option value="{{ $b->id }}">{{ $b->title }} ({{ $b->available_copies }} avail.)</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        
                        <div class="mt-8 flex-1 flex flex-col justify-end">
                            <button @click="issue" :disabled="busy"
                                    class="group flex w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-r from-primary to-indigo-600 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-primary/30 transition-all duration-300 hover:scale-[1.02] hover:shadow-primary/40 disabled:opacity-50 disabled:hover:scale-100">
                                <x-icon name="borrows" class="h-4.5 w-4.5 transition-transform group-hover:-rotate-12" />
                                Issue Book (+14 days)
                            </button>
                            <p class="mt-3 text-center text-xs text-muted-foreground font-medium">Due date is automatically set 14 days out.</p>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Borrow list --}}
        <div class="{{ $isStaff && ! $isReturnQueue ? 'lg:col-span-2' : 'col-span-1' }} min-w-0">
            <div class="overflow-hidden rounded-3xl border border-border bg-card/80 backdrop-blur-md text-card-foreground shadow-sm flex flex-col h-full">
                <div class="flex items-center justify-between border-b border-border/50 px-6 py-5 bg-muted/20">
                    <h2 class="text-lg font-extrabold tracking-tight text-foreground">{{ $listTitle }}</h2>
                </div>
                <div class="overflow-x-auto flex-1">
                    <table class="w-full text-sm">
                        <thead class="border-b border-border bg-muted text-left text-[11px] font-bold uppercase tracking-[0.06em] text-muted-foreground">
                            <tr>
                                <th class="px-5 py-3.5">Book Details</th>
                                @if($isStaff)
                                    <th class="px-5 py-3.5 min-w-[200px]">Member Profile</th>
                                @endif
                                <th class="px-5 py-3.5">Due Date</th>
                                <th class="px-5 py-3.5">Status</th>
                                <th class="px-5 py-3.5 text-right">Fine</th>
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
                                <tr class="transition hover:bg-muted/45 align-middle group">
                                    <td class="px-5 py-4 max-w-[240px]">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-12 w-9 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-border bg-muted text-muted-foreground">
                                                @include('partials.book-cover', [
                                                    'cover_image' => $b->book->cover_image,
                                                    'title' => $b->book->title,
                                                    'genre' => $b->book->genre,
                                                    'imgClass' => 'h-12 w-full object-cover'
                                                ])
                                            </div>
                                            <div class="min-w-0">
                                                <a href="{{ route('books.show', $b->book) }}" class="block max-w-[240px] truncate font-bold text-foreground transition hover:text-primary hover:underline">{{ $b->book->title }}</a>
                                                <div class="mt-0.5 text-xs font-medium text-muted-foreground">{{ $b->book->author }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    @if($isStaff)
                                        <td class="px-5 py-4">
                                            @if($b->member)
                                                <div class="flex items-center gap-3">
                                                    <!-- Circular Avatar -->
                                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-primary/20 bg-gradient-to-br from-blue-50 to-indigo-100 text-xs font-extrabold uppercase text-primary shadow-sm ring-2 ring-white dark:border-white/15 dark:from-[#234EF4] dark:to-[#4F6BFF] dark:text-white dark:ring-white/10">
                                                        {{ \Illuminate\Support\Str::of($b->member->user->name)->explode(' ')->map(fn($p) => mb_substr($p,0,1))->take(2)->implode('') }}
                                                    </span>
                                                    <div class="text-left min-w-0">
                                                        <a href="{{ route('members.show', $b->member) }}" class="block text-sm font-semibold text-foreground hover:text-primary transition leading-none truncate">{{ $b->member->user->name }}</a>
                                                        <span class="block text-[11px] text-muted-foreground font-medium mt-1 truncate leading-none">{{ $b->member->user->email }}</span>
                                                    </div>
                                                </div>
                                            @else
                                                <span class="text-muted-foreground">—</span>
                                            @endif
                                        </td>
                                    @endif
                                    <td class="px-5 py-4 font-mono text-xs text-foreground/80">
                                        {{ optional($b->due_date)->format('M j, Y') }}
                                    </td>
                                    <td class="px-5 py-4">
                                        @php
                                            $cls = $displayStatus === 'returned' 
                                                ? 'bg-muted text-muted-foreground'
                                                : ($displayStatus === 'overdue' 
                                                    ? 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400' 
                                                    : 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400');
                                        @endphp
                                        <span class="library-chip {{ $cls }}">{{ ucfirst($displayStatus) }}</span>
                                        @if($displayStatus === 'overdue' && $b->due_date)
                                            <div class="mt-1 text-[11px] font-bold text-[#DC2626]">
                                                {{ $b->due_date->copy()->startOfDay()->diffInDays($lateReferenceDate->copy()->startOfDay()) }}d late
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-right">
                                        <span class="font-bold {{ $displayFine > 0 ? 'text-foreground' : 'text-muted-foreground' }}">${{ number_format($displayFine, 2) }}</span>
                                    </td>
                                    @if($isStaff)
                                        <td class="px-5 py-4 text-right">
                                            @if($b->status !== 'returned')
                                                @php $payload = ['id' => $b->id, 'book' => $b->book->title ?? '—', 'member' => $b->member->user->name ?? '—', 'due' => optional($b->due_date)->format('M j, Y')]; @endphp
                                                <button @click="openReturn({{ \Illuminate\Support\Js::from($payload) }})"
                                                    class="inline-flex min-h-10 items-center justify-center rounded-xl bg-primary px-4 text-xs font-bold text-primary-foreground shadow-sm shadow-primary/20 transition hover:opacity-90 active:scale-95">
                                                    Return
                                                </button>
                                            @else
                                                <span class="text-muted-foreground/60">-</span>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $isStaff ? 6 : 4 }}" class="px-5 py-20 text-center">
                                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-muted/50 text-muted-foreground mb-4 ring-1 ring-inset ring-border/50">
                                            <x-icon name="borrows" class="h-8 w-8 opacity-50" />
                                        </div>
                                        <h3 class="text-lg font-extrabold text-foreground">{{ $isReturnQueue ? 'No returns waiting' : 'No borrow records yet' }}</h3>
                                        <p class="mt-1.5 text-sm text-muted-foreground max-w-sm mx-auto leading-relaxed">{{ $isReturnQueue ? 'Active and overdue loans ready for return processing will appear here.' : 'Active loans and historical borrow transactions will appear here.' }}</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-border bg-muted/10 px-5 py-4">{{ $borrows->links() }}</div>
            </div>
        </div>
    </div>

    @if($isStaff)
        {{-- Return modal with live fine preview (AC-44 / AC-79) --}}
        <div x-show="returnOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="returnOpen = false"></div>
            <div class="relative w-full max-w-md rounded-[2rem] bg-card text-card-foreground p-7 shadow-2xl border border-border" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-8 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 scale-100" x-transition:leave-end="opacity-0 translate-y-4 scale-95" @keydown.escape.window="returnOpen = false">
                <div class="flex items-center gap-4 mb-6 pb-5 border-b border-border/50">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-400 to-emerald-600 text-white shadow-lg shadow-emerald-500/30">
                        <x-icon name="borrows" class="h-6 w-6" />
                    </div>
                    <div>
                        <h3 class="text-lg font-black tracking-tight text-foreground">Return Book</h3>
                        <p class="text-xs font-bold uppercase tracking-wider text-muted-foreground mt-0.5">Process Transaction</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="rounded-2xl bg-muted/40 p-4 border border-border/50">
                        <p class="text-sm font-semibold text-foreground" x-text="active.book"></p>
                        <p class="text-xs font-medium text-muted-foreground mt-1">Borrowed by <span class="font-bold text-foreground/80" x-text="active.member"></span></p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-2xl bg-blue-50/50 dark:bg-blue-900/10 border border-blue-100 dark:border-blue-900/30 p-3.5">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Date Today</span>
                            <span class="block mt-1 font-bold text-blue-950 dark:text-blue-100">{{ now()->format('M j, Y') }}</span>
                        </div>
                        <div class="rounded-2xl bg-muted/40 border border-border/50 p-3.5">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Due Date</span>
                            <span class="block mt-1 font-bold text-foreground" x-text="active.due"></span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-muted-foreground mb-2 px-1">Return Date</label>
                        <input type="date" x-model="when" @change="previewFine()"
                               class="block w-full rounded-2xl border border-input bg-background dark:bg-slate-900 px-4 py-3 text-sm font-medium text-foreground shadow-sm transition-all hover:bg-background focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    </div>

                    <div class="mt-4 flex items-center justify-between rounded-2xl border p-4 transition-colors"
                         :class="fine > 0 ? 'border-destructive/20 bg-destructive/10 text-destructive' : 'border-success/20 bg-success/10 text-success'">
                         <div class="flex items-center gap-2">
                             <x-icon name="alert-circle" x-show="fine > 0" class="h-4.5 w-4.5" />
                             <x-icon name="check-circle" x-show="fine === 0" class="h-4.5 w-4.5" />
                             <span class="text-sm font-bold tracking-tight">Calculated Fine</span>
                         </div>
                         <span class="text-xl font-black" x-text="fine > 0 ? '$' + fine.toFixed(2) : 'None'"></span>
                    </div>
                </div>

                <div class="mt-8 flex justify-end gap-3">
                    <button @click="returnOpen = false" class="rounded-2xl border border-border bg-background px-5 py-3 text-sm font-bold text-foreground hover:bg-muted transition-colors">Cancel</button>
                    <button @click="confirmReturn" :disabled="busy"
                            class="flex items-center gap-2 rounded-2xl bg-gradient-to-r from-emerald-500 to-emerald-600 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-emerald-500/20 hover:scale-[1.02] hover:shadow-emerald-500/30 transition-all disabled:opacity-50 disabled:hover:scale-100">
                        <x-icon name="spinner" x-show="busy" x-cloak class="h-4.5 w-4.5 animate-spin" />
                        <span x-show="!busy">Confirm Return</span>
                        <span x-show="busy">Processing...</span>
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
