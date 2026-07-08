@extends('layouts.app')
@section('title', $book?->exists ? 'Edit Book' : 'Add Book')

@section('content')
@php $editing = $book?->exists; @endphp
@php $field = 'mt-1.5 block w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-4 py-3 text-sm text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:border-[#2f54eb] focus:outline-none focus:ring-1 focus:ring-[#2f54eb] shadow-sm transition'; @endphp

<div class="mx-auto max-w-3xl" x-data="bookForm(@json($editing ? $book->id : null), @json($editing))">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-foreground font-serif">
                {{ $editing ? 'Book Information' : 'Add New Book' }}
            </h1>
            <p class="text-xs text-muted-foreground mt-0.5 font-medium font-sans">
                Configure catalog details, copies count, and cover image.
            </p>
        </div>
        <a href="{{ route('books.index') }}"
           class="inline-flex items-center gap-1.5 rounded-xl border border-border bg-background px-3.5 py-2 text-xs font-bold text-foreground shadow-sm transition-all duration-200 hover:bg-muted flex-shrink-0 self-start sm:self-auto">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Back
        </a>
    </div>

    <div class="rounded-3xl bg-card text-card-foreground p-8 shadow-lg border border-border">
        <!-- Error message display -->
        <p x-show="message" x-text="message" x-cloak class="mb-5 rounded-xl border border-red-200 bg-red-50 dark:bg-red-950/20 px-4 py-3 text-xs font-semibold text-red-700 dark:text-red-400"></p>

        <!-- Cover Image Upload (Avatar Section from Screenshot) -->
        <div class="mb-6 flex flex-col gap-5 border-b border-border pb-6 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex flex-col items-center gap-6 text-center sm:flex-row sm:text-left">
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
            @unless($editing)
                <div class="flex shrink-0 flex-col items-stretch gap-2 sm:items-end">
                    <input type="file" x-ref="bookImportInput" accept="application/pdf" @change="importBookFromPdf" class="hidden">
                    <button type="button"
                            @click="pendingImportedBook ? submitImportedBook() : $refs.bookImportInput.click()"
                            :disabled="importProcessing || processing"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:opacity-90 disabled:opacity-50">
                        <template x-if="!importProcessing && !pendingImportedBook">
                            <span class="inline-flex items-center gap-2">
                                <x-icon name="import" class="h-4 w-4" />
                                Import Book
                            </span>
                        </template>
                        <template x-if="!importProcessing && pendingImportedBook">
                            <span class="inline-flex items-center gap-2">
                                <x-icon name="sparkles" class="h-4 w-4" />
                                Submit
                            </span>
                        </template>
                        <template x-if="importProcessing">
                            <span class="inline-flex items-center gap-2">
                                <x-icon name="spinner" class="h-4 w-4 animate-spin" />
                                Importing...
                            </span>
                        </template>
                    </button>
                    <p x-show="importMessage" x-cloak
                       class="max-w-[220px] text-right text-[10px] font-semibold"
                       :class="importError ? 'text-red-600 dark:text-red-400' : 'text-muted-foreground'"
                       x-text="importMessage"></p>
                    <div x-show="pendingImportedBook" x-cloak
                         class="w-full max-w-xs rounded-xl border border-border bg-slate-50 p-3 text-left shadow-sm dark:bg-slate-900/50 sm:w-72">
                        <div class="mb-2 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-bold text-foreground" x-text="pendingImportedBook?.title || 'Untitled book'"></p>
                                <p class="truncate text-[10px] font-semibold text-muted-foreground" x-text="pendingImportedBook?.author || 'Unknown author'"></p>
                            </div>
                            <button type="button"
                                    @click="cancelImportedBook"
                                    class="shrink-0 rounded-lg p-1 text-muted-foreground hover:bg-accent hover:text-foreground"
                                    aria-label="Cancel imported book">
                                <x-icon name="close" class="h-3.5 w-3.5" />
                            </button>
                        </div>
                        <dl class="space-y-1 text-[10px]">
                            <div class="flex gap-2">
                                <dt class="w-16 shrink-0 font-bold uppercase tracking-wider text-muted-foreground">Genre</dt>
                                <dd class="min-w-0 flex-1 truncate text-foreground" x-text="pendingImportedBook?.genre || 'Will generate on submit'"></dd>
                            </div>
                            <div class="flex gap-2">
                                <dt class="w-16 shrink-0 font-bold uppercase tracking-wider text-muted-foreground">Year</dt>
                                <dd class="text-foreground" x-text="pendingImportedBook?.published_year || 'Not found'"></dd>
                            </div>
                            <div>
                                <dt class="font-bold uppercase tracking-wider text-muted-foreground">Description</dt>
                                <dd class="mt-0.5 line-clamp-3 leading-relaxed text-foreground" x-text="pendingImportedBook?.description || 'Will generate on submit'"></dd>
                            </div>
                        </dl>
                    </div>
                </div>
            @endunless
        </div>

        <div class="space-y-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Title *</label>
                    <input x-model="form.title" placeholder="Introduction to Algorithms" class="{{ $field }}">
                    <p x-show="fieldError('title')" x-cloak class="mt-1 text-xs font-semibold text-red-600 dark:text-red-400" x-text="fieldError('title')"></p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Author *</label>
                    <input x-model="form.author" placeholder="Thomas H. Cormen" class="{{ $field }}">
                    <p x-show="fieldError('author')" x-cloak class="mt-1 text-xs font-semibold text-red-600 dark:text-red-400" x-text="fieldError('author')"></p>
                    <p class="mt-1.5 text-[10px] font-semibold text-muted-foreground">
                        Start here first, then use the AI helper once title and author are filled in.
                    </p>
                </div>
            </div>

            <!-- AI Auto-Fill section -->
            <div class="rounded-2xl bg-indigo-50/50 dark:bg-indigo-950/20 border border-indigo-100 dark:border-indigo-900/50 p-4">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-100 dark:bg-indigo-900 text-indigo-600 dark:text-indigo-400">
                        <x-icon name="sparkles" class="h-4.5 w-4.5" />
                        </span>
                        <div>
                            <p class="text-xs font-bold text-indigo-900 dark:text-indigo-200">AI Auto-Fill Assistant</p>
                            <p class="text-[10px] text-indigo-700/80 dark:text-indigo-300/80 mt-0.5 leading-tight">
                                Enter the title and author first, then generate genre, description, release year, and cover.
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="autoFill" :disabled="processing"
                            class="shrink-0 inline-flex min-w-[132px] items-center justify-center gap-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 px-4 py-2.5 text-xs font-bold text-white transition shadow-sm disabled:opacity-50">
                        <template x-if="!metadataLoading">
                            <span class="flex items-center gap-1.5">
                                <x-icon name="sparkles" class="h-3.5 w-3.5" /> Generate Tags
                            </span>
                        </template>
                        <template x-if="metadataLoading">
                            <span class="flex items-center gap-1.5">
                                <x-icon name="spinner" class="h-3.5 w-3.5 animate-spin" /> Working...
                            </span>
                        </template>
                    </button>
                </div>
                <div x-show="metadataStatus" x-cloak class="mt-3">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-[10px] font-bold text-indigo-800 dark:text-indigo-200" x-text="metadataStatus"></p>
                        <p x-show="metadataLoading" class="shrink-0 text-[10px] font-bold tabular-nums text-indigo-700 dark:text-indigo-300" x-text="metadataProgress + '%'"></p>
                    </div>
                    <div x-show="metadataLoading" class="mt-2 h-2 overflow-hidden rounded-full bg-indigo-100 dark:bg-indigo-950">
                        <div class="h-full rounded-full bg-indigo-600 transition-all duration-300 ease-out"
                             :style="'width: ' + metadataProgress + '%'"></div>
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">Normalized Authors</label>
                <div class="flex flex-wrap gap-2.5">
                    @foreach($authors as $author)
                        <label :class="form.author_ids.includes({{ $author->id }}) ? 'border-[#2f54eb] bg-blue-50/50 dark:bg-blue-950/40 text-[#2f54eb]' : 'border-border text-muted-foreground'" class="flex items-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-bold cursor-pointer transition select-none">
                            <input type="checkbox" value="{{ $author->id }}" x-model.number="form.author_ids" class="rounded border-input text-primary focus:ring-ring h-3.5 w-3.5">
                            <span>{{ $author->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- Publisher combobox -->
            <div class="relative" @click.outside="publisherOpen = false">
                <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Publisher</label>
                <div class="relative">
                    <input x-model="publisherSearch"
                           @focus="publisherOpen = true"
                           @input="publisherFilter = publisherSearch; publisherOpen = true"
                           @keydown.escape="publisherOpen = false"
                           @keydown.enter.prevent="selectPublisher(filteredPublisherOptions[0] || { id: null, name: publisherSearch })"
                           placeholder="Search or type a publisher name"
                           class="{{ $field }} pr-10">
                    <button type="button"
                            @click="publisherOpen ? publisherOpen = false : publisherOpen = true"
                            class="absolute inset-y-0 right-0 mt-1.5 flex w-10 items-center justify-center text-muted-foreground hover:text-foreground transition"
                            aria-label="Toggle publisher options">
                        <x-icon name="chevron-down" class="h-4 w-4" />
                    </button>
                </div>
                <div x-show="publisherOpen" x-cloak
                     class="absolute z-20 mt-2 max-h-56 w-full overflow-y-auto rounded-xl border border-border bg-card text-card-foreground shadow-xl">
                    <template x-for="pub in filteredPublisherOptions" :key="pub.id">
                        <button type="button"
                                @click="selectPublisher(pub)"
                                class="block w-full px-4 py-2.5 text-left text-sm font-semibold text-foreground hover:bg-accent transition"
                                x-text="pub.name"></button>
                    </template>
                    <button type="button"
                            @click="selectPublisher({ id: null, name: 'N/A' })"
                            class="block w-full border-t border-border px-4 py-2.5 text-left text-sm font-semibold text-muted-foreground hover:bg-accent transition">
                        N/A
                    </button>
                    <button type="button" x-show="publisherSearch && filteredPublisherOptions.length === 0"
                            @click="selectPublisher({ id: null, name: publisherSearch })"
                            class="block w-full border-t border-border px-4 py-2.5 text-left text-sm font-semibold text-primary hover:bg-accent transition">
                        Use "<span x-text="publisherSearch"></span>"
                    </button>
                    <p x-show="!publisherSearch && publisherOptions.length === 0" class="px-4 py-3 text-xs font-semibold text-muted-foreground">
                        No publishers yet.
                    </p>
                </div>
            </div>

            <!-- 2-Column Grid (ISBN and Release Year) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">ISBN</label>
                    <input x-model="form.isbn" placeholder="9780262033848" class="{{ $field }}">
                    <p x-show="fieldError('isbn')" x-cloak class="mt-1 text-xs font-semibold text-red-600 dark:text-red-400" x-text="fieldError('isbn')"></p>
                </div>
                <div class="relative" @click.outside="yearPickerOpen = false">
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Release Year</label>
                    <input x-model="yearSearch"
                           type="text"
                           inputmode="numeric"
                           maxlength="4"
                           placeholder="Select year"
                           @focus="openYearPicker"
                           @input="updateYearFromInput"
                           @keydown.escape="yearPickerOpen = false"
                           class="{{ $field }}">
                    <p x-show="fieldError('published_year')" x-cloak class="mt-1 text-xs font-semibold text-red-600 dark:text-red-400" x-text="fieldError('published_year')"></p>
                    <div x-show="yearPickerOpen" x-cloak
                         class="absolute z-20 mt-2 w-full overflow-hidden rounded-xl border border-border bg-card text-card-foreground shadow-xl">
                        <div class="flex items-center justify-between border-b border-border px-4 py-2.5">
                            <button type="button"
                                    @click="shiftYearRange(-12)"
                                    class="rounded-lg px-2 py-1 text-lg font-bold text-muted-foreground hover:bg-accent hover:text-foreground transition"
                                    aria-label="Previous years">
                                &lsaquo;
                            </button>
                            <span class="text-sm font-semibold text-foreground" x-text="yearPickerTitle"></span>
                            <button type="button"
                                    @click="shiftYearRange(12)"
                                    class="rounded-lg px-2 py-1 text-lg font-bold text-muted-foreground hover:bg-accent hover:text-foreground transition"
                                    aria-label="Next years">
                                &rsaquo;
                            </button>
                        </div>
                        <div class="grid grid-cols-3 gap-2 p-3">
                            <template x-for="year in visibleYears" :key="year">
                                <button type="button"
                                        @click="selectYear(year)"
                                        class="rounded-lg px-3 py-3 text-sm font-semibold transition"
                                        :class="String(form.published_year) === String(year) ? 'bg-slate-100 text-rose-600 dark:bg-slate-800 dark:text-rose-400' : 'text-foreground hover:bg-accent'"
                                        x-text="year"></button>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2-Column Grid (Genre and Total Copies) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="relative" @click.outside="genreOpen = false">
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Genre</label>
                    <div class="relative">
                        <input x-model="genreSearch"
                               @focus="openGenreDropdown"
                               @input="form.genre = genreSearch; genreFilter = genreSearch; genreOpen = true"
                               @keydown.escape="genreOpen = false"
                               @keydown.enter.prevent="selectGenre(filteredGenreOptions[0] || genreSearch)"
                               placeholder="Search or type a genre"
                               class="{{ $field }} pr-10">
                        <button type="button"
                                @click="genreOpen ? genreOpen = false : openGenreDropdown()"
                                class="absolute inset-y-0 right-0 mt-1.5 flex w-10 items-center justify-center text-muted-foreground hover:text-foreground transition"
                                aria-label="Toggle genre options">
                            <x-icon name="chevron-down" class="h-4 w-4" />
                        </button>
                    </div>
                    <div x-show="genreOpen" x-cloak
                         class="absolute z-20 mt-2 max-h-56 w-full overflow-y-auto rounded-xl border border-border bg-card text-card-foreground shadow-xl">
                        <template x-for="genre in filteredGenreOptions" :key="genre">
                            <button type="button"
                                    @click="selectGenre(genre)"
                                    class="block w-full px-4 py-2.5 text-left text-sm font-semibold text-foreground hover:bg-accent transition"
                                    x-text="genre"></button>
                        </template>
                        <button type="button" x-show="genreFilter && !filteredGenreOptions.includes(genreSearch)"
                                @click="selectGenre(genreSearch)"
                                class="block w-full border-t border-border px-4 py-2.5 text-left text-sm font-semibold text-primary hover:bg-accent transition">
                            Use "<span x-text="genreSearch"></span>"
                        </button>
                        <p x-show="filteredGenreOptions.length === 0 && !genreFilter" class="px-4 py-3 text-xs font-semibold text-muted-foreground">
                            No genres yet.
                        </p>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Total Copies</label>
                    <input x-model="form.total_copies" type="number" min="0" placeholder="1" class="{{ $field }}">
                    <p x-show="fieldError('total_copies')" x-cloak class="mt-1 text-xs font-semibold text-red-600 dark:text-red-400" x-text="fieldError('total_copies')"></p>
                </div>
            </div>

            <!-- Description (Bio Style text field) -->
            <div>
                <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Description</label>
                <textarea x-model="form.description" rows="4" placeholder="Brief summary of the book content..." class="{{ $field }}"></textarea>
            </div>

            @if($subjects->isNotEmpty())
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">Subjects &amp; Topics</label>
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        @foreach($subjects as $subject)
                            <div class="rounded-xl border border-border bg-slate-50/60 dark:bg-slate-900/40 p-3">
                                <label :class="form.subjects.includes({{ $subject->id }}) ? 'text-[#2f54eb]' : 'text-foreground'" class="flex cursor-pointer items-center gap-2 text-xs font-extrabold">
                                    <input type="checkbox" value="{{ $subject->id }}" x-model.number="form.subjects" class="h-3.5 w-3.5 rounded border-input text-primary focus:ring-ring">
                                    <span>{{ $subject->name }}</span>
                                </label>
                                @if($subject->children->isNotEmpty())
                                    <div class="mt-2 flex flex-wrap gap-1.5">
                                        @foreach($subject->children as $child)
                                            <label :class="form.subjects.includes({{ $child->id }}) ? 'border-[#2f54eb] bg-blue-50/50 dark:bg-blue-950/40 text-[#2f54eb]' : 'border-border text-muted-foreground'" class="flex cursor-pointer items-center gap-1 rounded-lg border px-2 py-1 text-[10px] font-bold transition">
                                                <input type="checkbox" value="{{ $child->id }}" x-model.number="form.subjects" class="h-3 w-3 rounded border-input text-primary focus:ring-ring">
                                                <span>{{ $child->name }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Physical Location -->
            <div class="rounded-2xl border border-border bg-slate-50 dark:bg-slate-900/50 p-5">
                <h3 class="text-xs font-bold text-foreground uppercase tracking-wider mb-4">Physical Location</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-1">Call Number</label>
                        <input x-model="form.call_number" placeholder="e.g. 813.54 HER" class="{{ $field }}">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-1">Shelf Section</label>
                        <input x-model="form.shelf_section" placeholder="e.g. Fiction, Technology" class="{{ $field }}">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-1">Row / Bay</label>
                        <input x-model="form.shelf_row" placeholder="e.g. F-A1" class="{{ $field }}">
                    </div>
                </div>
            </div>

            <!-- Stock Status Explanation Card -->
            <div class="rounded-2xl border border-border bg-slate-50 dark:bg-slate-900/50 p-5 mt-6">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-xs font-bold text-foreground uppercase tracking-wider">Stock Status</h3>
                    @if($editing)
                        @include('partials.stock-badge', ['book' => $book])
                    @else
                        <span class="inline-flex items-center gap-1 rounded-full bg-[#f1f3f4] text-[#3c4043] px-2.5 py-0.5 text-[9px] font-bold uppercase tracking-wider">
                            Auto-Computed
                        </span>
                    @endif
                </div>
                <p class="text-[11px] text-muted-foreground leading-relaxed">
                    The book's status is managed automatically from copy counts and stock shipments.
                </p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 mt-3 text-[10px] text-slate-600 dark:text-slate-400">
                    <div class="flex items-start gap-2">
                        <span class="mt-0.5 h-1.5 w-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                        <div>
                            <span class="font-bold text-foreground">Available:</span> Copies are ready to borrow.
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="mt-0.5 h-1.5 w-1.5 rounded-full bg-sky-500 shrink-0"></span>
                        <div>
                            <span class="font-bold text-foreground">New Arrival:</span> Copies were received in the last 30 days.
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="mt-0.5 h-1.5 w-1.5 rounded-full bg-indigo-500 shrink-0"></span>
                        <div>
                            <span class="font-bold text-foreground">Incoming:</span> A pending shipment is expected, with no copies currently available.
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="mt-0.5 h-1.5 w-1.5 rounded-full bg-amber-500 shrink-0"></span>
                        <div>
                            <span class="font-bold text-foreground">Checked Out:</span> The library owns copies, but none are currently available.
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="mt-0.5 h-1.5 w-1.5 rounded-full bg-red-500 shrink-0"></span>
                        <div>
                            <span class="font-bold text-foreground">Out of Stock:</span> No copies are available and no incoming shipment is scheduled.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submit and Cancel Buttons -->
            <div class="mt-6 flex items-center justify-end gap-3 border-t border-border pt-5">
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

<script>
function bookForm(bookId, isEditing) {
    return {
        bookId, isEditing, processing: false, cover: null, message: '', errors: {}, externalCoverUrl: '',
        metadataLoading: false,
        metadataStatus: '',
        metadataProgress: 0,
        metadataTimer: null,
        importProcessing: false,
        importMessage: '',
        importError: false,
        pendingImportedBook: null,
        coverUrl: @json($editing && $book->cover_image ? asset('storage/'.$book->cover_image) : null),
        genreOptions: @json($genreOptions),
        genreOpen: false,
        genreSearch: @json($book->genre ?? ''),
        genreFilter: '',
        publisherOptions: @json($publishers->map(fn($p) => ['id' => $p->id, 'name' => $p->name, 'name_lower' => strtolower($p->name)])),
        publisherOpen: false,
        publisherSearch: @json($editing && $book->publisher ? $book->publisher->name : ''),
        publisherFilter: '',
        yearPickerOpen: false,
        yearSearch: @json($book->published_year ?? ''),
        yearPickerStart: Number(@json($book->published_year ?? now()->year)) ? Math.max(1000, Math.min(Number(@json($book->published_year ?? now()->year)) - 5, Number(@json(now()->addYear()->year)) - 11)) : Number(@json(now()->year)) - 11,
        minYear: 1000,
        maxYear: Number(@json(now()->addYear()->year)),
        form: {
            title: @json($book->title ?? ''),
            author: @json($book->author ?? ''),
            author_ids: @json($editing ? $book->authors->pluck('id') : []),
            genre: @json($book->genre ?? ''),
            published_year: @json($book->published_year ?? ''),
            isbn: @json($book->isbn ?? ''),
            total_copies: @json($book->total_copies ?? 1),
            description: @json($book->description ?? ''),
            categories: @json($editing ? $book->categories->pluck('id') : []),
            subjects: @json($editing ? $book->subjects->pluck('id') : []),
            publisher_name: @json($editing && $book->publisher ? $book->publisher->name : ''),
            call_number: @json($book->call_number ?? ''),
            shelf_section: @json($book->shelf_section ?? ''),
            shelf_row: @json($book->shelf_row ?? ''),
        },
        get visibleYears() {
            return Array.from({ length: 12 }, (_, index) => this.yearPickerStart + index)
                .filter((year) => year >= this.minYear && year <= this.maxYear);
        },
        get yearPickerTitle() {
            if (this.form.published_year) {
                return this.form.published_year;
            }

            const years = this.visibleYears;
            return years.length ? years[0] + ' - ' + years[years.length - 1] : '';
        },
        fieldError(field) {
            return this.errors?.[field]?.[0] || '';
        },
        clampYearPickerStart(start) {
            const latestStart = Math.max(this.minYear, this.maxYear - 11);
            return Math.max(this.minYear, Math.min(start, latestStart));
        },
        openYearPicker() {
            const selectedYear = Number(this.form.published_year);
            if (selectedYear) {
                this.yearPickerStart = this.clampYearPickerStart(selectedYear - 5);
            }

            this.yearPickerOpen = true;
        },
        shiftYearRange(amount) {
            this.yearPickerStart = this.clampYearPickerStart(this.yearPickerStart + amount);
        },
        selectYear(year) {
            this.form.published_year = String(year);
            this.yearSearch = String(year);
            this.yearPickerOpen = false;
        },
        updateYearFromInput() {
            this.yearSearch = String(this.yearSearch).replace(/\D/g, '').slice(0, 4);

            if (this.yearSearch.length === 4) {
                const year = Number(this.yearSearch);
                if (year >= this.minYear && year <= this.maxYear) {
                    this.form.published_year = String(year);
                    this.yearPickerStart = this.clampYearPickerStart(year - 5);
                    return;
                }
            }

            this.form.published_year = '';
        },
        get filteredPublisherOptions() {
            const search = this.publisherFilter.trim().toLowerCase();
            if (!search) return this.publisherOptions;
            return this.publisherOptions.filter(p => p.name_lower.includes(search));
        },
        selectPublisher(pub) {
            if (!pub) return;
            this.form.publisher_name = pub.name || '';
            this.publisherSearch = pub.name || '';
            this.publisherFilter = '';
            this.publisherOpen = false;
        },
        get filteredGenreOptions() {
            const search = this.genreFilter.trim().toLowerCase();
            if (!search) {
                return this.genreOptions;
            }

            return this.genreOptions.filter((genre) => genre.toLowerCase().includes(search));
        },
        openGenreDropdown() {
            this.genreFilter = '';
            this.genreOpen = true;
        },
        selectGenre(genre) {
            if (!genre) return;
            this.form.genre = genre;
            this.genreSearch = genre;
            this.genreFilter = '';
            this.genreOpen = false;
        },
        applyImportedBook(book) {
            this.form.title = book.title || this.form.title;
            this.form.author = book.author || this.form.author;
            this.form.isbn = book.isbn || this.form.isbn;
            this.form.genre = book.genre || this.form.genre;
            this.genreSearch = this.form.genre || '';
            this.genreFilter = '';
            this.form.description = book.description || this.form.description;

            // Map publisher from import (may be keyed as 'publisher' or 'publisher_name')
            const importedPublisher = book.publisher || book.publisher_name || '';
            if (importedPublisher) {
                this.form.publisher_name = importedPublisher;
                this.publisherSearch = importedPublisher;
            }

            if (book.published_year) {
                const year = String(book.published_year).replace(/\D/g, '').slice(0, 4);
                if (year.length === 4) {
                    this.form.published_year = year;
                    this.yearSearch = year;
                    this.yearPickerStart = this.clampYearPickerStart(Number(year) - 5);
                }
            }
        },
        cancelImportedBook() {
            this.pendingImportedBook = null;
            this.importMessage = '';
            this.importError = false;
        },
        async submitImportedBook() {
            if (!this.pendingImportedBook) return;

            this.applyImportedBook(this.pendingImportedBook);
            this.pendingImportedBook = null;
            this.importError = false;

            if (!this.form.genre || !this.form.description) {
                this.importMessage = 'Generating missing genre and description...';
                const generated = await this.generateMetadataForCurrentBook({ onlyMissing: true });
                this.importMessage = generated
                    ? 'Imported book applied and missing details generated.'
                    : 'Imported book applied. Could not generate missing details.';
                this.importError = !generated;
                return;
            }

            this.importMessage = 'Imported book applied to the form.';
        },
        async pollImportedBooks(importId) {
            for (let attempt = 0; attempt < 24; attempt++) {
                await new Promise((resolve) => setTimeout(resolve, 2500));

                const { ok, data } = await api('/catalog/status/' + importId);
                if (!ok) {
                    throw new Error(data?.message || 'Could not check import status.');
                }

                if (data.status === 'completed') {
                    return data.books || [];
                }

                if (data.status === 'failed') {
                    throw new Error(data.error || 'AI could not extract book details from this PDF.');
                }
            }

            throw new Error('Import is still processing. Please try a smaller PDF or try again shortly.');
        },
        async importBookFromPdf(e) {
            const file = e.target.files[0];
            e.target.value = '';
            if (!file) return;

            this.importMessage = '';
            this.importError = false;

            const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
            if (!isPdf) {
                this.importMessage = 'Please select a PDF file.';
                this.importError = true;
                return;
            }

            if (file.size > 10 * 1048576) {
                this.importMessage = 'PDF files can be up to 10 MB.';
                this.importError = true;
                return;
            }

            this.importProcessing = true;
            this.importMessage = 'Extracting book details from PDF...';

            try {
                const fd = new FormData();
                fd.append('catalog', file);

                const { ok, data } = await api('/catalog/upload', { method: 'POST', body: fd });
                if (!ok) {
                    throw new Error(data?.message || 'Upload rejected.');
                }

                const books = await this.pollImportedBooks(data.import_id);
                if (!books.length) {
                    throw new Error('No book details were found in this PDF.');
                }

                this.pendingImportedBook = books[0];
                this.importError = false;
                this.importMessage = books.length > 1
                    ? 'Review the first extracted book below, then submit or cancel.'
                    : 'Review the imported book below, then submit or cancel.';
            } catch (error) {
                this.importError = true;
                this.importMessage = error.message || 'Could not import book details.';
            } finally {
                this.importProcessing = false;
            }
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
                if (k === 'categories' || k === 'subjects' || k === 'author_ids') {
                    (v || []).forEach(id => fd.append(k + '[]', id));
                }
                else if (v !== null && v !== '') {
                    fd.append(k, v);
                }
            });
            if (this.cover) fd.append('cover_image', this.cover);
            else if (this.externalCoverUrl) fd.append('cover_url', this.externalCoverUrl);
            if (this.isEditing) fd.append('_method', 'PUT');
            return fd;
        },
        async save() {
            this.processing = true; this.message = ''; this.errors = {};
            if (this.isEditing && !this.bookId) {
                this.processing = false;
                this.message = 'Could not identify the book being edited. Please reopen the edit page.';
                return;
            }

            const url = this.isEditing ? '/books/' + this.bookId : '/books';
            const { ok, data } = await api(url, { method: 'POST', body: this.buildData() });
            this.processing = false;
            if (ok) { 
                window.location = @json(route('books.index')); 
            }
            else { 
                this.errors = data?.errors || {};
                const errors = data?.errors ? Object.values(data.errors).flat() : [];
                this.message = errors[0] || data?.message || 'Please check the form for errors.'; 
            }
        },
        async autoFill() {
            if (!this.form.title || !this.form.author) { 
                this.message = 'Title and author are required to generate metadata.'; 
                return; 
            }
            await this.generateMetadataForCurrentBook();
        },
        async generateMetadataForCurrentBook({ onlyMissing = false } = {}) {
            if (!this.form.title || !this.form.author) {
                this.message = 'Title and author are required to generate metadata.';
                return false;
            }

            this.processing = true;
            this.metadataLoading = true;
            this.message = '';
            this.errors = {};
            this.metadataStatus = 'Searching Open Library and Wikipedia...';
            this.metadataProgress = 12;
            if (this.externalCoverUrl) {
                this.coverUrl = '';
                this.externalCoverUrl = '';
            }
            clearInterval(this.metadataTimer);
            this.metadataTimer = setInterval(() => {
                if (this.metadataProgress < 88) {
                    this.metadataProgress += this.metadataProgress < 50 ? 8 : 4;
                }
            }, 450);

            try {
                const { ok, data } = await api('/books/ai-generate', {
                    method: 'POST',
                    body: { title: this.form.title, author: this.form.author, isbn: this.form.isbn }
                });

                if (!ok || !data) {
                    throw new Error(data?.message || 'Could not find metadata for this book.');
                }

                this.form.genre = onlyMissing ? (this.form.genre || data.genre || '') : (data.genre || '');
                this.genreSearch = this.form.genre;
                this.genreFilter = '';
                this.form.description = onlyMissing ? (this.form.description || data.description || '') : (data.description || '');
                if (data.publisher_name && (!onlyMissing || !this.form.publisher_name || this.form.publisher_name === 'N/A')) {
                    this.form.publisher_name = data.publisher_name;
                    this.publisherSearch = data.publisher_name;
                    this.publisherFilter = '';
                }
                if (!this.isEditing && data.isbn && (!onlyMissing || !this.form.isbn)) {
                    this.form.isbn = data.isbn;
                }
                if (data.cover_url && !this.cover) {
                    this.coverUrl = data.cover_url;
                    this.externalCoverUrl = data.cover_url;
                }
                this.form.published_year = onlyMissing ? (this.form.published_year || data.published_year || '') : (data.published_year || '');
                this.yearSearch = this.form.published_year ? String(this.form.published_year) : '';
                if (this.form.published_year) {
                    this.yearPickerStart = this.clampYearPickerStart(Number(this.form.published_year) - 5);
                }
                this.metadataProgress = 100;
                this.metadataStatus = data.cover_url
                    ? 'Metadata and cover found. Review the fields, then save.'
                    : 'Metadata found. Review the fields, then save.';
                return true;
            } catch (error) {
                this.metadataStatus = 'Lookup stopped. Try checking the title, author, or ISBN.';
                this.message = error.message || 'Could not find metadata for this book.';
                return false;
            } finally {
                clearInterval(this.metadataTimer);
                this.metadataTimer = null;
                this.metadataLoading = false;
                this.processing = false;
            }
        }
    };
}
</script>
@endsection
