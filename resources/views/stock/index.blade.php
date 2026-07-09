@extends('layouts.app')
@section('title', 'Stock — '.$book->title)

@section('content')
<div x-data="stockManager({{ $book->id }})">
    <div class="mb-4">
        <a href="{{ route('books.show', $book) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-muted-foreground hover:text-[#2f54eb] transition">
            &larr; Back to book details
        </a>
    </div>
    
    <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-foreground dark:text-slate-100">Stock Management</h1>
            <p class="text-sm text-muted-foreground mt-0.5"><span class="font-bold text-slate-700 dark:text-slate-350">{{ $book->title }}</span> &bull; <span class="font-mono">{{ $book->available_copies }}/{{ $book->total_copies }} available</span></p>
        </div>
    </div>

    <div class="mt-6 grid gap-6 md:grid-cols-3">
        {{-- Add Upcoming Stock --}}
        <div class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm transition duration-250 md:col-span-1 min-w-0">
            <h2 class="mb-4 text-base font-bold text-foreground dark:text-slate-200 tracking-tight">Add Upcoming Stock</h2>
            <div x-show="message" x-cloak class="mb-4 rounded-xl px-3 py-2.5 text-sm font-semibold" :class="error ? 'bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-400' : 'bg-emerald-50 text-emerald-700'" x-text="message"></div>
            @php $field = 'mt-1.5 block w-full rounded-xl border border-input bg-background text-foreground placeholder:text-muted-foreground/60 px-3.5 py-2.5 text-sm text-slate-900 dark:text-slate-100 placeholder:text-muted-foreground dark:placeholder:text-muted-foreground shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring'; @endphp
            <div>
                <label class="block text-xs font-bold text-slate-550 dark:text-muted-foreground uppercase tracking-wider">Quantity</label>
                <input type="number" min="1" x-model.number="qty" class="{{ $field }}">
            </div>
            <div class="mt-4">
                <label class="block text-xs font-bold text-slate-550 dark:text-muted-foreground uppercase tracking-wider">Expected Date</label>
                <input type="date" x-model="expected" class="{{ $field }}">
            </div>
            <div class="mt-4">
                <label class="block text-xs font-bold text-slate-550 dark:text-muted-foreground uppercase tracking-wider">Notes</label>
                <textarea x-model="notes" rows="2" class="{{ $field }}"></textarea>
            </div>
            <button @click="addStock" class="mt-5 w-full rounded-xl bg-primary text-primary-foreground px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-500/10 transition hover:opacity-90">Log stock entry</button>
        </div>

        {{-- Stock History --}}
        <div class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm md:col-span-2 transition duration-250 min-w-0">
            <h2 class="mb-4 text-base font-bold text-foreground dark:text-slate-200 tracking-tight">Stock History</h2>
            <div class="overflow-x-auto">
                <table class="library-data-table w-full text-sm">
                    <thead class="bg-muted text-muted-foreground text-left text-xs font-bold uppercase tracking-wider text-muted-foreground border-b border-border">
                        <tr>
                            <th class="px-4 py-3.5">Quantity</th>
                            <th class="px-4 py-3.5">Expected</th>
                            <th class="px-4 py-3.5">Received</th>
                            <th class="px-4 py-3.5">Status</th>
                            <th class="px-4 py-3.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border dark:divide-slate-750">
                        <template x-for="s in stocks" :key="s.id">
                            <tr class="hover:bg-slate-55 dark:hover:bg-slate-700/20 transition">
                                <td class="px-4 py-4 font-bold text-foreground dark:text-slate-200" x-text="s.quantity"></td>
                                <td class="px-4 py-4 font-mono text-xs text-foreground/80 dark:text-slate-450" x-text="s.expected_date || '—'"></td>
                                <td class="px-4 py-4 font-mono text-xs text-foreground/80 dark:text-slate-450" x-text="s.received_date || '—'"></td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider"
                                          :class="{'bg-amber-50 dark:bg-amber-950 text-amber-700 dark:text-amber-300 ring-1 ring-inset ring-amber-600/10 dark:ring-amber-400/20': s.status==='pending','bg-green-50 dark:bg-green-950 text-green-700 dark:text-green-300 ring-1 ring-inset ring-green-600/10 dark:ring-green-400/20': s.status==='received','bg-amber-50 dark:bg-amber-950 text-amber-700 dark:text-amber-300 ring-1 ring-inset ring-amber-600/10 dark:ring-amber-400/20': s.status==='overdue'}"
                                          x-text="s.status"></span>
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button x-show="s.status==='pending'" @click="receive(s.id)"
                                                class="inline-flex items-center rounded-xl bg-emerald-600 dark:bg-emerald-500 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700 transition">Mark received</button>
                                        <button @click="openDeleteStock(s.id)"
                                                class="inline-flex items-center rounded-xl border border-red-200 dark:border-red-900/30 bg-red-50 dark:bg-red-900/20 px-3.5 py-1.5 text-xs font-semibold text-red-700 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-900/40 transition">Delete</button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="stocks.length===0"><td colspan="5" class="px-4 py-6 text-center text-muted-foreground dark:text-muted-foreground">No stock entries found.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div x-show="deleteOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
        <div class="absolute inset-0 bg-slate-900/60" @click="closeDeleteStock"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-popover p-6 text-popover-foreground shadow-xl border border-border" x-transition @keydown.escape.window="closeDeleteStock">
            <div class="flex items-start gap-4">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-destructive/10 text-destructive">
                    <x-icon name="trash" class="h-5 w-5" />
                </span>
                <div>
                    <h3 class="text-base font-bold text-foreground">Delete stock entry</h3>
                    <p class="mt-1.5 text-sm text-muted-foreground leading-relaxed">
                        This will delete the stock record. Received stock can only be deleted when its copies are still fully available.
                    </p>
                </div>
            </div>

            <label class="mt-5 block">
                <span class="block text-xs font-bold uppercase tracking-wider text-muted-foreground">Confirm Your Password</span>
                <input type="password" x-model="deletePassword" class="mt-2 block w-full rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm text-foreground shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20" placeholder="Enter your staff password">
            </label>

            <div class="mt-6 flex justify-end gap-2.5">
                <button type="button" @click="closeDeleteStock" class="rounded-xl border border-border px-4 py-2.5 text-sm font-semibold text-foreground hover:bg-accent hover:text-accent-foreground transition">Cancel</button>
                <button type="button" @click="removeStock" :disabled="deleting || !deletePassword"
                        class="flex items-center gap-1.5 rounded-xl bg-destructive px-4 py-2.5 text-sm font-semibold text-destructive-foreground hover:bg-destructive/90 transition disabled:opacity-50 disabled:pointer-events-none">
                    <span x-show="!deleting">Delete</span>
                    <span x-show="deleting">Deleting...</span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function stockManager(bookId) {
    return {
        bookId, stocks: [], qty: 1, expected: '', notes: '', message: '', error: false,
        deleteOpen: false, pendingDeleteId: null, deletePassword: '', deleting: false,
        init() { this.load(); },
        async load() {
            const { data } = await api('/books/' + this.bookId + '/stocks');
            this.stocks = data?.data || [];
        },
        async addStock() {
            const { ok, data } = await api('/books/' + this.bookId + '/stocks', {
                method: 'POST', body: { quantity: this.qty, expected_date: this.expected, notes: this.notes }
            });
            this.error = !ok;
            this.message = ok ? 'Stock entry logged.' : (data?.message || 'Could not add stock.');
            if (ok) { this.notes=''; this.load(); }
        },
        async receive(id) {
            const { ok, data } = await api('/stocks/' + id + '/receive', { method: 'PUT' });
            this.error = !ok;
            this.message = ok ? 'Stock received; copies updated.' : (data?.message || 'Could not receive stock.');
            if (ok) { this.load(); }
        },
        openDeleteStock(id) {
            this.pendingDeleteId = id;
            this.deletePassword = '';
            this.deleteOpen = true;
        },
        closeDeleteStock() {
            this.deleteOpen = false;
            this.pendingDeleteId = null;
            this.deletePassword = '';
            this.deleting = false;
        },
        async removeStock() {
            if (!this.pendingDeleteId || !this.deletePassword || this.deleting) return;

            this.deleting = true;
            const { ok, data } = await api('/stocks/' + this.pendingDeleteId, {
                method: 'DELETE',
                body: { password: this.deletePassword }
            });
            this.error = !ok;
            this.message = ok ? 'Stock entry deleted.' : (data?.message || 'Could not delete stock entry.');
            if (ok) {
                this.closeDeleteStock();
                this.load();
            } else {
                this.deleting = false;
            }
        }
    };
}
</script>
@endsection
