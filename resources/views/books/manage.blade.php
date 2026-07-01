@extends('layouts.app')
@section('title', 'Books')

@section('content')
@php $isStaff = auth()->user()->isStaff(); @endphp

<div x-data="bookCatalog()">
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-start gap-3">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                <x-icon name="book" class="h-5 w-5" />
            </span>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-foreground">Books</h1>
                <p class="text-sm text-muted-foreground font-medium">Manage and review all library books in a system overview.</p>
            </div>
        </div>
        @if($isStaff)
            <button @click="openCreate()"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground shadow-sm transition hover:bg-primary/90">
                <x-icon name="plus" class="h-4 w-4" /> Add Book
            </button>
        @endif
    </div>

    <form method="GET" x-data class="mb-6 flex flex-wrap items-center gap-3">
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-muted-foreground">
                <x-icon name="search" class="h-4 w-4" />
            </span>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search title, author, ISBN"
                   autocomplete="off"
                   @input.debounce.450ms="$el.form.submit()"
                   x-init="$nextTick(() => { if ($el.value) { $el.focus(); $el.setSelectionRange($el.value.length, $el.value.length); } })"
                   class="w-60 rounded-xl border border-input bg-background py-2.5 pl-10 pr-3.5 text-sm text-foreground placeholder:text-muted-foreground/60 shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring">
        </div>
        <select name="category" @change="$el.form.submit()"
                class="rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm text-foreground shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring">
            <option value="">All categories</option>
            @foreach($categories as $c)
                <option value="{{ $c->slug }}" @selected(request('category') === $c->slug)>{{ $c->name }}</option>
            @endforeach
        </select>
        <select name="stock_status" @change="$el.form.submit()"
                class="rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm text-foreground shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring">
            <option value="">All stock</option>
            @foreach(['available','new','upcoming','unavailable'] as $st)
                <option value="{{ $st }}" @selected(request('stock_status') === $st)>{{ ucfirst($st) }}</option>
            @endforeach
        </select>
        <select name="ai_status" @change="$el.form.submit()"
                class="rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm text-foreground shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring">
            <option value="">All AI Statuses</option>
            <option value="processing" @selected(request('ai_status') === 'processing')>Processing</option>
            <option value="completed" @selected(request('ai_status') === 'completed')>Completed</option>
            <option value="failed" @selected(request('ai_status') === 'failed')>Failed</option>
        </select>
        <select name="date_filter" @change="$el.form.submit()"
                class="rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm text-foreground shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring">
            <option value="">All Dates</option>
            <option value="this_year" @selected(request('date_filter') === 'this_year')>Published This Year</option>
            <option value="last_5_years" @selected(request('date_filter') === 'last_5_years')>Published Last 5 Years</option>
            <option value="older" @selected(request('date_filter') === 'older')>Published Older</option>
            <option value="added_this_month" @selected(request('date_filter') === 'added_this_month')>Added This Month</option>
        </select>
        @if(request('search') || request('category') || request('stock_status') || request('ai_status') || request('date_filter'))
            <a href="{{ route('books.manage') }}" class="text-sm font-semibold text-muted-foreground transition hover:text-foreground">Clear</a>
        @endif
    </form>

    <div class="mb-4 text-xs font-bold text-muted-foreground uppercase tracking-wider">
        Found {{ $books->total() }} results
    </div>

    <div class="overflow-hidden rounded-2xl border border-border bg-card text-card-foreground shadow-sm">
        <table class="w-full text-sm">
            <thead class="bg-muted text-left text-xs font-bold uppercase tracking-wider text-muted-foreground border-b border-border">
                <tr>
                    <th class="px-5 py-3.5">Book</th>
                    <th class="px-5 py-3.5">ISBN</th>
                    <th class="px-5 py-3.5">Genre</th>
                    <th class="px-5 py-3.5">Stock status</th>
                    <th class="px-5 py-3.5">Copies</th>
                    <th class="px-5 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse($books as $book)
                    <tr class="hover:bg-muted/50 transition">
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-3">
                                <div class="flex h-12 w-9 shrink-0 items-center justify-center overflow-hidden rounded bg-muted text-muted-foreground border border-border">
                                    @if($book->cover_image)
                                        <img src="{{ asset('storage/'.$book->cover_image) }}" alt="" class="h-12 w-full object-cover">
                                    @else
                                        <x-icon name="book" class="h-4 w-4" />
                                    @endif
                                </div>
                                <div>
                                    <a href="{{ route('books.show', $book) }}" class="font-bold text-foreground hover:text-primary hover:underline transition">{{ $book->title }}</a>
                                    <div class="text-xs text-muted-foreground font-medium mt-0.5">{{ $book->author }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-4 font-mono text-xs font-bold text-muted-foreground">{{ $book->isbn ?: '—' }}</td>
                        <td class="px-5 py-4 text-foreground/80">{{ $book->genre ?: '—' }}</td>
                        <td class="px-5 py-4">
                            @include('partials.stock-badge', ['status' => $book->stock_status])
                        </td>
                        <td class="px-5 py-4 text-foreground/80 font-semibold">{{ $book->available_copies }} / {{ $book->total_copies }}</td>
                        <td class="px-5 py-4 text-right">
                            <div class="flex justify-end gap-2">
                                <button @click="openEdit({{ $book->id }})" title="Edit book" class="rounded-xl border border-border bg-background px-3 py-1.5 text-xs font-semibold text-foreground hover:bg-muted transition">Edit</button>
                                <a href="{{ route('stock.index', $book) }}" class="rounded-xl border border-border bg-background px-3 py-1.5 text-xs font-semibold text-foreground hover:bg-muted transition">Stock</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-6 text-center text-muted-foreground">No books found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $books->links() }}</div>

    @if($isStaff)
        @include('books.partials.book-modal')
    @endif
</div>

@if($isStaff)
<script>
function bookCatalog() {
    return {
        open: false,
        editing: false,
        processing: false,
        loading: false,
        bookId: null,
        cover: null,
        coverName: '',
        banner: { show: false, error: false, text: '' },
        errors: {},
        form: {
            title: '', author: '', genre: '', published_year: '',
            isbn: '', total_copies: 1, description: '', categories: [],
        },

        blankForm() {
            return { title: '', author: '', genre: '', published_year: '', isbn: '', total_copies: 1, description: '', categories: [] };
        },
        resetState() {
            this.processing = false; this.cover = null; this.coverName = '';
            this.errors = {}; this.banner = { show: false, error: false, text: '' };
        },
        fieldError(name) { return this.errors[name] ? this.errors[name][0] : ''; },

        openCreate() {
            this.resetState();
            this.editing = false; this.bookId = null;
            this.form = this.blankForm();
            this.open = true;
        },
        async openEdit(id) {
            this.resetState();
            this.editing = true; this.bookId = id;
            this.form = this.blankForm();
            this.open = true;
            this.loading = true;
            const { ok, data } = await api('/books/' + id);
            this.loading = false;
            if (!ok || !data?.data) {
                this.banner = { show: true, error: true, text: 'Could not load this book.' };
                return;
            }
            const b = data.data;
            this.form = {
                title: b.title ?? '', author: b.author ?? '', genre: b.genre ?? '',
                published_year: b.published_year ?? '', isbn: b.isbn ?? '',
                total_copies: b.total_copies ?? 0, description: b.description ?? '',
                categories: (b.categories || []).map(c => c.id),
            };
        },
        close() { this.open = false; },

        setCover(e) {
            this.cover = e.target.files[0] || null;
            this.coverName = this.cover ? this.cover.name : '';
        },
        buildData(fieldsOnly) {
            const fd = new FormData();
            const src = fieldsOnly
                ? { title: this.form.title, author: this.form.author, total_copies: this.form.total_copies }
                : this.form;
            Object.entries(src).forEach(([k, v]) => {
                if (k === 'categories') { (v || []).forEach(id => fd.append('categories[]', id)); }
                else if (v !== null && v !== '') { fd.append(k, v); }
            });
            if (!fieldsOnly && this.cover) fd.append('cover_image', this.cover);
            if (this.editing && this.bookId) fd.append('_method', 'PUT');
            return fd;
        },
        async submit(fieldsOnly) {
            this.processing = true; this.errors = {}; this.banner = { show: false, error: false, text: '' };
            const url = this.editing && this.bookId ? '/books/' + this.bookId : '/books';
            const { ok, status, data } = await api(url, { method: 'POST', body: this.buildData(fieldsOnly) });
            this.processing = false;
            if (ok) { location.reload(); return; }
            if (status === 422 && data?.errors) {
                this.errors = data.errors;
                this.banner = { show: true, error: true, text: 'Please correct the highlighted fields.' };
            } else {
                this.banner = { show: true, error: true, text: data?.message || 'Something went wrong. Please try again.' };
            }
        },
        save() { this.submit(false); },
        autoFill() {
            if (!this.form.title || !this.form.author) {
                this.errors = {
                    ...(!this.form.title ? { title: ['Title is required.'] } : {}),
                    ...(!this.form.author ? { author: ['Author is required.'] } : {}),
                };
                this.banner = { show: true, error: true, text: 'Enter a title and author first.' };
                return;
            }
            this.submit(true);
        },
    };
}
</script>
@endif
@endsection
