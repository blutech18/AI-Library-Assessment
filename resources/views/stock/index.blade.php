@extends('layouts.app')
@section('title', 'Stock — '.$book->title)

@section('content')
<div x-data="stockManager({{ $book->id }})">
    <a href="{{ route('books.show', $book) }}" class="text-sm text-slate-500 hover:underline">&larr; Back to book</a>
    <h1 class="mt-2 text-2xl font-bold">Stock Management</h1>
    <p class="text-slate-500">{{ $book->title }} — {{ $book->available_copies }}/{{ $book->total_copies }} available</p>

    <div class="mt-6 grid gap-6 md:grid-cols-3">
        <div class="rounded-xl bg-white p-6 shadow md:col-span-1">
            <h2 class="mb-3 font-semibold">Add Upcoming Stock</h2>
            <p x-show="message" x-text="message" x-cloak class="mb-3 rounded px-3 py-2 text-sm" :class="error ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700'"></p>
            @php $field = 'mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 shadow-sm transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900'; @endphp
            <label class="block text-sm font-medium text-slate-700">Quantity</label>
            <input type="number" min="1" x-model.number="qty" class="{{ $field }}">
            <label class="mt-3 block text-sm font-medium text-slate-700">Expected date</label>
            <input type="date" x-model="expected" class="{{ $field }}">
            <label class="mt-3 block text-sm font-medium text-slate-700">Notes</label>
            <textarea x-model="notes" rows="2" class="{{ $field }}"></textarea>
            <button @click="addStock" class="mt-3 w-full rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-800">Log stock entry</button>
        </div>

        <div class="rounded-xl bg-white p-6 shadow md:col-span-2">
            <h2 class="mb-3 font-semibold">Stock History</h2>
            <table class="w-full text-sm">
                <thead class="text-left text-slate-400">
                    <tr><th class="py-2">Qty</th><th>Expected</th><th>Received</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    <template x-for="s in stocks" :key="s.id">
                        <tr class="border-t">
                            <td class="py-2" x-text="s.quantity"></td>
                            <td x-text="s.expected_date || '—'"></td>
                            <td x-text="s.received_date || '—'"></td>
                            <td><span class="rounded px-2 py-0.5 text-xs"
                                      :class="{'bg-amber-100 text-amber-700': s.status==='pending','bg-green-100 text-green-700': s.status==='received','bg-red-100 text-red-700': s.status==='overdue'}"
                                      x-text="s.status"></span></td>
                            <td class="text-right">
                                <button x-show="s.status==='pending'" @click="receive(s.id)"
                                        class="rounded bg-green-600 px-3 py-1 text-xs text-white">Mark received</button>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="stocks.length===0"><td colspan="5" class="py-3 text-slate-500">No stock entries yet.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function stockManager(bookId) {
    return {
        bookId, stocks: [], qty: 1, expected: '', notes: '', message: '', error: false,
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
        }
    };
}
</script>
@endsection
