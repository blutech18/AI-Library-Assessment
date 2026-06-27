{{-- Shared Add/Edit Book modal. Runs inside the bookCatalog() Alpine scope (AC-08, AC-13, AC-74). --}}
@php
    // Base input style. Border WIDTH/style lives here; border COLOR + focus ring
    // are driven via :class so the normal and error states never collide.
    $field = 'mt-1.5 block w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 shadow-sm transition focus:outline-none focus:ring-1';
    $label = 'block text-sm font-medium text-slate-700';
@endphp
<div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6"
     x-transition.opacity aria-modal="true" role="dialog"
     x-effect="document.body.classList.toggle('overflow-hidden', open)">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="close()"></div>

    <div class="relative flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-900/5"
         x-transition
         @keydown.escape.window="close()">

        {{-- Header --}}
        <div class="flex items-start justify-between border-b border-slate-200 px-6 py-4">
            <div>
                <h2 class="text-lg font-semibold tracking-tight text-slate-900"
                    x-text="editing ? 'Edit Book' : 'Add New Book'"></h2>
                <p class="mt-0.5 text-sm text-slate-500"
                   x-text="editing ? 'Update the details for this catalog entry.' : 'Create a new entry in the library catalog.'"></p>
            </div>
            <button @click="close()" aria-label="Close"
                    class="-mr-1.5 rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600">
                <x-icon name="close" class="h-5 w-5" />
            </button>
        </div>

        {{-- Body --}}
        <div class="relative flex-1 overflow-y-auto overscroll-contain px-6 py-5">
            {{-- Loading overlay (edit fetch) --}}
            <div x-show="loading" x-cloak class="absolute inset-0 z-10 flex items-center justify-center bg-white/70">
                <span class="inline-flex items-center gap-2 text-sm text-slate-500">
                    <x-icon name="spinner" class="h-5 w-5 animate-spin" /> Loading book…
                </span>
            </div>

            {{-- Banner (form-level message) --}}
            <div x-show="banner.show" x-cloak x-transition
                 class="mb-4 rounded-lg px-4 py-3 text-sm"
                 :class="banner.error ? 'bg-red-50 text-red-700 ring-1 ring-red-200' : 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200'"
                 x-text="banner.text"></div>

            <div class="space-y-5">
                {{-- Title / Author --}}
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="{{ $label }}">Title <span class="text-red-500">*</span></label>
                        <input x-model="form.title" type="text" placeholder="e.g. Clean Code"
                               class="{{ $field }}"
                               :class="fieldError('title') ? 'border-red-400 focus:border-red-500 focus:ring-red-500' : 'border-slate-300 focus:border-slate-900 focus:ring-slate-900'">
                        <p x-show="fieldError('title')" x-cloak class="mt-1 text-xs text-red-600" x-text="fieldError('title')"></p>
                    </div>
                    <div>
                        <label class="{{ $label }}">Author <span class="text-red-500">*</span></label>
                        <input x-model="form.author" type="text" placeholder="e.g. Robert C. Martin"
                               class="{{ $field }}"
                               :class="fieldError('author') ? 'border-red-400 focus:border-red-500 focus:ring-red-500' : 'border-slate-300 focus:border-slate-900 focus:ring-slate-900'">
                        <p x-show="fieldError('author')" x-cloak class="mt-1 text-xs text-red-600" x-text="fieldError('author')"></p>
                    </div>
                </div>

                {{-- AI Auto-Fill (AC-74) --}}
                <div class="rounded-xl border border-indigo-100 bg-indigo-50/70 p-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-600 text-white">
                            <x-icon name="sparkles" class="h-5 w-5" />
                        </span>
                        <div class="flex-1">
                            <p class="text-sm font-medium text-indigo-900">AI Auto-Fill</p>
                            <p class="mt-0.5 text-xs text-indigo-700">
                                Saves the book with title + author and queues the AI cataloger to fill genre, description, year, and categories.
                            </p>
                            <button @click="autoFill()" type="button" :disabled="processing || loading"
                                    class="mt-3 inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-700 disabled:opacity-50">
                                <span x-show="!processing" class="inline-flex items-center gap-2">
                                    <x-icon name="sparkles" class="h-4 w-4" /> Generate with AI
                                </span>
                                <span x-show="processing" x-cloak class="inline-flex items-center gap-2">
                                    <x-icon name="spinner" class="h-4 w-4 animate-spin" /> Dispatching cataloger…
                                </span>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Genre / Year --}}
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="{{ $label }}">Genre</label>
                        <input x-model="form.genre" type="text" placeholder="e.g. Software Engineering"
                               class="{{ $field }}"
                               :class="fieldError('genre') ? 'border-red-400 focus:border-red-500 focus:ring-red-500' : 'border-slate-300 focus:border-slate-900 focus:ring-slate-900'">
                        <p x-show="fieldError('genre')" x-cloak class="mt-1 text-xs text-red-600" x-text="fieldError('genre')"></p>
                    </div>
                    <div>
                        <label class="{{ $label }}">Published Year</label>
                        <input x-model="form.published_year" type="number" placeholder="e.g. 2008"
                               class="{{ $field }}"
                               :class="fieldError('published_year') ? 'border-red-400 focus:border-red-500 focus:ring-red-500' : 'border-slate-300 focus:border-slate-900 focus:ring-slate-900'">
                        <p x-show="fieldError('published_year')" x-cloak class="mt-1 text-xs text-red-600" x-text="fieldError('published_year')"></p>
                    </div>
                </div>

                {{-- ISBN / Copies --}}
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="{{ $label }}">ISBN</label>
                        <input x-model="form.isbn" type="text" placeholder="e.g. 9780132350884"
                               class="{{ $field }}"
                               :class="fieldError('isbn') ? 'border-red-400 focus:border-red-500 focus:ring-red-500' : 'border-slate-300 focus:border-slate-900 focus:ring-slate-900'">
                        <p x-show="fieldError('isbn')" x-cloak class="mt-1 text-xs text-red-600" x-text="fieldError('isbn')"></p>
                    </div>
                    <div>
                        <label class="{{ $label }}">Total Copies</label>
                        <input x-model.number="form.total_copies" type="number" min="0"
                               class="{{ $field }}"
                               :class="fieldError('total_copies') ? 'border-red-400 focus:border-red-500 focus:ring-red-500' : 'border-slate-300 focus:border-slate-900 focus:ring-slate-900'">
                        <p x-show="fieldError('total_copies')" x-cloak class="mt-1 text-xs text-red-600" x-text="fieldError('total_copies')"></p>
                    </div>
                </div>

                {{-- Description --}}
                <div>
                    <label class="{{ $label }}">Description</label>
                    <textarea x-model="form.description" rows="4" placeholder="A short summary of the book…"
                              class="{{ $field }} border-slate-300 focus:border-slate-900 focus:ring-slate-900"></textarea>
                </div>

                {{-- Categories --}}
                <div>
                    <label class="{{ $label }}">Categories</label>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach($categories as $c)
                            <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-1.5 text-sm font-medium transition"
                                   :class="form.categories.includes({{ $c->id }}) ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 bg-white text-slate-600 hover:bg-slate-50'">
                                <input type="checkbox" value="{{ $c->id }}" x-model.number="form.categories" class="sr-only">
                                <span>{{ $c->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Cover image --}}
                <div>
                    <label class="{{ $label }}">Cover Image</label>
                    <label class="mt-1.5 flex cursor-pointer items-center gap-3 rounded-lg border border-dashed border-slate-300 px-4 py-3 text-sm text-slate-500 transition hover:border-slate-400 hover:bg-slate-50">
                        <x-icon name="photo" class="h-5 w-5 text-slate-400" />
                        <span x-text="coverName || 'Choose an image (max 4 MB)…'"></span>
                        <input type="file" accept="image/*" @change="setCover($event)" class="sr-only">
                    </label>
                </div>
            </div>
        </div>

        {{-- Footer --}}
        <div class="flex items-center justify-end gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4">
            <button @click="close()" type="button"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                Cancel
            </button>
            <button @click="save()" type="button" :disabled="processing || loading"
                    class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-5 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-slate-800 disabled:opacity-50">
                <span x-show="!processing" x-text="editing ? 'Save Changes' : 'Create Book'"></span>
                <span x-show="processing" x-cloak class="inline-flex items-center gap-2">
                    <x-icon name="spinner" class="h-4 w-4 animate-spin" /> Saving…
                </span>
            </button>
        </div>
    </div>
</div>
