@extends('layouts.app')
@section('title', $book->title)

@section('content')
<div x-data="bookActions({{ $book->id }}, {{ $book->available_copies }})">
<!-- Top navigation and Breadcrumbs -->
<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div class="flex items-center gap-3">
        <a href="{{ route('books.index') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-border bg-card px-3.5 py-2 text-xs font-semibold text-foreground hover:bg-accent transition shadow-sm">
            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
            <span>Back</span>
        </a>
        <div class="flex items-center gap-1.5 text-xs font-semibold text-muted-foreground">
            <a href="{{ route('books.index') }}" class="hover:text-foreground transition">Catalogue</a>
            <span>&raquo;</span>
            @if($book->categories->first())
                <a href="{{ route('books.index', ['category' => $book->categories->first()->slug]) }}" class="hover:text-[#2f54eb] hover:underline transition">
                    {{ $book->genre ?: 'General' }}
                </a>
            @else
                <span class="hover:text-foreground transition">{{ $book->genre ?: 'General' }}</span>
            @endif
            <span>&raquo;</span>
            <span class="text-foreground font-bold truncate max-w-[120px] sm:max-w-[200px]">{{ $book->title }}</span>
        </div>
    </div>
    
    <div class="flex items-center gap-2">
        @auth
        <button @click="showReport = true" class="inline-flex items-center gap-1.5 text-xs font-bold text-muted-foreground/80 hover:text-red-500 transition shadow-none border-none bg-transparent">
            <svg class="h-4 w-4 text-muted-foreground hover:text-red-500 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <span>Report Book</span>
        </button>
        @endauth
    </div>
</div>

