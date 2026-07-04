@extends('layouts.app')
@section('title', 'Borrows')

@section('content')
<div x-data="borrowManager()">

    {{-- Enhanced Header with Gradient --}}
    <div class="mb-6 -mx-4 sm:-mx-6 -mt-4 px-4 sm:px-6 py-8 rounded-b-2xl" style="background: linear-gradient(145deg, hsl(228,100%,59%) 0%, hsl(228,80%,42%) 45%, hsl(228,72%,22%) 100%);">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-6">
            <div class="flex items-start gap-3">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/20 text-white">
                    <x-icon name="borrows" class="h-6 w-6" />
                </span>
                <div>
                    <h1 class="text-3xl font-bold tracking-tight text-white">Borrow &amp; Return</h1>
                    <p class="text-sm text-white/80 mt-1">Issue books to members and process returns with live fine calculation.</p>
                </div>
            </div>
        </div>
        
        {{-- Stats Row --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="rounded-xl bg-white/10 backdrop-blur-sm px-4 py-3 border border-white/20">
                <p class="text-[10px] font-bold text-white/70 uppercase tracking-wider">Date Today</p>
                <p class="text-lg font-bold text-white mt-0.5">{{ now()->format('M j, Y') }}</p>
            </div>
            <div class="rounded-xl bg-white/10 backdrop-blur-sm px-4 py-3 border border-white/20">
                <p class="text-[10px] font-bold text-white/70 uppercase tracking-wider">Active</p>
                <p class="text-lg font-bold text-white mt-0.5">{{ $counts['active'] }}</p>
            </div>
            <div class="rounded-xl bg-red-500/20 backdrop-blur-sm px-4 py-3 border border-red-400/30">
                <p class="text-[10px] font-bold text-red-200 uppercase tracking-wider">Overdue</p>
                <p class="text-lg font-bold text-red-100 mt-0.5">{{ $counts['overdue'] }}</p>
            </div>
            <div class="rounded-xl border border-border bg-card text-card-foreground px-4 py-2.5 text-center shadow-sm">
                <p class="text-[10px] font-bold text-muted-foreground uppercase tracking-wider">Returned</p>
                <p class="text-lg font-bold text-slate-700 dark:text-slate-300 mt-0.5">{{ $counts['returned'] }}</p>
            </div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Issue form --}}
        <div class="lg:col-span-1">
            <div class="rounded-2xl border border-border bg-card text-card-foreground shadow-sm overflow-hidden">
                <div class="flex items-center gap-2 border-b border-border px-5 py-4" style="background: linear-gradient(145deg, hsl(228,100%,59%) 0%, hsl(228,80%,42%) 45%, hsl(228,72%,22%) 100%);">
                    <x-icon name="plus" class="h-4 w-4 text-white" />
                    <h2 class="font-bold text-white text-sm">Issue a Book</h2>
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

        {{-- Borrow list --}}
        <div class="lg:col-span-2">
            <div class="overflow-hidden rounded-2xl border border-border bg-card text-card-foreground shadow-sm">
                <div class="border-b border-border px-5 py-4" style="background: linear-gradient(145deg, hsl(228,100%,59%) 0%, hsl(228,80%,42%) 45%, hsl(228,72%,22%) 100%);">
                    <h2 class="font-bold text-white text-sm">All Borrows</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-muted text-left text-xs font-bold uppercase tracking-wider text-muted-foreground border-b border-border">
                            <tr>
                                <th class="px-5 py-3.5">Book</th>
                                <th class="px-3 py-3.5">Member</th>
                                <th class="px-3 py-3.5">Due</th>
                                <th class="px-3 py-3.5">Status</th>
                                <th class="px-3 py-3.5">Fine</th>
                                <th class="px-5 py-3.5 text-right">Action</th>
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
                                    <td class="px-5 py-4 font-semibold text-foreground max-w-[200px] truncate">{{ $b->book->title ?? '—' }}</td>
                                    <td class="px-3 py-4 text-foreground/80">{{ $b->member->user->name ?? '—' }}</td>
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
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-5 py-6 text-center text-muted-foreground">No borrow records yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-border px-5 py-3 bg-muted">{{ $borrows->links() }}</div>
            </div>
        </div>
    </div>

    {{-- Return modal with live fine preview (AC-44 / AC-79) --}}
    <div x-show="returnOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
        <div class="absolute inset-0 bg-slate-900/60" @click="returnOpen = false"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-card text-card-foreground p-6 shadow-xl border border-border" x-transition @keydown.escape.window="returnOpen = false">
            <div class="flex items-start gap-4">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600">
                    <x-icon name="borrows" class="h-5 w-5" />
                </span>
                <div>
                    <h3 class="text-base font-bold text-foreground">Return book</h3>
                    <p class="mt-1 text-sm text-muted-foreground">
                        <span class="font-semibold text-foreground/90" x-text="active.book"></span>
                        · <span x-text="active.member"></span>
                    </p>
                </div>
            </div>

            <div class="mt-5 space-y-4">
                <div class="flex items-center justify-between rounded-xl border border-blue-200/70 bg-blue-50 px-4 py-2.5 text-sm dark:border-blue-900/50 dark:bg-blue-950/30">
                    <span class="text-blue-700 dark:text-blue-300 font-semibold">Date Today</span>
                    <span class="font-bold text-blue-900 dark:text-blue-100">{{ now()->format('M j, Y') }}</span>
                </div>
                <div class="flex items-center justify-between rounded-xl bg-muted px-4 py-2.5 text-sm">
                    <span class="text-muted-foreground font-medium">Due date</span>
                    <span class="font-bold text-foreground" x-text="active.due"></span>
                </div>
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Return date</label>
                    <input type="date" x-model="when" @change="previewFine()"
                           class="mt-1.5 block w-full rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm text-foreground shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring">
                </div>
                <div class="flex items-center justify-between rounded-xl border px-4 py-3"
                     :class="fine > 0 ? 'border-destructive/20 bg-destructive/10 text-destructive' : 'border-success/20 bg-success/10 text-success'">
                     <span class="text-sm font-semibold">Calculated fine</span>
                     <span class="text-lg font-bold" x-text="'$' + fine.toFixed(2)"></span>
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-2.5">
                <button @click="returnOpen = false" class="rounded-xl border border-border bg-background px-4 py-2.5 text-sm font-semibold text-foreground/85 hover:bg-muted transition">Cancel</button>
                <button @click="confirmReturn" :disabled="busy"
                        class="flex items-center gap-2 rounded-xl bg-success px-4 py-2.5 text-sm font-semibold text-success-foreground hover:bg-success/90 transition shadow-sm disabled:opacity-50">
                    <x-icon name="spinner" x-show="busy" x-cloak class="h-4 w-4 animate-spin" />
                    Confirm return
                </button>
            </div>
        </div>
    </div>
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
