@extends('layouts.app')
@section('title', $book->title)

@section('content')
<div x-data="bookActions({{ $book->id }}, {{ $book->available_copies }})" class="pb-12">
    <!-- Top navigation & Breadcrumbs -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('books.index') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-border bg-card px-4 py-2.5 text-xs font-bold text-foreground hover:bg-accent transition-all duration-200 shadow-sm">
                <svg class="h-3.5 w-3.5 text-muted-foreground" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                <span>Back to Catalog</span>
            </a>
            <div class="flex items-center gap-1.5 text-xs font-bold text-muted-foreground">
                <a href="{{ route('books.index') }}" class="hover:text-foreground transition-colors">Catalog</a>
                <span class="text-muted-foreground/40 font-normal">&raquo;</span>
                @if($book->categories->first())
                    <a href="{{ route('books.index', ['category' => $book->categories->first()->slug]) }}" class="hover:text-primary transition-colors">
                        {{ $book->genre ?: 'General' }}
                    </a>
                @else
                    <span class="text-muted-foreground/80">{{ $book->genre ?: 'General' }}</span>
                @endif
                <span class="text-muted-foreground/40 font-normal">&raquo;</span>
                <span class="text-foreground truncate max-w-[120px] sm:max-w-[200px]">{{ $book->title }}</span>
            </div>
        </div>

        <div class="flex items-center gap-2">
            @auth
            <button @click="showReport = true" class="inline-flex items-center gap-1.5 text-xs font-bold text-muted-foreground/80 hover:text-rose-500 transition-colors py-1.5 px-3 rounded-lg hover:bg-rose-500/10">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span>Report Book</span>
            </button>
            @endauth
        </div>
    </div>

    <!-- Main Content Layout -->
    <div class="grid gap-8 lg:grid-cols-12 items-start">

        <!-- LEFT PANEL: Cover Card & Staff Actions -->
        <div class="lg:col-span-4 flex flex-col items-center">
            <!-- Glassmorphic Cover Frame with enhanced glow effect -->
            <div class="relative w-full aspect-[3/4] max-w-[300px] rounded-3xl border border-border/80 bg-gradient-to-br from-card/80 to-card/40 dark:from-card/40 dark:to-card/10 p-5 shadow-xl flex items-center justify-center overflow-hidden group backdrop-blur-sm">
                <div class="absolute -inset-10 bg-gradient-to-tr from-primary/20 via-blue-500/10 to-purple-500/10 opacity-70 blur-3xl group-hover:scale-110 transition-transform duration-700"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-black/5 to-transparent opacity-30 dark:opacity-10"></div>
                <div class="relative w-full h-full flex items-center justify-center z-10 transition-transform duration-300 group-hover:scale-[1.03]">
                    @include('partials.book-cover', [
                        'cover_image' => $book->cover_image,
                        'title' => $book->title,
                        'genre' => $book->genre,
                        'imgClass' => 'max-h-full max-w-full object-contain rounded-2xl shadow-lg border border-border/40'
                    ])
                </div>
            </div>

            <!-- Staff Actions (styled beautifully below cover) -->
            @if(auth()->check() && auth()->user()->isStaff())
                <div class="mt-6 grid w-full max-w-[300px] grid-cols-2 gap-3">
                    <a href="{{ route('books.edit', $book) }}" class="inline-flex min-w-0 items-center justify-center gap-1.5 rounded-xl border border-border bg-card px-3 py-3 text-xs font-bold text-foreground hover:bg-accent transition shadow-sm">
                        <svg class="h-4 w-4 text-muted-foreground" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                        </svg>
                        <span class="whitespace-nowrap">Edit Book</span>
                    </a>
                    <a href="{{ route('stock.index', $book) }}" class="inline-flex min-w-0 items-center justify-center gap-1.5 rounded-xl border border-border bg-card px-3 py-3 text-xs font-bold text-foreground hover:bg-accent transition shadow-sm">
                        <svg class="h-4 w-4 text-muted-foreground" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                        </svg>
                        <span class="whitespace-nowrap">Manage Copies</span>
                    </a>
                    
                    <a href="{{ route('borrows.index') . '?book_id=' . $book->id }}" class="col-span-2 inline-flex items-center justify-center gap-1.5 rounded-xl bg-gradient-to-r from-primary to-indigo-600 px-4 py-3 text-xs font-bold text-white shadow-md shadow-primary/20 hover:scale-[1.02] hover:shadow-primary/30 transition-all duration-200">
                        <x-icon name="borrows" class="h-4 w-4 text-white" />
                        <span>Issue This Book</span>
                    </a>

                    <button type="button" @click="deleteOpen = true" class="col-span-2 inline-flex items-center justify-center gap-1.5 rounded-xl border border-red-700 bg-red-600 px-4 py-3 text-xs font-bold text-white shadow-sm shadow-red-600/20 transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500/40">
                        <svg class="h-4 w-4 text-white/90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        Delete Book
                    </button>
                </div>
            @endif
        </div>

        <!-- RIGHT PANEL: Book Metadata, Availability, Actions & Tabs -->
        <div class="lg:col-span-8 space-y-6">

            <!-- Book Header Information Card -->
            <div class="rounded-2xl border border-border bg-card p-6 shadow-sm relative overflow-hidden">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <!-- Category Tag -->
                        <span class="block text-[10px] font-extrabold uppercase tracking-wider text-primary mb-2">
                            {{ $book->genre ?: 'General Literature' }}
                        </span>

                        <!-- Title & Authors -->
                        <h1 class="text-3xl font-extrabold text-foreground tracking-tight leading-tight font-serif">{{ $book->title }}</h1>
                        <p class="text-sm font-semibold text-muted-foreground mt-1.5">
                            by
                            @foreach($book->authors as $idx => $author)
                                <a href="{{ route('books.by-author', $author) }}" class="text-foreground font-bold hover:text-primary transition">{{ $author->name }}</a>@if($idx < $book->authors->count() - 1)<span class="text-muted-foreground">, </span>@endif
                            @endforeach
                            @if($book->authors->isEmpty())
                                <span class="text-foreground font-bold">{{ $book->author }}</span>
                            @endif
                        </p>

                        <!-- Rating Summary Row -->
                        <div class="mt-3 flex items-center gap-2.5 text-xs font-bold text-muted-foreground">
                            <span class="flex items-center gap-1 bg-amber-50 dark:bg-amber-950/30 text-amber-700 dark:text-amber-400 px-2 py-0.5 rounded-lg border border-amber-200/20">
                                <svg class="h-3.5 w-3.5 text-amber-500 fill-current" viewBox="0 0 20 20">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                </svg>
                                <span>{{ number_format($book->avg_rating, 1) }}</span>
                            </span>
                            <span>&bull;</span>
                            <span class="hover:text-foreground transition-colors cursor-pointer">{{ $book->review_count }} Reviews</span>
                        </div>

                        @if($book->subjects->isNotEmpty())
                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach($book->subjects as $subject)
                                    <a href="{{ route('books.index', ['subject' => $subject->slug]) }}"
                                       class="rounded-full bg-blue-50 dark:bg-blue-950/30 px-3 py-1 text-[10px] font-extrabold uppercase tracking-wider text-primary transition hover:bg-blue-100 dark:hover:bg-blue-900/40">
                                        {{ $subject->name }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <!-- Heart Wishlist Toggle Button -->
                    <button @click="toggleWishlist"
                            :title="wishlisted ? 'Remove from Wishlist' : 'Add to Wishlist'"
                            :class="wishlisted ? 'bg-rose-50/80 dark:bg-rose-950/20 border-rose-200 dark:border-rose-900/50 text-rose-500' : 'bg-card border-border text-muted-foreground hover:text-rose-500 hover:bg-rose-50/50'"
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border transition shadow-sm active:scale-95 duration-150">
                        <svg x-show="!wishlisted" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                        </svg>
                        <svg x-show="wishlisted" x-cloak class="h-5 w-5 text-rose-500 fill-current animate-[heartPop_0.25s_ease-out]" viewBox="0 0 24 24">
                            <path d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                        </svg>
                    </button>
                </div>

                <!-- Description Block -->
                <div class="mt-6 border-t border-border pb-2 pt-5">
                    <h3 class="text-[10px] font-bold text-muted-foreground uppercase tracking-wider mb-2 font-sans">About this book</h3>
                    <p class="text-xs sm:text-sm text-foreground/80 leading-relaxed font-sans font-medium">
                        {{ $book->description ?: 'No detailed description or AI metadata summary has been generated for this book yet.' }}
                    </p>
                </div>
            </div>

            <!-- Booking / Availability Status Row -->
            <div class="rounded-2xl border border-border bg-card p-5 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 relative overflow-hidden hover:shadow-md transition-shadow duration-300">
                <div class="flex items-center gap-3">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-primary/10 to-blue-500/10 border border-border/60">
                        <x-icon name="collection" class="h-5 w-5 text-primary" />
                    </div>
                    <div>
                        <p class="text-[9px] font-bold text-muted-foreground uppercase tracking-wider">Availability Status</p>
                        <div class="mt-1.5 flex items-center gap-2">
                            @include('partials.stock-badge', ['book' => $book])
                            <span class="text-xs font-extrabold text-foreground ml-1">
                                {{ $book->available_copies }} / {{ $book->total_copies }} copies
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:justify-end">
                    @if(auth()->check() && auth()->user()->isMember())
                        @php
                            $member = auth()->user()->member;
                            $hasActiveBorrow = $member && $member->borrows()
                                ->where('book_id', $book->id)
                                ->whereIn('status', [\App\Models\Borrow::STATUS_ACTIVE, \App\Models\Borrow::STATUS_OVERDUE])
                                ->exists();
                        @endphp
                        @if($member && $member->hasExpiredMembership())
                            <span class="rounded-xl bg-red-50 dark:bg-red-950/40 px-4 py-2.5 text-xs font-bold text-red-700 dark:text-red-400 border border-red-200 dark:border-red-900/50 shadow-sm">
                                Membership expired
                            </span>
                        @elseif(!$hasActiveBorrow)
                            <button @click="reserve" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-primary hover:bg-primary/90 px-5 py-3 text-xs font-extrabold text-white shadow-md hover:shadow-lg transition-all duration-200 active:scale-95">
                                <x-icon name="plus" class="h-4 w-4" />
                                Borrow Request
                            </button>
                        @else
                            <span class="rounded-xl bg-emerald-50 dark:bg-emerald-950/40 px-4 py-2.5 text-xs font-bold text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900/50 shadow-sm">
                                Currently Borrowed
                            </span>
                        @endif
                    @elseif(!auth()->check())
                        <a href="{{ route('login') }}" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-primary hover:bg-primary/90 px-4 py-2.5 text-xs font-bold text-white shadow-md hover:shadow-lg transition-all duration-200">
                            Sign in
                        </a>
                        <a href="{{ route('register') }}" class="rounded-xl border border-border bg-card hover:bg-accent px-4 py-2.5 text-xs font-bold text-foreground shadow-sm hover:shadow-md transition-all duration-200">
                            Create account
                        </a>
                    @endif
                </div>
            </div>

            <!-- Inline Success/Error Messages -->
            <div x-show="message" x-cloak class="rounded-xl px-4 py-3 text-xs font-bold border"
                 :class="error ? 'bg-rose-50 border-rose-200 text-rose-700 dark:bg-rose-950/20 dark:border-rose-900/30 dark:text-rose-400' : 'bg-emerald-50 border-emerald-200 text-emerald-700 dark:bg-emerald-950/20 dark:border-emerald-900/30 dark:text-emerald-400'">
                <p x-text="message"></p>
            </div>

            <!-- Tabbed Specifications / Details Layout -->
            <div class="rounded-2xl border border-border bg-card p-6 shadow-sm" x-data="{ activeTab: 'details' }">
                <!-- Sleek pill headers -->
                <div class="flex flex-wrap gap-1.5 border-b border-border pb-3.5">
                    <button @click="activeTab = 'details'"
                            :class="activeTab === 'details' ? 'bg-primary/10 text-primary' : 'hover:bg-accent text-muted-foreground'"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-bold uppercase tracking-wider transition-all duration-200">
                        Details
                    </button>
                    <button @click="activeTab = 'ai'"
                            :class="activeTab === 'ai' ? 'bg-primary/10 text-primary' : 'hover:bg-accent text-muted-foreground'"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-bold uppercase tracking-wider transition-all duration-200">
                        Cataloging
                    </button>
                    <button @click="activeTab = 'rules'"
                            :class="activeTab === 'rules' ? 'bg-primary/10 text-primary' : 'hover:bg-accent text-muted-foreground'"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-bold uppercase tracking-wider transition-all duration-200">
                        Borrow Rules
                    </button>
                </div>

                <!-- Tab Panels -->
                <div class="pt-5 text-sm text-foreground/80 leading-relaxed min-h-[100px]">
                    <!-- Tab: Details -->
                    <div x-show="activeTab === 'details'" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="flex justify-between border-b border-border/60 py-2.5 text-xs">
                            <span class="font-bold text-muted-foreground">ISBN</span>
                            <span class="font-mono text-foreground font-bold">{{ $book->isbn ?: 'Not Registered' }}</span>
                        </div>
                        <div class="flex justify-between border-b border-border/60 py-2.5 text-xs">
                            <span class="font-bold text-muted-foreground">Publication Year</span>
                            <span class="text-foreground font-bold">{{ $book->published_year ?: 'N/A' }}</span>
                        </div>
                        <div class="flex justify-between border-b border-border/60 py-2.5 text-xs sm:col-span-2">
                            <span class="font-bold text-muted-foreground">Connected Categories</span>
                            <div class="flex flex-wrap gap-1.5 justify-end">
                                @forelse($book->categories as $cat)
                                    <span class="rounded-lg bg-blue-50 dark:bg-blue-950/30 px-2 py-0.5 text-[9px] font-bold text-primary">{{ $cat->name }}</span>
                                @empty
                                    <span class="text-muted-foreground/60 font-semibold">No attached categories</span>
                                @endforelse
                            </div>
                        </div>
                        <div class="flex justify-between border-b border-border/60 py-2.5 text-xs sm:col-span-2">
                            <span class="font-bold text-muted-foreground">Publisher</span>
                            <span class="text-foreground font-bold">
                                @if($book->publisher)
                                    <a href="{{ route('books.by-publisher', $book->publisher) }}" class="hover:text-primary transition">{{ $book->publisher->name }}</a>
                                @else
                                    <span class="text-muted-foreground/60 font-semibold">Not recorded</span>
                                @endif
                            </span>
                        </div>
                        <div class="flex justify-between border-b border-border/60 py-2.5 text-xs sm:col-span-2">
                            <span class="font-bold text-muted-foreground">Subjects &amp; Topics</span>
                            <div class="flex flex-wrap gap-1.5 justify-end">
                                @forelse($book->subjects as $subject)
                                    <a href="{{ route('books.index', ['subject' => $subject->slug]) }}" class="rounded-lg bg-indigo-50 dark:bg-indigo-950/30 px-2 py-0.5 text-[9px] font-bold text-indigo-700 dark:text-indigo-300">{{ $subject->name }}</a>
                                @empty
                                    <span class="text-muted-foreground/60 font-semibold">No attached subjects</span>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <!-- Tab: Cataloging -->
                    <div x-show="activeTab === 'ai'" class="space-y-3 text-xs">
                        <div class="flex justify-between border-b border-border/60 py-2">
                            <span class="font-bold text-muted-foreground">Metadata Status</span>
                            <span class="font-extrabold uppercase tracking-wider {{ $book->ai_status === 'completed' ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-500' }}">{{ $book->ai_status ?: 'pending' }}</span>
                        </div>
                        <p class="text-muted-foreground font-sans leading-relaxed text-xs">
                            AI-driven metadata summary can automatically classification the material based on the book titles or ISBN registry records.
                        </p>
                    </div>

                    <!-- Tab: Rules -->
                    <div x-show="activeTab === 'rules'" class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-1.5 text-xs">
                        <div class="flex justify-between border-b border-border/60 py-2.5">
                            <span class="font-bold text-muted-foreground">Loan Duration</span>
                            <span class="font-bold text-foreground">14 days</span>
                        </div>
                        <div class="flex justify-between border-b border-border/60 py-2.5">
                            <span class="font-bold text-muted-foreground">Overdue Fine</span>
                            <span class="font-bold text-foreground">$0.50 / Day</span>
                        </div>
                        <div class="flex justify-between border-b border-border/60 py-2.5 sm:col-span-2">
                            <span class="font-bold text-muted-foreground">Restriction Threshold</span>
                            <span class="font-bold text-foreground">Fines exceeding $5.00 limit loans</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Custom Location & Copies Panel Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Location Info -->
                <div class="rounded-2xl border border-border bg-card p-5 shadow-sm">
                    <div class="flex items-center gap-1.5 text-xs font-bold text-muted-foreground uppercase tracking-wider mb-3">
                        <x-icon name="collection" class="h-4.5 w-4.5 text-primary" />
                        <span>Shelf Location</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div>
                            <span class="text-muted-foreground">Section</span>
                            <p class="font-bold text-foreground mt-0.5">{{ $book->shelf_section ?: 'Not assigned' }}</p>
                        </div>
                        <div>
                            <span class="text-muted-foreground">Row / Bay</span>
                            <p class="font-bold text-foreground mt-0.5">{{ $book->shelf_row ?: '—' }}</p>
                        </div>
                        <div class="col-span-2">
                            <span class="text-muted-foreground">Call Number</span>
                            <p class="font-bold font-mono text-foreground mt-0.5">{{ $book->call_number ?: 'Pending' }}</p>
                        </div>
                    </div>
                </div>

                <!-- Copies Count Info -->
                <div class="rounded-2xl border border-border bg-card p-5 shadow-sm">
                    <div class="flex items-center gap-1.5 text-xs font-bold text-muted-foreground uppercase tracking-wider mb-3">
                        <x-icon name="book" class="h-4.5 w-4.5 text-primary" />
                        <span>Copy Status</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div>
                            <span class="text-muted-foreground">Available Copies</span>
                            <p class="font-extrabold text-foreground mt-0.5 text-sm">{{ $book->available_copies }}</p>
                        </div>
                        <div>
                            <span class="text-muted-foreground">Total Inventory</span>
                            <p class="font-extrabold text-foreground mt-0.5 text-sm">{{ $book->total_copies }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Reviews & Rating Section -->
            <div class="rounded-2xl border border-border bg-card p-6 shadow-sm space-y-6 hover:shadow-md transition-shadow duration-300">
                <div class="flex items-center justify-between border-b border-border pb-3.5">
                    <div>
                        <h2 class="text-lg font-bold text-foreground font-serif tracking-tight">Reviews &amp; Ratings</h2>
                        <p class="text-[10px] text-muted-foreground mt-0.5 font-medium">{{ $book->review_count }} review{{ $book->review_count !== 1 ? 's' : '' }} &middot; {{ number_format($book->avg_rating, 1) }} avg rating</p>
                    </div>
                    @if(auth()->check() && auth()->user()->isMember())
                        @php
                            $member = auth()->user()->member;
                            $hasActiveBorrow = $member ? $member->borrows()
                                ->where('book_id', $book->id)
                                ->whereIn('status', [\App\Models\Borrow::STATUS_ACTIVE, \App\Models\Borrow::STATUS_OVERDUE])
                                ->exists() : false;
                            $hasReturnedBorrow = $member ? $member->borrows()
                                ->where('book_id', $book->id)
                                ->where('status', \App\Models\Borrow::STATUS_RETURNED)
                                ->exists() : false;
                        @endphp
                        @if($hasReturnedBorrow && !$hasActiveBorrow)
                            <button @click="showReview = !showReview" class="inline-flex items-center gap-1.5 rounded-xl bg-primary/10 text-primary hover:bg-primary/20 px-4 py-2.5 text-xs font-bold shadow-sm transition-all duration-200">
                                <x-icon name="plus" class="h-3.5 w-3.5" />
                                <span>Write a Review</span>
                            </button>
                        @elseif($hasActiveBorrow)
                            <span class="text-[10px] font-semibold text-muted-foreground italic">Review after returning</span>
                        @endif
                    @endif
                </div>

                <!-- Write Review panel -->
                @if(auth()->check() && auth()->user()->isMember())
                    <div x-show="showReview" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="rounded-2xl border border-primary/20 bg-gradient-to-br from-primary/[0.03] to-transparent p-5 space-y-4">
                        <div class="flex items-center gap-4">
                            <div>
                                <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">Rating</label>
                                <div class="flex items-center gap-1.5">
                                    @for($i = 1; $i <= 5; $i++)
                                        <button type="button" @click="rating = {{ $i }}"
                                                class="transition-all duration-150 transform hover:scale-110 focus:outline-none"
                                                :class="rating >= {{ $i }} ? 'text-amber-400' : 'text-slate-300 dark:text-slate-600'">
                                            <svg class="h-7 w-7 fill-current" viewBox="0 0 20 20">
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                            </svg>
                                        </button>
                                    @endfor
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-1.5">Your comments</label>
                            <textarea x-model="comment" rows="3" placeholder="Share your thoughts about this book..."
                                      class="block w-full rounded-xl border border-border bg-white dark:bg-slate-800 text-foreground px-3.5 py-2.5 text-xs font-medium focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary placeholder:text-muted-foreground/60 shadow-sm transition resize-none"></textarea>
                        </div>

                        <div class="flex justify-end gap-2">
                            <button @click="showReview = false" class="rounded-xl border border-border bg-card hover:bg-accent px-4 py-2 text-xs font-bold text-foreground transition">Cancel</button>
                            <button @click="submitReview" class="rounded-xl bg-primary hover:bg-primary/90 px-4 py-2 text-xs font-bold text-white shadow-sm transition">
                                Submit Review
                            </button>
                        </div>
                    </div>
                @endif

                <!-- Existing reviews list -->
                <div class="space-y-4">
                    @forelse($book->reviews as $review)
                        <div class="rounded-xl border border-border bg-gradient-to-r from-card/80 to-card/40 dark:from-slate-900/40 dark:to-slate-900/10 p-5 shadow-sm hover:shadow-md transition-shadow duration-200">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-primary/10 text-primary text-xs font-bold">{{ substr($review->member->user->name ?? 'M', 0, 1) }}</span>
                                    <div>
                                        <span class="text-xs font-bold text-foreground">{{ $review->member->user->name ?? 'Member' }}</span>
                                        <p class="text-[9px] text-muted-foreground font-medium">{{ $review->created_at->format('M j, Y') }}</p>
                                    </div>
                                </div>
                                <span class="flex items-center gap-1 bg-amber-50 dark:bg-amber-950/30 px-2.5 py-1 rounded-lg border border-amber-200/30">
                                    <svg class="h-3 w-3 text-amber-500 fill-current" viewBox="0 0 20 20">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                    </svg>
                                    <span class="text-[10px] font-extrabold text-amber-700 dark:text-amber-400">{{ $review->rating }}</span>
                                </span>
                            </div>
                            @if($review->comment)
                                <p class="mt-3.5 text-xs text-foreground/80 leading-relaxed bg-slate-50 dark:bg-slate-900/40 border border-border/60 rounded-xl p-3.5">
                                    {{ $review->comment }}
                                </p>
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-8">
                            <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-muted text-muted-foreground mb-3">
                                <x-icon name="sparkles" class="h-5 w-5" />
                            </span>
                            <p class="text-xs font-bold text-muted-foreground">No reviews submitted yet.</p>
                            <p class="text-[10px] text-muted-foreground/60 mt-1">Be the first to share your thoughts.</p>
                        </div>
                    @endforelse
                </div>
            </div>

        </div>
    </div>
@if(auth()->check() && auth()->user()->isStaff())
<div x-show="deleteOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
    <div class="absolute inset-0 bg-slate-900/60" @click="deleteOpen = false; confirmPassword = ''; deleteMessage = ''"></div>
    <div class="relative w-full max-w-md rounded-3xl bg-popover p-6 text-popover-foreground shadow-2xl border border-border"
         x-transition @keydown.escape.window="deleteOpen = false; confirmPassword = ''; deleteMessage = ''">
        <div class="flex items-start gap-4">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-red-50 dark:bg-red-950/20 text-red-600">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </span>
            <div class="min-w-0 flex-1">
                <h3 class="text-base font-bold text-foreground">Confirm Book Deletion</h3>
                <p class="mt-2 text-xs text-muted-foreground leading-relaxed">
                    Are you sure you want to delete <strong class="text-foreground">"{{ $book->title }}"</strong>? This action will permanently remove all borrows and reservations history. This process cannot be undone.
                </p>
            </div>
        </div>

        <div class="mt-5">
            <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">Verify current password</label>
            <input type="password" x-model="confirmPassword" placeholder="Enter password to confirm"
                   class="block w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-4 py-2.5 text-xs text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:border-red-500 focus:outline-none focus:ring-1 focus:ring-red-500 shadow-sm transition">
        </div>

        <div x-show="deleteMessage" x-text="deleteMessage" class="mt-4 rounded-xl border border-red-200 bg-red-50 p-3 text-xs font-semibold text-red-700 dark:border-red-900/30 dark:bg-red-950/20 dark:text-red-400"></div>

        <div class="mt-6 flex justify-end gap-2.5">
            <button type="button" @click="deleteOpen = false; confirmPassword = ''; deleteMessage = ''"
                    class="rounded-xl border border-border px-4 py-2.5 text-xs font-bold text-foreground hover:bg-accent transition shadow-sm">
                Cancel
            </button>
            <button type="button" @click="confirmDelete" :disabled="deleting || !confirmPassword"
                    class="rounded-xl bg-red-600 hover:bg-red-700 px-5 py-2.5 text-xs font-bold text-white shadow-sm transition disabled:opacity-50 flex items-center gap-1.5">
                <template x-if="deleting">
                    <x-icon name="spinner" class="h-3.5 w-3.5 animate-spin" />
                </template>
                <span>Permanently Delete</span>
            </button>
        </div>
    </div>
</div>
@endif

<!-- Beautiful Report Modal -->
<div x-show="showReport" x-cloak class="fixed inset-0 z-55 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
    <div @click.away="showReport = false" class="w-full max-w-md rounded-2xl bg-card border border-border p-6 shadow-xl space-y-4">
        <div class="flex items-center justify-between border-b border-border pb-3">
            <h3 class="font-serif font-bold text-lg text-foreground">Report Book</h3>
            <button @click="showReport = false" class="text-muted-foreground hover:text-foreground">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="space-y-3">
            <div>
                <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-1.5">Reason</label>
                <select x-model="reportReason" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 text-sm text-foreground focus:border-red-500 focus:outline-none focus:ring-1 focus:ring-red-500">
                    <option value="Damaged">Damaged / Poor Condition</option>
                    <option value="Incorrect Info">Incorrect Details / Info</option>
                    <option value="Missing Pages">Missing Pages</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-1.5">Details (Optional)</label>
                <textarea x-model="reportDetails" placeholder="Please specify the issue..." rows="3"
                          class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 text-sm text-foreground focus:border-red-500 focus:outline-none focus:ring-1 focus:ring-red-500"></textarea>
            </div>
        </div>

        <div x-show="reportMessage" x-text="reportMessage" :class="reportError ? 'text-red-700 dark:text-red-400 bg-red-50 dark:bg-red-900/20 border-red-200 dark:border-red-900/30' : 'text-emerald-750 bg-emerald-50 border-emerald-250'" class="p-3 rounded-xl border border-border bg-card text-foreground text-xs font-semibold"></div>

        <div class="flex justify-end gap-2 pt-2 border-t border-border">
            <button type="button" @click="showReport = false" class="rounded-xl border border-border bg-card px-4 py-2.5 text-xs font-bold text-foreground hover:bg-accent transition shadow-sm">
                Cancel
            </button>
            <button type="button" @click="submitReport" :disabled="reporting"
                    class="rounded-xl bg-red-600 hover:bg-red-700 disabled:opacity-50 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition">
                Submit Report
            </button>
        </div>
    </div>
</div>

</div>

<script>
function bookActions(bookId, available) {
    return {
        bookId, available, showReview: false, rating: 5, comment: '', message: '', error: false,
        showReport: false, reportReason: 'Damaged', reportDetails: '', reporting: false, reportMessage: '', reportError: false,
        deleteOpen: false, confirmPassword: '', deleting: false, deleteMessage: '',
        wishlisted: false,
        init() {
            const saved = JSON.parse(localStorage.getItem('wishlist') || '[]');
            this.wishlisted = saved.includes(this.bookId);
        },
        toggleWishlist() {
            let saved = JSON.parse(localStorage.getItem('wishlist') || '[]');
            if (this.wishlisted) {
                saved = saved.filter(id => id !== this.bookId);
            } else {
                saved.push(this.bookId);
            }
            localStorage.setItem('wishlist', JSON.stringify(saved));
            this.wishlisted = !this.wishlisted;
        },
        async reserve() {
            const { ok, data } = await api('/reservations', { method: 'POST', body: { book_id: this.bookId } });
            this.error = !ok;
            this.message = ok ? 'Borrow request submitted successfully!' : (data?.message || 'Could not submit request.');
            if (ok) { setTimeout(() => location.reload(), 1200); }
        },
        async submitReview() {
            const { ok, data } = await api('/reviews', { method: 'POST', body: { book_id: this.bookId, rating: this.rating, comment: this.comment } });
            this.error = !ok;
            this.message = ok ? 'Review submitted.' : (data?.message || 'Could not submit review.');
            if (ok) { this.showReview = false; setTimeout(() => location.reload(), 800); }
        },
        async submitReport() {
            this.reporting = true;
            this.reportMessage = '';
            this.reportError = false;

            const { ok, data } = await api(`/books/${this.bookId}/report`, {
                method: 'POST',
                body: { reason: this.reportReason, details: this.reportDetails }
            });

            this.reporting = false;
            this.reportError = !ok;
            this.reportMessage = ok ? 'Report submitted successfully. Thank you!' : (data?.message || 'Failed to submit report.');

            if (ok) {
                setTimeout(() => {
                    this.showReport = false;
                    this.reportReason = 'Damaged';
                    this.reportDetails = '';
                    this.reportMessage = '';
                }, 1500);
            }
        },
        async confirmDelete() {
            if (!this.confirmPassword) return;

            this.deleting = true;
            this.deleteMessage = '';

            const { ok, data, status } = await api(`/books/${this.bookId}`, {
                method: 'DELETE',
                body: { password: this.confirmPassword }
            });

            this.deleting = false;

            if (ok || status === 204) {
                window.location = '/books';
                return;
            }

            this.deleteMessage = data?.message || 'Could not delete book. Check your password and try again.';
        }
    };
}
</script>
@endsection
