@extends('layouts.app')
@section('title', 'Books')

@section('content')
@php $isStaff = auth()->user()->isStaff(); @endphp

<div x-data="bookCatalog()">
    <!-- Page Header (Match Products Title/Button layout) -->
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-foreground font-serif">Books Directory</h1>
            <p class="text-[11px] text-muted-foreground mt-0.5 font-medium font-sans">
                Review metadata records, search titles, and dispatch AI cataloging tasks.
            </p>
        </div>
        @if($isStaff)
            <a href="{{ route('books.create') }}"
               class="inline-flex items-center gap-1.5 rounded-xl bg-[#2f54eb] hover:bg-blue-600 px-3.5 py-2 text-xs font-bold text-white shadow-sm transition-all duration-200">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                Add Book
            </a>
        @endif
    </div>

    <!-- Search, Filters and Status Tabs Header (Matches Stock Management) -->
    <div class="flex flex-col gap-3 mb-4">
        <form method="GET" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <!-- Left inputs side -->
            <div class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-muted-foreground">
                        <x-icon name="search" class="h-3.5 w-3.5" />
                    </span>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by book name or ID..."
                           class="w-60 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 py-2 pl-9 pr-3 text-xs text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:border-[#2f54eb] focus:outline-none focus:ring-1 focus:ring-[#2f54eb] shadow-sm transition-all duration-200">
                </div>

                <button type="button" @click="showAdvancedFilters = !showAdvancedFilters" class="inline-flex items-center gap-1 rounded-xl border border-border bg-card px-3 py-2 text-xs font-bold text-foreground hover:bg-accent transition-all duration-200 shadow-sm">
                    <svg class="h-3.5 w-3.5 text-muted-foreground" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                    Filter
                </button>
            </div>

            <!-- Right status tabs side -->
            <div class="flex items-center rounded-xl bg-slate-100 dark:bg-slate-800 p-0.5 border border-border">
                <a href="{{ route('books.manage', array_merge(request()->query(), ['stock_status' => ''])) }}" 
                   class="rounded-lg px-3 py-1 text-xs font-bold transition-all duration-200 select-none {{ !request('stock_status') ? 'bg-white dark:bg-slate-900 text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">
                    All
                </a>
                <a href="{{ route('books.manage', array_merge(request()->query(), ['stock_status' => 'available'])) }}" 
                   class="rounded-lg px-3 py-1 text-xs font-bold transition-all duration-200 select-none {{ request('stock_status') === 'available' ? 'bg-white dark:bg-slate-900 text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">
                    Active
                </a>
                <a href="{{ route('books.manage', array_merge(request()->query(), ['stock_status' => 'upcoming'])) }}" 
                   class="rounded-lg px-3 py-1 text-xs font-bold transition-all duration-200 select-none {{ request('stock_status') === 'upcoming' ? 'bg-white dark:bg-slate-900 text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">
                    Drafts
                </a>
                <a href="{{ route('books.manage', array_merge(request()->query(), ['stock_status' => 'unavailable'])) }}" 
                   class="rounded-lg px-3 py-1 text-xs font-bold transition-all duration-200 select-none {{ request('stock_status') === 'unavailable' ? 'bg-white dark:bg-slate-900 text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">
                    Archived
                </a>
            </div>
        </form>

        <!-- Collapsible Advanced Filters Drawer (Matches Stock drawer layout) -->
        <div x-show="showAdvancedFilters" x-cloak class="p-3.5 rounded-xl border border-border bg-card space-y-3.5 shadow-sm transition-all duration-200">
            <form method="GET" class="grid grid-cols-1 sm:grid-cols-5 gap-3">
                @if(request('search')) <input type="hidden" name="search" value="{{ request('search') }}"> @endif
                @if(request('stock_status')) <input type="hidden" name="stock_status" value="{{ request('stock_status') }}"> @endif
                
                <div>
                    <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wider mb-1">Category</label>
                    <select name="category" onchange="this.form.submit()"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-xs text-foreground focus:border-[#2f54eb] focus:outline-none focus:ring-1 focus:ring-[#2f54eb] transition-all duration-200">
                        <option value="">All categories</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->slug }}" @selected(request('category') === $c->slug)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wider mb-1">Availability</label>
                    <select name="available" onchange="this.form.submit()"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-xs text-foreground focus:border-[#2f54eb] focus:outline-none focus:ring-1 focus:ring-[#2f54eb] transition-all duration-200">
                        <option value="">All books</option>
                        <option value="1" @selected(request('available'))>Available only</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wider mb-1">AI Status</label>
                    <select name="ai_status" onchange="this.form.submit()"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-xs text-foreground focus:border-[#2f54eb] focus:outline-none focus:ring-1 focus:ring-[#2f54eb] transition-all duration-200">
                        <option value="">All AI Statuses</option>
                        <option value="processing" @selected(request('ai_status') === 'processing')>Processing</option>
                        <option value="completed" @selected(request('ai_status') === 'completed')>Completed</option>
                        <option value="failed" @selected(request('ai_status') === 'failed')>Failed</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wider mb-1">Release Year</label>
                    <select name="date_filter" onchange="this.form.submit()"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-xs text-foreground focus:border-[#2f54eb] focus:outline-none focus:ring-1 focus:ring-[#2f54eb] transition-all duration-200">
                        <option value="">All Dates</option>
                        <option value="this_year" @selected(request('date_filter') === 'this_year')>Released This Year</option>
                        <option value="last_5_years" @selected(request('date_filter') === 'last_5_years')>Released Last 5 Years</option>
                        <option value="older" @selected(request('date_filter') === 'older')>Released Earlier</option>
                        <option value="added_this_month" @selected(request('date_filter') === 'added_this_month')>Added This Month</option>
                    </select>
                </div>

                @if(request('search') || request('category') || request('available') || request('stock_status') || request('ai_status') || request('date_filter'))
                    <div class="flex items-end">
                        <a href="{{ route('books.manage') }}" class="w-full text-center rounded-lg border border-border px-3 py-2 text-xs font-bold text-foreground hover:bg-accent transition-all duration-200">
                            Clear
                        </a>
                    </div>
                @endif
            </form>
        </div>
    </div>

    <!-- Two-Column Split Layout (Left Preview | Right Directory Table) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        
        <!-- Left Side: Interactive Preview Pane -->
        <div class="rounded-xl border border-border bg-card p-5 shadow-sm min-h-[350px] flex flex-col">
            <template x-if="activeBook">
                <div class="flex-1 flex flex-col justify-between">
                    <div>
                        <!-- Cover Image Box -->
                        <div class="relative w-full aspect-[3/4] max-w-[170px] mx-auto rounded-2xl bg-slate-50 dark:bg-slate-900 border border-border shadow-sm overflow-hidden flex items-center justify-center mb-4 transition-all duration-200">
                            <template x-if="activeBookCover">
                                <img :src="activeBookCover" class="h-full w-full object-contain p-1.5">
                            </template>
                            <template x-if="!activeBookCover">
                                <div class="flex flex-col items-center text-muted-foreground">
                                    <x-icon name="book" class="h-10 w-10 opacity-55" />
                                    <span class="text-[9px] font-bold uppercase tracking-wider mt-1">No Cover</span>
                                </div>
                            </template>
                        </div>

                        <!-- Book Meta Header -->
                        <div class="text-center mb-4">
                            <h2 class="text-base font-bold text-foreground font-serif tracking-tight leading-snug" x-text="activeBook.title"></h2>
                            <p class="text-xs text-muted-foreground mt-0.5 font-medium" x-text="activeBook.author"></p>
                        </div>

                        <div class="border-t border-border pt-3.5 space-y-2.5">
                            <!-- Specifications list -->
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-muted-foreground uppercase tracking-wider text-[9px]">Genre</span>
                                <span class="text-foreground font-medium" x-text="activeBook.genre || 'N/A'"></span>
                            </div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-muted-foreground uppercase tracking-wider text-[9px]">ISBN</span>
                                <span class="font-mono text-foreground font-semibold" x-text="activeBook.isbn ? '#' + activeBook.isbn : 'N/A'"></span>
                            </div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-muted-foreground uppercase tracking-wider text-[9px]">Release Year</span>
                                <span class="text-foreground font-medium" x-text="activeBook.published_year || 'N/A'"></span>
                            </div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-muted-foreground uppercase tracking-wider text-[9px]">Availability</span>
                                <span class="text-foreground font-bold" x-text="(activeBook.available_copies ?? 0) + ' avl / ' + (activeBook.total_copies ?? 0) + ' total'"></span>
                            </div>
                            
                            <!-- AI Sync status badge -->
                            <div class="flex items-center justify-between text-xs pt-1">
                                <span class="font-bold text-muted-foreground uppercase tracking-wider text-[9px]">AI Status</span>
                                <div>
                                    <template x-if="activeBook.ai_status === 'completed'">
                                        <span class="inline-flex items-center gap-1 rounded-full bg-[#e6f4ea] text-[#137333] px-2.5 py-0.5 text-[9px] font-bold uppercase tracking-wider">
                                            <span class="h-1 w-1 rounded-full bg-[#137333]"></span> Sync'd
                                        </span>
                                    </template>
                                    <template x-if="activeBook.ai_status === 'pending' || activeBook.ai_status === 'processing'">
                                        <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-400 px-2.5 py-0.5 text-[9px] font-bold uppercase tracking-wider">
                                            <span class="h-1 w-1 rounded-full bg-blue-500"></span> Processing
                                        </span>
                                    </template>
                                    <template x-if="activeBook.ai_status === 'failed'">
                                        <span class="inline-flex items-center gap-1 rounded-full bg-[#fce8e6] text-[#c5221f] px-2.5 py-0.5 text-[9px] font-bold uppercase tracking-wider">
                                            <span class="h-1 w-1 rounded-full bg-[#c5221f]"></span> Failed
                                        </span>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Options Action buttons -->
                    <div class="mt-6 space-y-2 pt-4 border-t border-border">
                        @if($isStaff)
                            <div class="flex gap-2">
                                <a :href="activeBookEditUrl" class="flex-1 text-center rounded-xl bg-slate-900 text-white dark:bg-white dark:text-slate-900 hover:opacity-95 px-3 py-2 text-xs font-bold transition shadow-sm">
                                    Edit Details
                                </a>
                                <a :href="activeBookStockUrl" class="flex-1 text-center rounded-xl border border-border bg-card hover:bg-accent px-3 py-2 text-xs font-bold text-foreground transition shadow-sm">
                                    Manage Stock
                                </a>
                            </div>
                            <a :href="activeBookShowUrl" class="block text-center rounded-xl border border-border bg-card hover:bg-accent px-4 py-2.5 text-xs font-bold text-foreground transition shadow-sm">
                                View Public Catalog Page
                            </a>
                        @else
                            <button @click="reserveActiveBook" :disabled="processing"
                                    class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#2f54eb] hover:bg-blue-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition disabled:opacity-50">
                                <template x-if="!processing">
                                    <span class="flex items-center gap-1.5">
                                        <x-icon name="bookmark" class="h-3.5 w-3.5" /> Borrow Request
                                    </span>
                                </template>
                                <template x-if="processing">
                                    <span class="flex items-center gap-1.5">
                                        <x-icon name="spinner" class="h-3.5 w-3.5 animate-spin" /> Processing...
                                    </span>
                                </template>
                            </button>
                            <a :href="activeBookShowUrl" class="block text-center rounded-xl border border-border bg-card hover:bg-accent px-4 py-2.5 text-xs font-bold text-foreground transition shadow-sm">
                                View Public Catalog Page
                            </a>
                            <!-- Messages alerts -->
                            <p x-show="message" x-text="message" x-cloak class="mt-2 rounded-lg border border-red-200 bg-red-50 dark:bg-red-950/20 px-3 py-2 text-[10px] font-bold text-red-650 dark:text-red-400"></p>
                            <p x-show="successMessage" x-text="successMessage" x-cloak class="mt-2 rounded-lg border border-emerald-250 bg-emerald-50 dark:bg-emerald-950/20 px-3 py-2 text-[10px] font-bold text-emerald-750 dark:text-emerald-400"></p>
                        @endif
                    </div>
                </div>
            </template>
            <template x-if="!activeBook">
                <div class="flex-1 flex flex-col items-center justify-center text-center p-4">
                    <x-icon name="book" class="h-8 w-8 text-muted-foreground opacity-45" />
                    <p class="text-xs text-muted-foreground mt-2 font-bold uppercase tracking-wider">No books registered</p>
                </div>
            </template>
        </div>

        <!-- Right Side: Directory Table -->
        <div class="lg:col-span-2 overflow-hidden rounded-xl border border-border bg-card text-card-foreground shadow-sm">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 dark:bg-slate-900 text-muted-foreground text-[10px] font-bold uppercase tracking-wider border-b border-border select-none">
                    <tr>
                        <th class="px-4 py-3">Product Name</th>
                        <th class="px-4 py-3">ID &amp; Date</th>
                        <th class="px-4 py-3">Price</th>
                        <th class="px-4 py-3">Stock</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($books as $book)
                        @php
                            $latestStock = $book->stocks->sortByDesc('created_at')->first();
                            $pendingStock = $book->stocks->where('status', 'pending')->first();
                            $displayStock = $pendingStock ?? $latestStock;
                        @endphp
                        <tr @click="activeId = {{ $book->id }}"
                            :class="activeId === {{ $book->id }} ? 'bg-[#f5f6ff] dark:bg-[#202740]' : 'hover:bg-slate-50/40 dark:hover:bg-slate-850/30'" 
                            class="transition-colors duration-150 ease-in-out cursor-pointer">
                            
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-6.5 shrink-0 items-center justify-center overflow-hidden rounded bg-slate-50 dark:bg-slate-900 border border-border text-muted-foreground shadow-sm">
                                        @include('partials.book-cover', [
                                            'cover_image' => $book->cover_image,
                                            'title' => $book->title,
                                            'genre' => $book->genre,
                                            'imgClass' => 'h-full w-full object-contain p-0.5'
                                        ])
                                    </div>
                                    <div class="min-w-0">
                                        <span class="font-bold text-slate-900 dark:text-white text-[13px] leading-snug truncate block max-w-[170px]">
                                            {{ $book->title }}
                                        </span>
                                        <p class="text-[10px] text-muted-foreground mt-0.5 truncate max-w-[150px]">{{ $book->genre ?: 'General Product' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="font-semibold text-slate-900 dark:text-white text-[11px]">
                                    #{{ $book->isbn ?: 'KMI662266' }}
                                </span>
                                <p class="text-[9px] text-muted-foreground mt-0.5">Jan 01, {{ $book->published_year ?: '2024' }}</p>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="font-bold text-slate-900 dark:text-white text-[11px]">
                                    $0.00
                                </span>
                                <p class="text-[9px] text-muted-foreground mt-0.5">Overdue: $0.50/day</p>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-[11px] font-bold text-slate-900 dark:text-white">
                                {{ number_format($book->available_copies) }} / {{ number_format($book->total_copies) }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($book->stock_status === 'available' || $book->stock_status === 'new')
                                    <span class="inline-flex items-center gap-1 rounded-full bg-[#e6f4ea] text-[#137333] px-2.5 py-0.5 text-[9px] font-bold uppercase tracking-wider">
                                        <span class="h-1 w-1 rounded-full bg-[#137333]"></span> Available
                                    </span>
                                @elseif($book->stock_status === 'upcoming')
                                    <span class="inline-flex items-center gap-1 rounded-full bg-[#f1f3f4] text-[#3c4043] px-2.5 py-0.5 text-[9px] font-bold uppercase tracking-wider">
                                        <span class="h-1 w-1 rounded-full bg-[#3c4043]"></span> Draft
                                    </span>
                                @elseif($book->available_copies === 0 && $book->total_copies > 0)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-[#fef7e0] text-[#b06000] px-2.5 py-0.5 text-[9px] font-bold uppercase tracking-wider">
                                        <span class="h-1 w-1 rounded-full bg-[#b06000]"></span> out Stock
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-[#fce8e6] text-[#c5221f] px-2.5 py-0.5 text-[9px] font-bold uppercase tracking-wider">
                                        <span class="h-1 w-1 rounded-full bg-[#c5221f]"></span> Unavailable
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-[11px] font-bold text-muted-foreground">
                                No books registered.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @if($books->hasPages())
                <div class="px-4 py-3 border-t border-border bg-card/30">
                    {{ $books->links() }}
                </div>
            @endif
        </div>

    </div>
</div>

<script>
function bookCatalog() {
    return {
        books: @json($books->items()),
        activeId: null,
        showAdvancedFilters: {{ (request('category') || request('ai_status') || request('date_filter')) ? 'true' : 'false' }},
        processing: false,
        message: '',
        successMessage: '',
        init() {
            if (this.books.length > 0) {
                this.activeId = this.books[0].id;
            }
        },
        get activeBook() {
            return this.books.find(b => b.id === this.activeId) || null;
        },
        get activeBookCover() {
            if (!this.activeBook) return null;
            return this.activeBook.cover_image ? '/storage/' + this.activeBook.cover_image : null;
        },
        get activeBookEditUrl() {
            return '/manage/books/' + this.activeId + '/edit';
        },
        get activeBookStockUrl() {
            return '/manage/books/' + this.activeId + '/stock';
        },
        get activeBookShowUrl() {
            return '/books/' + this.activeId;
        },
        async reserveActiveBook() {
            if (!this.activeId) return;
            this.processing = true;
            this.message = '';
            this.successMessage = '';
            
            const { ok, data } = await api('/reservations', {
                method: 'POST',
                body: { book_id: this.activeId }
            });
            
            this.processing = false;
            if (ok) {
                this.successMessage = 'Borrow request submitted successfully!';
                setTimeout(() => { location.reload(); }, 1200);
            } else {
                this.message = data?.message || 'Could not request borrow. Please check eligibility.';
            }
        }
    }
}
</script>
@endsection
