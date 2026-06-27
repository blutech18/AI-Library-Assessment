@extends('layouts.app')
@section('title', 'Borrows')

@section('content')
<div x-data="borrowManager()">

    {{-- Header --}}
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div class="flex items-start gap-3">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-white">
                <x-icon name="borrows" class="h-6 w-6" />
            </span>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Borrow &amp; Return</h1>
                <p class="text-sm text-slate-500">Issue books to members and process returns with live fine calculation.</p>
            </div>
        </div>
        <div class="flex gap-3">
            <div class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-center shadow-sm">
                <p class="text-xs text-slate-500">Active</p>
                <p class="text-lg font-bold text-blue-600">{{ $counts['active'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-center shadow-sm">
                <p class="text-xs text-slate-500">Overdue</p>
                <p class="text-lg font-bold text-red-600">{{ $counts['overdue'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-center shadow-sm">
                <p class="text-xs text-slate-500">Returned</p>
                <p class="text-lg font-bold text-slate-700">{{ $counts['returned'] }}</p>
            </div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Issue form --}}
        <div class="lg:col-span-1">
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center gap-2 border-b border-slate-200 px-5 py-4">
                    <x-icon name="plus" class="h-4 w-4 text-slate-500" />
                    <h2 class="font-semibold text-slate-900">Issue a Book</h2>
                </div>
                <div class="p-5">
                    <div x-show="message" x-cloak class="mb-4 rounded-lg px-3 py-2 text-sm"
                         :class="error ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700'" x-text="message"></div>

                    <label class="block text-sm font-medium text-slate-700">Member</label>
                    <select x-model="memberId" class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                        <option value="">Select member</option>
                        @foreach($members as $m)
                            <option value="{{ $m->id }}">{{ $m->member_code }} — {{ $m->user->name }}</option>
                        @endforeach
                    </select>

                    <label class="mt-4 block text-sm font-medium text-slate-700">Book</label>
                    <select x-model="bookId" class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                        <option value="">Select available book</option>
                        @foreach($books as $b)
                            <option value="{{ $b->id }}">{{ $b->title }} ({{ $b->available_copies }} avail.)</option>
                        @endforeach
                    </select>

                    <button @click="issue" :disabled="busy"
                            class="mt-5 flex w-full items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:opacity-50">
                        <x-icon name="borrows" class="h-4 w-4" />
                        Issue Book (+14 days)
                    </button>
                    <p class="mt-2 text-center text-xs text-slate-400">Due date is automatically set 14 days out.</p>
                </div>
            </div>
        </div>

        {{-- Borrow list --}}
        <div class="lg:col-span-2">
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="font-semibold text-slate-900">All Borrows</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Book</th>
                                <th class="px-3 py-3">Member</th>
                                <th class="px-3 py-3">Due</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3">Fine</th>
                                <th class="px-5 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($borrows as $b)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-3 font-medium text-slate-800">{{ $b->book->title ?? '—' }}</td>
                                    <td class="px-3 py-3 text-slate-600">{{ $b->member->user->name ?? '—' }}</td>
                                    <td class="px-3 py-3 text-slate-600">{{ optional($b->due_date)->format('M j, Y') }}</td>
                                    <td class="px-3 py-3">
                                        @php
                                            $cls = $b->status === 'returned' ? 'bg-slate-100 text-slate-600'
                                                : ($b->status === 'overdue' ? 'bg-red-100 text-red-700' : 'bg-blue-100 text-blue-700');
                                        @endphp
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium capitalize {{ $cls }}">{{ $b->status }}</span>
                                    </td>
                                    <td class="px-3 py-3 {{ $b->fine_amount > 0 ? 'font-semibold text-red-600' : 'text-slate-500' }}">${{ number_format($b->fine_amount, 2) }}</td>
                                    <td class="px-5 py-3 text-right">
                                        @if($b->status !== 'returned')
                                            @php $payload = ['id' => $b->id, 'book' => $b->book->title ?? '—', 'member' => $b->member->user->name ?? '—', 'due' => optional($b->due_date)->format('M j, Y')]; @endphp
                                            <button @click="openReturn({{ \Illuminate\Support\Js::from($payload) }})"
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">
                                                <x-icon name="borrows" class="h-3.5 w-3.5" /> Return
                                            </button>
                                        @else
                                            <span class="text-xs text-slate-400">Completed</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-5 py-6 text-center text-slate-500">No borrow records yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-200 px-5 py-3">{{ $borrows->links() }}</div>
            </div>
        </div>
    </div>

    {{-- Return modal with live fine preview (AC-44 / AC-79) --}}
    <div x-show="returnOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
        <div class="absolute inset-0 bg-slate-900/60" @click="returnOpen = false"></div>
        <div class="relative w-full max-w-md rounded-xl bg-white p-6 shadow-xl" x-transition @keydown.escape.window="returnOpen = false">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                    <x-icon name="borrows" class="h-5 w-5" />
                </span>
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Return book</h3>
                    <p class="mt-0.5 text-sm text-slate-500">
                        <span class="font-medium text-slate-700" x-text="active.book"></span>
                        · <span x-text="active.member"></span>
                    </p>
                </div>
            </div>

            <div class="mt-5 space-y-4">
                <div class="flex items-center justify-between rounded-lg bg-slate-50 px-4 py-2.5 text-sm">
                    <span class="text-slate-500">Due date</span>
                    <span class="font-medium text-slate-800" x-text="active.due"></span>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Return date</label>
                    <input type="date" x-model="when" @change="previewFine()"
                           class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                </div>
                <div class="flex items-center justify-between rounded-lg border px-4 py-3"
                     :class="fine > 0 ? 'border-red-200 bg-red-50' : 'border-emerald-200 bg-emerald-50'">
                    <span class="text-sm font-medium" :class="fine > 0 ? 'text-red-700' : 'text-emerald-700'">Calculated fine</span>
                    <span class="text-lg font-bold" :class="fine > 0 ? 'text-red-700' : 'text-emerald-700'" x-text="'$' + fine.toFixed(2)"></span>
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-2">
                <button @click="returnOpen = false" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</button>
                <button @click="confirmReturn" :disabled="busy"
                        class="flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50">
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
        // AC-44 / AC-79: live fine preview without reload
        async previewFine() {
            const { data } = await api('/borrows/' + this.active.id + '/fine-preview?return_date=' + this.when);
            this.fine = data?.fine_amount ?? 0;
        },
        async confirmReturn() {
            this.busy = true;
            const { ok, data } = await api('/borrows/' + this.active.id + '/return', { method: 'PUT' });
            this.busy = false;
            if (ok) { location.reload(); }
            else { this.returnOpen = false; this.error = true; this.message = data?.message || 'Could not return book.'; }
        }
    };
}
</script>
@endsection
