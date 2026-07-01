@extends('layouts.app')
@section('title', $book?->exists ? 'Edit Book' : 'Add Book')

@section('content')
@php $editing = $book?->exists; @endphp
@php $field = 'mt-1.5 block w-full rounded-lg border border-input bg-background text-foreground px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-muted-foreground shadow-sm transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900'; @endphp
<div class="mx-auto max-w-2xl" x-data="bookForm({{ $editing ? $book->id : 'null' }})">
    <h1 class="mb-6 text-2xl font-bold">{{ $editing ? 'Edit Book' : 'Add Book' }}</h1>

    <div class="rounded-xl bg-card text-card-foreground p-6 shadow border border-border">
        <p x-show="message" x-text="message" x-cloak class="mb-4 rounded bg-red-50 px-3 py-2 text-sm text-red-700"></p>

        <div class="grid gap-4">
            <div>
                <label class="block text-sm font-medium">Title *</label>
                <input x-model="form.title" class="{{ $field }}">
            </div>
            <div>
                <label class="block text-sm font-medium">Author *</label>
                <input x-model="form.author" class="{{ $field }}">
            </div>

            <div class="rounded-lg bg-indigo-50 p-3">
                <button @click="autoFill" type="button" :disabled="processing"
                        class="flex items-center gap-2 rounded bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700 disabled:opacity-50">
                    <span x-show="!processing" class="flex items-center gap-2">
                        <x-icon name="sparkles" class="h-4 w-4" /> AI Auto-Fill (genre, description, year)
                    </span>
                    <span x-show="processing" x-cloak class="flex items-center gap-2">
                        <x-icon name="spinner" class="h-4 w-4 animate-spin" /> Dispatching AI cataloger...
                    </span>
                </button>
                <p class="mt-1 text-xs text-indigo-700">Saves the book with title + author and queues the AI cataloger job to fill the rest.</p>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium">Genre</label>
                    <input x-model="form.genre" class="{{ $field }}">
                </div>
                <div>
                    <label class="block text-sm font-medium">Published Year</label>
                    <input x-model="form.published_year" type="number" class="{{ $field }}">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium">ISBN</label>
                    <input x-model="form.isbn" class="{{ $field }}">
                </div>
                <div>
                    <label class="block text-sm font-medium">Total Copies</label>
                    <input x-model="form.total_copies" type="number" min="0" class="{{ $field }}">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium">Description</label>
                <textarea x-model="form.description" rows="4" class="{{ $field }}"></textarea>
            </div>
            <div>
                <label class="block text-sm font-medium">Categories</label>
                <div class="mt-1 flex flex-wrap gap-3">
                    @foreach($categories as $c)
                        <label class="flex items-center gap-1 text-sm">
                            <input type="checkbox" value="{{ $c->id }}" x-model.number="form.categories"> {{ $c->name }}
                        </label>
                    @endforeach
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium">Cover Image</label>
                <input type="file" accept="image/*" @change="cover = $event.target.files[0]" class="mt-1 w-full text-sm">
            </div>

            <div class="flex gap-3">
                <button @click="save(false)" :disabled="processing" class="rounded bg-slate-900 px-5 py-2 text-sm text-white disabled:opacity-50">Save</button>
                <a href="{{ route('books.index') }}" class="rounded bg-border px-5 py-2 text-sm">Cancel</a>
            </div>
        </div>
    </div>
</div>

<script>
function bookForm(bookId) {
    return {
        bookId, processing: false, cover: null, message: '',
        form: {
            title: @json($book->title ?? ''),
            author: @json($book->author ?? ''),
            genre: @json($book->genre ?? ''),
            published_year: @json($book->published_year ?? ''),
            isbn: @json($book->isbn ?? ''),
            total_copies: @json($book->total_copies ?? 1),
            description: @json($book->description ?? ''),
            categories: @json($editing ? $book->categories->pluck('id') : []),
        },
        buildData(extra = {}) {
            const fd = new FormData();
            const data = Object.assign({}, this.form, extra);
            Object.entries(data).forEach(([k, v]) => {
                if (k === 'categories') { (v || []).forEach(id => fd.append('categories[]', id)); }
                else if (v !== null && v !== '') { fd.append(k, v); }
            });
            if (this.cover) fd.append('cover_image', this.cover);
            if (this.bookId) fd.append('_method', 'PUT');
            return fd;
        },
        async save(aiOnly) {
            this.processing = true; this.message = '';
            const url = this.bookId ? '/books/' + this.bookId : '/books';
            const { ok, data } = await api(url, { method: 'POST', body: this.buildData() });
            this.processing = false;
            if (ok) { window.location = '/books'; }
            else { this.message = data?.message || 'Please check the form for errors.'; }
        },
        async autoFill() {
            if (!this.form.title || !this.form.author) { this.message = 'Title and author are required.'; return; }
            this.processing = true; this.message = '';
            
            if (this.bookId) {
                const fd = new FormData();
                fd.append('title', this.form.title);
                fd.append('author', this.form.author);
                if (this.form.total_copies) fd.append('total_copies', this.form.total_copies);
                fd.append('genre', '');
                fd.append('description', '');
                fd.append('published_year', '');
                fd.append('_method', 'PUT');
                
                const { ok, data } = await api('/books/' + this.bookId, { method: 'POST', body: fd });
                this.processing = false;
                if (ok) { window.location = '/books'; }
                else { this.message = data?.message || 'Could not update and auto-fill book.'; }
            } else {
                const fd = new FormData();
                fd.append('title', this.form.title);
                fd.append('author', this.form.author);
                if (this.form.total_copies) fd.append('total_copies', this.form.total_copies);
                
                const { ok, data } = await api('/books', { method: 'POST', body: fd });
                this.processing = false;
                if (ok) { window.location = '/books'; }
                else { this.message = data?.message || 'Could not create book.'; }
            }
        }
    };
}
</script>
@endsection