<div class="mt-4 grid gap-8 lg:grid-cols-12">
    
    <!-- Left Column (Product Image & Thumbnails) - 5 columns -->
    <div class="lg:col-span-5 flex flex-col items-center">
        <!-- Main Image Card -->
        <div class="relative w-full aspect-[3/4] max-w-[280px] rounded-3xl bg-slate-50 dark:bg-slate-900 border border-slate-100/60 dark:border-slate-800 shadow-lg overflow-hidden flex items-center justify-center">
            @include('partials.book-cover', [
                'cover_image' => $book->cover_image,
                'title' => $book->title,
                'genre' => $book->genre,
                'imgClass' => 'max-h-full max-w-full object-contain p-4'
            ])
        </div>

        <!-- Staff Quick Action Controls -->
        @if(auth()->check() && auth()->user()->isStaff())
            <div class="mt-6 w-full max-w-[280px] flex gap-3">
                <a href="{{ route('books.edit', $book) }}" class="flex-1 text-center rounded-xl bg-slate-100 dark:bg-slate-800 border border-border px-4 py-2.5 text-xs font-bold text-foreground hover:bg-accent transition shadow-sm">
                    Edit Details
                </a>
                <a href="{{ route('stock.index', $book) }}" class="flex-1 text-center rounded-xl bg-slate-100 dark:bg-slate-800 border border-border px-4 py-2.5 text-xs font-bold text-foreground hover:bg-accent transition shadow-sm">
                    Manage Stock
                </a>
            </div>
        @endif
    </div>

    <!-- Right Column (Product Information & Actions) - 7 columns -->
    <div class="lg:col-span-7 flex flex-col">
        <!-- Genre / Category Tag -->
        <div>
            <span class="rounded-full bg-slate-100 dark:bg-slate-800 px-3 py-1 text-xs font-bold text-slate-600 dark:text-slate-300">
                {{ $book->genre ?: 'General Literature' }}
            </span>
        </div>

        <!-- Title & Wishlist Button -->
        <div class="mt-3 flex items-start justify-between gap-4">
            <div>
                <h1 class="text-3xl font-extrabold text-foreground tracking-tight font-serif">{{ $book->title }}</h1>
                <p class="text-sm font-semibold text-muted-foreground mt-0.5">by <span class="text-slate-700 dark:text-slate-300 font-bold">{{ $book->author }}</span></p>
            </div>
            
            <button @click="toggleWishlist"
                    :title="wishlisted ? 'Remove from Wishlist' : 'Add to Wishlist'"
                    :class="wishlisted ? 'bg-red-50/80 border-red-200 text-red-500 dark:bg-red-950/40 dark:border-red-900/50' : 'bg-card border-border text-muted-foreground hover:text-red-500 hover:bg-red-50/50'"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border transition shadow-sm active:scale-90 duration-150">
                <!-- Outlined heart (not wishlisted) -->
                <svg x-show="!wishlisted" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                </svg>
                <!-- Filled heart (wishlisted) -->
                <svg x-show="wishlisted" x-cloak class="h-5 w-5 text-red-500 animate-[heartPop_0.25s_ease-out]" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                </svg>
            </button>
        </div>

        <!-- Ratings & Reviews Header -->
        <div class="mt-2.5 flex items-center gap-2 text-xs font-semibold text-muted-foreground">
            <span class="flex items-center gap-0.5">
                <svg class="h-4 w-4 text-amber-400" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                </svg>
                <span class="text-foreground font-bold">{{ number_format($book->avg_rating, 1) }}</span>
            </span>
            <span>&bull;</span>
            <span class="hover:underline cursor-pointer">{{ $book->review_count }} Reviews</span>
        </div>

        <!-- Description Paragraph -->
        <div class="mt-4">
            <p class="text-sm text-foreground/80 leading-relaxed font-sans">
                {{ $book->description ?: 'No detailed description or AI metadata summary has been generated for this book yet.' }}
            </p>
        </div>

        <!-- Availability Status Bar & Action (Match layout) -->
        <div class="mt-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-slate-50 dark:bg-slate-900/60 p-4 border border-border/80">
            <div>
                <p class="text-xs font-bold text-muted-foreground uppercase tracking-wider">Status</p>
                <div class="mt-1 flex items-center gap-2">
                    @include('partials.stock-badge', ['status' => $book->stock_status])
                    <span class="text-sm font-bold text-foreground">
                        {{ $book->available_copies }} copies left
                    </span>
                </div>
            </div>
            
            <div class="flex items-center gap-2">
                @if(auth()->check() && auth()->user()->isMember())
                    @php
                        $member = auth()->user()->member;
                        $hasActiveBorrow = $member && $member->borrows()
                            ->where('book_id', $book->id)
                            ->whereIn('status', [\App\Models\Borrow::STATUS_ACTIVE, \App\Models\Borrow::STATUS_OVERDUE])
                            ->exists();
                    @endphp
                    @if(!$hasActiveBorrow)
                        <button @click="reserve" class="rounded-xl bg-[#2f54eb] hover:bg-blue-600 px-6 py-2.5 text-xs font-bold text-white shadow-sm transition">
                            Borrow Request
                        </button>
                    @else
                        <span class="rounded-xl bg-emerald-50 dark:bg-emerald-950/40 px-4 py-2.5 text-xs font-bold text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900/50">
                            Currently Borrowed
                        </span>
                    @endif
                @elseif(!auth()->check())
                    <a href="{{ route('login') }}" class="rounded-xl bg-[#2f54eb] hover:bg-blue-600 px-6 py-2.5 text-xs font-bold text-white shadow-sm transition">
                        Sign in to Borrow
                    </a>
                @else
                    <span class="text-xs font-bold text-muted-foreground">Log in as Member to borrow</span>
                @endif
            </div>
        </div>

        <!-- Inline success/error message display -->
        <p x-show="message" x-text="message" x-cloak class="mt-3 text-xs font-bold" :class="error ? 'text-red-600' : 'text-green-700'"></p>

        <!-- Formats / Editions swatches -->
        <div class="mt-6">
            <p class="text-xs font-bold text-muted-foreground uppercase tracking-wider">Available Editions</p>
            <div class="mt-2.5 flex flex-wrap gap-2">
                <span class="rounded-xl border border-[#2f54eb] bg-blue-50/50 dark:bg-blue-950/40 px-3.5 py-2 text-xs font-bold text-[#2f54eb] shadow-sm select-none">
                    Paperback Edition
                </span>
                <span class="rounded-xl border border-border px-3.5 py-2 text-xs font-bold text-muted-foreground select-none">
                    Hardcover Edition
                </span>
                <span class="rounded-xl border border-border px-3.5 py-2 text-xs font-bold text-muted-foreground select-none">
                    EPUB / E-Book
                </span>
            </div>
        </div>

        <!-- Tabbed Container Section (Alpine.js driven) -->
        <div class="mt-8" x-data="{ activeTab: 'details' }">
            <!-- Tab Headers -->
            <div class="flex border-b border-border">
                <button @click="activeTab = 'details'" :class="activeTab === 'details' ? 'border-[#2f54eb] text-foreground' : 'border-transparent text-muted-foreground'" class="border-b-2 px-4 py-2.5 text-xs font-bold uppercase tracking-wider transition">
                    Book Specs
                </button>
                <button @click="activeTab = 'ai'" :class="activeTab === 'ai' ? 'border-[#2f54eb] text-foreground' : 'border-transparent text-muted-foreground'" class="border-b-2 px-4 py-2.5 text-xs font-bold uppercase tracking-wider transition">
                    AI Auto-Cataloger
                </button>
                <button @click="activeTab = 'rules'" :class="activeTab === 'rules' ? 'border-[#2f54eb] text-foreground' : 'border-transparent text-muted-foreground'" class="border-b-2 px-4 py-2.5 text-xs font-bold uppercase tracking-wider transition">
                    Borrow Policy
                </button>
            </div>

            <!-- Tab Panels -->
            <div class="py-4 text-sm text-foreground/80 leading-relaxed min-h-[120px]">
                <!-- Tab: Specs -->
                <div x-show="activeTab === 'details'" class="space-y-2">
                    <div class="flex justify-between border-b border-border/50 py-1.5 text-xs">
                        <span class="font-semibold text-muted-foreground">ISBN</span>
                        <span class="font-mono text-foreground font-bold">{{ $book->isbn ?: 'Not Registered' }}</span>
                    </div>
                    <div class="flex justify-between border-b border-border/50 py-1.5 text-xs">
                        <span class="font-semibold text-muted-foreground">Published Year</span>
                        <span class="text-foreground font-bold">{{ $book->published_year ?: 'N/A' }}</span>
                    </div>
                    <div class="flex justify-between border-b border-border/50 py-1.5 text-xs">
                        <span class="font-semibold text-muted-foreground">Connected Categories</span>
                        <div class="flex flex-wrap gap-1">
                            @forelse($book->categories as $cat)
                                <span class="rounded bg-primary/10 px-1.5 py-0.5 text-[9px] font-bold text-primary">{{ $cat->name }}</span>
                            @empty
                                <span class="text-muted-foreground/60">No attached categories</span>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Tab: AI Auto-Cataloger -->
                <div x-show="activeTab === 'ai'" class="space-y-2 text-xs">
                    <div class="flex justify-between border-b border-border/50 py-1.5">
                        <span class="font-semibold text-muted-foreground">AI Meta Sync Status</span>
                        <span class="font-bold uppercase tracking-wider {{ $book->ai_status === 'completed' ? 'text-emerald-600' : 'text-amber-500' }}">{{ $book->ai_status ?: 'pending' }}</span>
                    </div>
                    <p class="text-muted-foreground leading-relaxed">
                        Our smart LLM model auto-fills descriptive indices, genre tags, and references when a book cover, title, or catalog item is uploaded without custom fields.
                    </p>
                </div>

                <!-- Tab: Rules -->
                <div x-show="activeTab === 'rules'" class="space-y-2 text-xs">
                    <div class="flex justify-between border-b border-border/50 py-1.5">
                        <span class="font-semibold text-muted-foreground">Standard Loan Limit</span>
                        <span class="font-bold text-foreground">14 Days max</span>
                    </div>
                    <div class="flex justify-between border-b border-border/50 py-1.5">
                        <span class="font-semibold text-muted-foreground">Overdue fine rate</span>
                        <span class="font-bold text-foreground">$0.50 / Day</span>
                    </div>
                    <div class="flex justify-between border-b border-border/50 py-1.5">
                        <span class="font-semibold text-muted-foreground">Block threshold</span>
                        <span class="font-bold text-foreground">Pending fines above $5.00</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Custom Grid Details Cards (Match Size/Material layout) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
            <div class="rounded-2xl border border-border bg-card p-4 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center gap-1.5 text-xs font-bold text-muted-foreground uppercase tracking-wider">
                        <svg class="h-4 w-4 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        Copy Format
                    </div>
                    <div class="mt-2.5 grid grid-cols-2 gap-2 text-xs">
                        <div>
                            <span class="text-muted-foreground">Weight</span>
                            <p class="font-bold text-foreground mt-0.5">340 grams</p>
                        </div>
                        <div>
                            <span class="text-muted-foreground">Pages</span>
                            <p class="font-bold text-foreground mt-0.5">Est. 320 pages</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-border bg-card p-4 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center gap-1.5 text-xs font-bold text-muted-foreground uppercase tracking-wider">
                        <svg class="h-4 w-4 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                        </svg>
                        Material Quality
                    </div>
                    <div class="mt-2.5 grid grid-cols-2 gap-2 text-xs">
                        <div>
                            <span class="text-muted-foreground">Cover type</span>
                            <p class="font-bold text-foreground mt-0.5">Hardcover cloth</p>
                        </div>
                        <div>
                            <span class="text-muted-foreground">Paper type</span>
                            <p class="font-bold text-foreground mt-0.5">Acid-free paper</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Reviews & Rating Section -->
        <div class="mt-8 border-t border-border pt-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-bold text-foreground tracking-tight">Reviews &amp; Ratings</h2>
                @if(auth()->check() && auth()->user()->isMember())
                    <button @click="showReview = !showReview" class="rounded-xl bg-slate-100 dark:bg-slate-800 border border-border px-4 py-2 text-xs font-bold text-foreground hover:bg-accent transition shadow-sm">
                        Write a Review
                    </button>
                @endif
            </div>

            <!-- Write review panel -->
            @if(auth()->check() && auth()->user()->isMember())
                <div x-show="showReview" x-cloak class="mb-6 rounded-2xl border border-border p-5 bg-card text-card-foreground shadow-sm transition-all duration-300">
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Rating</label>
                    <select x-model="rating" class="mt-1.5 block w-40 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3.5 py-2.5 text-sm focus:border-[#2f54eb] focus:outline-none focus:ring-1 focus:ring-[#2f54eb] shadow-sm transition">
                        @for($i=1;$i<=5;$i++)<option value="{{ $i }}">{{ $i }} stars</option>@endfor
                    </select>
                    
                    <textarea x-model="comment" rows="3" placeholder="Write an optional review comment..."
                              class="mt-3 block w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white px-3.5 py-2.5 text-sm focus:border-[#2f54eb] focus:outline-none focus:ring-1 focus:ring-[#2f54eb] placeholder:text-muted-foreground/60 shadow-sm transition"></textarea>
                    
                    <button @click="submitReview" class="mt-3 rounded-xl bg-[#2f54eb] px-5 py-2.5 text-xs font-bold text-white transition hover:bg-blue-600 shadow-sm">
                        Submit Review
                    </button>
                </div>
            @endif

            <!-- Existing reviews list -->
            <div class="space-y-4">
                @forelse($book->reviews as $review)
                    <div class="rounded-2xl border border-border bg-card text-card-foreground p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-bold text-foreground">{{ $review->member->user->name ?? 'Member' }}</span>
                            <span class="flex items-center gap-0.5">
                                @for($i = 1; $i <= 5; $i++)
                                    <svg class="h-4 w-4 {{ $i <= $review->rating ? 'text-amber-400' : 'text-slate-200 dark:text-slate-700' }}" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                    </svg>
                                @endfor
                            </span>
                        </div>
                        <p class="text-xs text-muted-foreground mt-1">{{ $review->created_at->format('M j, Y') }}</p>
                        @if($review->comment)
                            <p class="mt-3 text-sm text-foreground/80 leading-relaxed bg-slate-50 dark:bg-slate-900/60 border border-border/80 rounded-xl p-3.5">
                                {{ $review->comment }}
                            </p>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-muted-foreground font-semibold py-4 text-center">No reviews submitted yet.</p>
                @endforelse
            </div>
        </div>

    </div>
</div>

<!-- Beautiful Report Modal -->
<div x-show="showReport" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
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

        <div x-show="reportMessage" x-text="reportMessage" :class="reportError ? 'text-red-655 bg-red-50 border-red-200' : 'text-emerald-750 bg-emerald-50 border-emerald-250'" class="p-3 rounded-xl border text-xs font-semibold"></div>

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
        }
    };
}
</script>
@endsection
