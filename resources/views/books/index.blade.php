@extends('layouts.app')
@section('title', 'Catalog')

@section('content')
@php $isStaff = auth()->user()->isStaff(); @endphp

<div x-data="bookCatalog()">
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-foreground">Book Catalog</h1>
            <p class="mt-0.5 text-sm text-muted-foreground">Browse, search, and manage the library collection.</p>
        </div>
        @if($isStaff)
            <button @click="openCreate()"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-[#2f54eb] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-[#2f54eb] focus:ring-offset-2">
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
                   class="w-60 rounded-xl border border-input bg-background text-foreground placeholder:text-muted-foreground/60 py-2.5 pl-10 pr-3.5 text-sm text-slate-900 placeholder:text-muted-foreground shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring">
        </div>
        <select name="category" @change="$el.form.submit()"
                class="rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring">
            <option value="">All categories</option>
            @foreach($categories as $c)
                <option value="{{ $c->slug }}" @selected(request('category') === $c->slug)>{{ $c->name }}</option>
            @endforeach
        </select>
        <select name="stock_status" @change="$el.form.submit()"
                class="rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring">
            <option value="">All stock</option>
            @foreach(['available','new','upcoming','unavailable'] as $st)
                <option value="{{ $st }}" @selected(request('stock_status') === $st)>{{ ucfirst($st) }}</option>
            @endforeach
        </select>
        @if(request('search') || request('category') || request('stock_status'))
            <a href="{{ route('books.index') }}" class="text-sm font-semibold text-muted-foreground transition hover:text-foreground">Clear</a>
        @endif
        {{-- Fallback for environments without JS --}}
        <noscript><button class="rounded-xl bg-border px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-300">Filter</button></noscript>
    </form>

    <div class="mb-4 text-xs font-bold text-muted-foreground uppercase tracking-wider">
        Found {{ $books->total() }} results
    </div>

    <div class="grid grid-cols-2 gap-6 md:grid-cols-3 lg:grid-cols-4">
        @forelse($books as $book)
            <div class="group relative">
                @if($isStaff)
                    <button @click="openEdit({{ $book->id }})" title="Edit book" aria-label="Edit book"
                            class="absolute right-2 top-2 z-10 hidden rounded-xl bg-card/90 p-1.5 text-foreground shadow-sm ring-1 ring-border backdrop-blur transition hover:bg-muted hover:text-foreground group-hover:block">
                        <x-icon name="pencil" class="h-4 w-4" />
                    </button>
                @endif
                <a href="{{ route('books.show', $book) }}" class="block rounded-2xl bg-card text-card-foreground p-4 shadow-sm border border-border hover:border-[#2f54eb]/20 hover:shadow-md transition duration-300">
                    <div class="mb-3 flex h-44 items-center justify-center overflow-hidden rounded-xl bg-slate-50 text-slate-300">
                        @if($book->cover_image)
                            <img src="{{ asset('storage/'.$book->cover_image) }}" alt="" class="h-44 w-full rounded-xl object-cover transition duration-300 group-hover:scale-105">
                        @else <x-icon name="book" class="h-10 w-10 text-muted-foreground" /> @endif
                    </div>
                    <div class="flex items-center justify-between">
                        @include('partials.stock-badge', ['status' => $book->stock_status])
                        @if($book->ai_status === 'pending' || $book->ai_status === 'processing')
                            <span class="inline-flex items-center gap-1 text-[11px] font-bold text-amber-600">
                                <x-icon name="spinner" class="h-3 w-3 animate-spin" /> Processing…
                            </span>
                        @endif
                    </div>
                    <h3 class="mt-2.5 line-clamp-1 font-bold text-foreground group-hover:text-[#2f54eb] transition duration-200">{{ $book->title }}</h3>
                    <p class="text-xs text-muted-foreground mt-0.5">{{ $book->author }}</p>
                    <p class="mt-2 text-[11px] font-bold font-mono text-muted-foreground">{{ $book->available_copies }}/{{ $book->total_copies }} available</p>
                </a>
            </div>
        @empty
            <p class="text-muted-foreground">No books found.</p>
        @endforelse
    </div>

    <div class="mt-8">{{ $books->links() }}</div>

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
            // Save with title + author only so BookCreated queues the AI cataloger (AC-57/AC-74).
            this.submit(true);
        },
    };
}
</script>
@endif
@endsection
