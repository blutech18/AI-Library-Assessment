@extends('layouts.app')
@section('title', $book?->exists ? 'Edit Book' : 'Add Book')

@section('content')
@php $editing = $book?->exists; @endphp
@php $field = 'mt-1.5 block w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-4 py-3 text-sm text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:border-[#2f54eb] focus:outline-none focus:ring-1 focus:ring-[#2f54eb] shadow-sm transition'; @endphp

<div class="mx-auto max-w-3xl" x-data="bookForm({{ $editing ? $book->id : 'null' }})">
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-foreground font-serif">
            {{ $editing ? 'Book Information' : 'Add New Book' }}
        </h1>
        <p class="text-xs text-muted-foreground mt-0.5 font-medium font-sans">
            Configure catalog details, copies count, and cover image.
        </p>
    </div>

    <div class="rounded-3xl bg-card text-card-foreground p-8 shadow-lg border border-border">
        <!-- Error message display -->
        <p x-show="message" x-text="message" x-cloak class="mb-5 rounded-xl border border-red-200 bg-red-50 dark:bg-red-950/20 px-4 py-3 text-xs font-semibold text-red-700 dark:text-red-400"></p>

        <!-- Cover Image Upload (Avatar Section from Screenshot) -->
        <div class="flex items-center gap-6 mb-6 pb-6 border-b border-border">
            <div class="relative h-32 w-24 shrink-0 rounded-2xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 overflow-hidden flex items-center justify-center cursor-pointer hover:bg-slate-100 dark:hover:bg-slate-800 transition" @click="$refs.fileInput.click()">
                <template x-if="coverUrl">
                    <img :src="coverUrl" class="h-full w-full object-contain p-2">
                </template>
                <template x-if="!coverUrl">
                    <div class="flex flex-col items-center text-muted-foreground text-center p-2">
                        <x-icon name="book" class="h-8 w-8 opacity-65" />
                        <span class="text-[9px] font-bold uppercase tracking-widest mt-1">Upload</span>
                    </div>
                </template>
                <!-- Small Camera Overlay Icon -->
                <div class="absolute bottom-1 right-1 h-6 w-6 rounded-full bg-slate-900/80 text-white flex items-center justify-center shadow-md">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
            </div>
            <input type="file" x-ref="fileInput" accept="image/*" @change="onCoverChange" class="hidden">
            <div>
                <p class="text-sm font-bold text-foreground">Book Cover</p>
                <p class="text-xs text-muted-foreground mt-0.5">JPEG, PNG, or WEBP. Max 2MB.</p>
                <button type="button" @click="$refs.fileInput.click()" class="mt-2.5 rounded-xl border border-border bg-card px-3 py-1.5 text-xs font-bold text-foreground hover:bg-accent transition shadow-sm">
                    Change Image
                </button>
            </div>
        </div>

        <div class="space-y-5">
            <!-- 2-Column Grid (Title and Author) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Title *</label>
                    <input x-model="form.title" placeholder="Introduction to Algorithms" class="{{ $field }}">
                </div>
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Author *</label>
                    <input x-model="form.author" placeholder="Thomas H. Cormen" class="{{ $field }}">
                </div>
            </div>

            <!-- 2-Column Grid (ISBN and Release Year) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">ISBN</label>
                    <input x-model="form.isbn" placeholder="9780262033848" class="{{ $field }}">
                </div>
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Release Year</label>
                    <input x-model="form.published_year" type="number" placeholder="2009" class="{{ $field }}">
                </div>
            </div>

            <!-- 2-Column Grid (Genre and Total Copies) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Genre</label>
                    <input x-model="form.genre" list="genre-options" placeholder="Technology" class="{{ $field }}">
                    <datalist id="genre-options">
                        @foreach($genreOptions as $genre)
                            <option value="{{ $genre }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Total Copies</label>
                    <input x-model="form.total_copies" type="number" min="0" placeholder="1" class="{{ $field }}">
                </div>
            </div>

            <!-- Description (Bio Style text field) -->
            <div>
                <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Description</label>
                <textarea x-model="form.description" rows="4" placeholder="Brief summary of the book content..." class="{{ $field }}"></textarea>
            </div>

            <!-- Category Pills/Checkboxes -->
            <div>
                <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">Categories</label>
                <div class="flex flex-wrap gap-2.5">
                    @foreach($categories as $c)
                        <label :class="form.categories.includes({{ $c->id }}) ? 'border-[#2f54eb] bg-blue-50/50 dark:bg-blue-950/40 text-[#2f54eb]' : 'border-border text-muted-foreground'" class="flex items-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-bold cursor-pointer transition select-none">
                            <input type="checkbox" value="{{ $c->id }}" x-model.number="form.categories" class="rounded border-input text-primary focus:ring-ring h-3.5 w-3.5">
                            <span>{{ $c->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- Stock Status Explanation Card -->
            <div class="rounded-2xl border border-border bg-slate-50 dark:bg-slate-900/50 p-5 mt-6">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-xs font-bold text-foreground uppercase tracking-wider">Stock Status</h3>
                    @if($editing)
                        @php
                            $status = $book->stock_status;
                            $badgeClass = match($status) {
                                'available' => 'bg-[#e6f4ea] text-[#137333]',
                                'upcoming' => 'bg-[#f1f3f4] text-[#3c4043]',
                                'unavailable' => 'bg-[#fce8e6] text-[#c5221f]',
                                default => 'bg-[#fef7e0] text-[#b06000]'
                            };
                            $dotClass = match($status) {
                                'available' => 'bg-[#137333]',
                                'upcoming' => 'bg-[#3c4043]',
                                'unavailable' => 'bg-[#c5221f]',
                                default => 'bg-[#b06000]'
                            };
                        @endphp
                        <span class="inline-flex items-center gap-1 rounded-full {{ $badgeClass }} px-2.5 py-0.5 text-[9px] font-bold uppercase tracking-wider">
                            <span class="h-1 w-1 rounded-full {{ $dotClass }}"></span> {{ ucfirst($status) }}
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 rounded-full bg-[#f1f3f4] text-[#3c4043] px-2.5 py-0.5 text-[9px] font-bold uppercase tracking-wider">
                            Auto-Computed
                        </span>
                    @endif
                </div>
                <p class="text-[11px] text-muted-foreground leading-relaxed">
                    The book's status is managed automatically by the system based on available stock and pending shipments:
                </p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 mt-3 text-[10px] text-slate-600 dark:text-slate-400">
                    <div class="flex items-start gap-2">
                        <span class="mt-0.5 h-1.5 w-1.5 rounded-full bg-[#137333] shrink-0"></span>
                        <div>
                            <span class="font-bold text-foreground">Available:</span> Stock is present on shelves (`available_copies > 0`).
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="mt-0.5 h-1.5 w-1.5 rounded-full bg-[#3c4043] shrink-0"></span>
                        <div>
                            <span class="font-bold text-foreground">Upcoming (Draft):</span> Delivery shipments are expected, but no copies are currently on shelves.
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="mt-0.5 h-1.5 w-1.5 rounded-full bg-[#b06000] shrink-0"></span>
                        <div>
                            <span class="font-bold text-foreground">New:</span> Stock was received recently (within the last 30 days).
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="mt-0.5 h-1.5 w-1.5 rounded-full bg-[#c5221f] shrink-0"></span>
                        <div>
                            <span class="font-bold text-foreground">Unavailable:</span> No copies are on hand and no deliveries are scheduled.
                        </div>
                    </div>
                </div>
            </div>

            <!-- AI Auto-Fill section placed below fields -->
            <div class="rounded-2xl bg-indigo-50/50 dark:bg-indigo-950/20 border border-indigo-100 dark:border-indigo-900/50 p-4 mt-6 flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-100 dark:bg-indigo-900 text-indigo-600 dark:text-indigo-400">
                        <x-icon name="sparkles" class="h-4.5 w-4.5" />
                    </span>
                    <div>
                        <p class="text-xs font-bold text-indigo-900 dark:text-indigo-200">AI Auto-Fill Assistant</p>
                        <p class="text-[10px] text-indigo-700/80 dark:text-indigo-300/80 mt-0.5 leading-tight">
                            Synthesize genre tags, description, and suggested categories. Review results before saving.
                        </p>
                    </div>
                </div>
                <button type="button" @click="autoFill" :disabled="processing"
                        class="shrink-0 inline-flex items-center justify-center gap-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 px-4 py-2.5 text-xs font-bold text-white transition shadow-sm disabled:opacity-50">
                    <template x-if="!processing">
                        <span class="flex items-center gap-1.5">
                            <x-icon name="sparkles" class="h-3.5 w-3.5" /> Generate Tags
                        </span>
                    </template>
                    <template x-if="processing">
                        <span class="flex items-center gap-1.5">
                            <x-icon name="spinner" class="h-3.5 w-3.5 animate-spin" /> Fetching AI...
                        </span>
                    </template>
                </button>
            </div>

            <!-- Submit, Delete, and Cancel Buttons -->
            <div class="mt-6 flex items-center justify-between border-t border-border pt-5">
                <div>
                    @if($editing)
                        <button type="button" @click="deleteModalOpen = true" class="rounded-xl bg-red-650 hover:bg-red-700 px-5 py-2.5 text-xs font-bold text-white shadow-sm transition">
                            Delete Book
                        </button>
                    @endif
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('books.index') }}" class="rounded-xl border border-border bg-card px-5 py-2.5 text-xs font-bold text-muted-foreground hover:bg-accent transition shadow-sm">
                        Cancel
                    </a>
                    <button @click="save" :disabled="processing" class="rounded-xl bg-primary text-primary-foreground hover:opacity-90 px-6 py-2.5 text-xs font-bold text-white shadow-sm transition disabled:opacity-50">
                        Save Changes
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Warning & Password Confirmation Modal -->
    <div x-show="deleteModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
        <div class="absolute inset-0 bg-slate-900/60" @click="deleteModalOpen = false; confirmPassword = ''"></div>
        <div class="relative w-full max-w-md rounded-3xl bg-popover p-6 text-popover-foreground shadow-2xl border border-border"
             x-transition @keydown.escape.window="deleteModalOpen = false; confirmPassword = ''">
            
            <div class="flex items-start gap-4">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-red-50 dark:bg-red-950/20 text-red-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </span>
                <div class="min-w-0 flex-1">
                    <h3 class="text-base font-bold text-foreground">Confirm Book Deletion</h3>
                    <p class="mt-2 text-xs text-muted-foreground leading-relaxed">
                        Are you sure you want to delete <strong class="text-foreground">"{{ $book?->title }}"</strong>? This action will permanently remove all borrows and reservations history. This process cannot be undone.
                    </p>
                </div>
            </div>

            <div class="mt-5">
                <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">Verify current password</label>
                <input type="password" x-model="confirmPassword" placeholder="Enter password to confirm"
                       class="block w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-4 py-2.5 text-xs text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:border-red-500 focus:outline-none focus:ring-1 focus:ring-red-500 shadow-sm transition">
            </div>

            <div class="mt-6 flex justify-end gap-2.5">
                <button @click="deleteModalOpen = false; confirmPassword = ''"
                        class="rounded-xl border border-border px-4 py-2.5 text-xs font-bold text-foreground hover:bg-accent transition shadow-sm">
                    Cancel
                </button>
                <button @click="confirmDelete" :disabled="processing || !confirmPassword"
                        class="rounded-xl bg-red-600 hover:bg-red-700 px-5 py-2.5 text-xs font-bold text-white shadow-sm transition disabled:opacity-50 flex items-center gap-1.5">
                    <template x-if="processing">
                        <x-icon name="spinner" class="h-3.5 w-3.5 animate-spin" />
                    </template>
                    <span>Permanently Delete</span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function bookForm(bookId) {
    return {
        bookId, processing: false, cover: null, message: '',
        deleteModalOpen: false, confirmPassword: '',
        coverUrl: @json($editing && $book->cover_image ? asset('storage/'.$book->cover_image) : null),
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
        onCoverChange(e) {
            const file = e.target.files[0];
            if (file) {
                this.cover = file;
                this.coverUrl = URL.createObjectURL(file);
            }
        },
        buildData() {
            const fd = new FormData();
            const data = Object.assign({}, this.form);
            Object.entries(data).forEach(([k, v]) => {
                if (k === 'categories') { 
                    (v || []).forEach(id => fd.append('categories[]', id)); 
                }
                else if (v !== null && v !== '') { 
                    fd.append(k, v); 
                }
            });
            if (this.cover) fd.append('cover_image', this.cover);
            if (this.bookId) fd.append('_method', 'PUT');
            return fd;
        },
        async save() {
            this.processing = true; this.message = '';
            const url = this.bookId ? '/books/' + this.bookId : '/books';
            const { ok, data } = await api(url, { method: 'POST', body: this.buildData() });
            this.processing = false;
            if (ok) { 
                window.location = '/books'; 
            }
            else { 
                this.message = data?.message || 'Please check the form for errors.'; 
            }
        },
        async confirmDelete() {
            if (!this.confirmPassword) return;
            this.processing = true;
            this.message = '';
            
            const { ok, data, status } = await api('/books/' + this.bookId, {
                method: 'DELETE',
                body: { password: this.confirmPassword }
            });
            
            this.processing = false;
            if (ok || status === 204) {
                window.location = '/books';
            } else {
                this.deleteModalOpen = false;
                this.confirmPassword = '';
                this.message = data?.message || 'Could not delete book. Incorrect password.';
            }
        },
        async autoFill() {
            if (!this.form.title || !this.form.author) { 
                this.message = 'Title and author are required to generate metadata.'; 
                return; 
            }
            this.processing = true; this.message = '';
            
            const { ok, data } = await api('/books/ai-generate', {
                method: 'POST',
                body: { title: this.form.title, author: this.form.author }
            });
            
            this.processing = false;
            if (ok && data) {
                this.form.genre = data.genre || '';
                this.form.description = data.description || '';
                this.form.published_year = data.published_year || '';
                
                // Pre-check suggested category IDs
                if (data.category_ids && Array.isArray(data.category_ids)) {
                    data.category_ids.forEach(id => {
                        if (!this.form.categories.includes(id)) {
                            this.form.categories.push(id);
                        }
                    });
                }
            } else {
                this.message = data?.message || 'Could not generate AI metadata. Please try again.';
            }
        }
    };
}
</script>
@endsection
