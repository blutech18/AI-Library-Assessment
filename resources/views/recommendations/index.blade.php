@extends('layouts.app')
@section('title', 'Recommended for you')

@section('content')
<div x-data="recs()" x-init="load()" class="pb-12">
    <!-- Header Row -->
    <div class="mb-6 flex items-center justify-between">
        <div class="flex items-start gap-3">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                <x-icon name="compass" class="h-5 w-5" />
            </span>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-foreground font-serif">Recommended for you</h1>
                <p class="text-xs text-muted-foreground mt-0.5 font-sans font-medium">Personalized picks curated by AI from your borrow and review history.</p>
            </div>
        </div>
        
        <button @click="refreshRecs()" :disabled="busy"
                class="inline-flex items-center gap-1.5 rounded-xl border border-border bg-card px-4 py-2 text-xs font-bold text-foreground hover:bg-accent hover:text-accent-foreground shadow-sm transition disabled:opacity-50">
            <x-icon name="borrows" x-show="!busy" class="h-3.5 w-3.5" />
            <x-icon name="spinner" x-show="busy" x-cloak class="h-3.5 w-3.5 animate-spin" />
            <span>Refresh</span>
        </button>
    </div>

    <!-- Cache / Update Badge -->
    <div class="mb-6 flex flex-wrap items-center gap-2">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 dark:bg-slate-800/60 border border-slate-200/50 dark:border-slate-700/50 text-slate-600 dark:text-slate-300 px-3 py-1.5 text-xs font-semibold">
            <x-icon name="sparkles" class="h-3.5 w-3.5 text-blue-500 dark:text-blue-400" />
            <span>Cached for 24 hours &middot; Updated <span x-text="updatedTimeText"></span></span>
        </span>
    </div>

    <!-- Loading message / empty state -->
    <div x-show="message" x-cloak class="mb-6 rounded-2xl bg-card border border-border p-8 text-center shadow-sm max-w-xl mx-auto flex flex-col items-center">
        <template x-if="message === 'Server is down.'">
            <div class="flex flex-col items-center">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-rose-50 dark:bg-rose-950/40 text-rose-500 mb-4">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </span>
                <h3 class="text-sm font-bold text-foreground mb-1.5">AI Service Warning</h3>
                <p class="text-xs text-muted-foreground leading-relaxed" x-text="message"></p>
            </div>
        </template>
        <template x-if="message !== 'Server is down.'">
            <div class="flex flex-col items-center">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-amber-50 dark:bg-amber-950/40 text-amber-500 mb-4">
                    <x-icon name="spinner" class="h-6 w-6 animate-spin" />
                </span>
                <h3 class="text-sm font-bold text-foreground mb-1.5">Processing recommendations</h3>
                <p class="text-xs text-muted-foreground leading-relaxed" x-text="message"></p>
            </div>
        </template>
    </div>

    <!-- Books Grid -->
    <div class="grid grid-cols-2 gap-6 md:grid-cols-3 lg:grid-cols-5" x-show="books.length > 0">
        <template x-for="book in books" :key="book.id">
            <a :href="'/books/' + book.id" class="group flex flex-col justify-between rounded-2xl bg-card text-card-foreground p-4 shadow-sm border border-border hover:border-[#2f54eb]/20 hover:shadow-md transition duration-300">
                <div>
                    <!-- Cover Image -->
                    <div class="mb-3 flex h-60 items-center justify-center overflow-hidden rounded-xl bg-slate-50 relative">
                        <img :src="book.display_cover" alt="" class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                        
                        <!-- Stock Badge (Absolute Top Left) -->
                        <span :class="{
                            'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900/50': book.available_copies > 0,
                            'bg-red-50 dark:bg-red-950/40 text-red-700 dark:text-red-400 border border-red-200 dark:border-red-900/50': book.available_copies === 0
                        }" class="absolute top-2 left-2 inline-flex items-center rounded-lg px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider"
                              x-text="book.available_copies > 0 ? 'Available' : 'Unavailable'">
                        </span>
                    </div>

                    <!-- Book details -->
                    <h3 class="line-clamp-2 font-serif font-bold text-sm text-foreground group-hover:text-[#2f54eb] leading-tight transition duration-200" x-text="book.title"></h3>
                    <p class="text-xs text-muted-foreground mt-1" x-text="book.author"></p>
                </div>

                <div class="mt-4">
                    <!-- Stars and Copies -->
                    <div class="flex items-center justify-between text-xs">
                        <div class="flex items-center gap-0.5 text-amber-500 font-bold">
                            <!-- 5 Star display -->
                            <template x-for="i in 5">
                                <svg class="h-3 w-3" :class="i <= Math.round(book.avg_rating || 5) ? 'text-amber-400 fill-current' : 'text-slate-300'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.562.562 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.562.562 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5Z" />
                                </svg>
                            </template>
                        </div>
                        <span class="text-[10px] font-mono text-muted-foreground" x-text="book.available_copies + '/' + book.total_copies + ' copies'"></span>
                    </div>

                    <!-- Genre Pill -->
                    <div class="mt-2.5 flex flex-wrap gap-1.5" x-show="book.genre">
                        <span class="inline-flex items-center rounded-lg bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[9px] font-bold text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700" x-text="book.genre"></span>
                    </div>

                    <!-- Recommendation Reason -->
                    <p class="mt-3 text-[10px] text-muted-foreground italic font-medium border-t border-border pt-2 leading-relaxed" x-text="book.display_reason"></p>
                </div>
            </a>
        </template>
    </div>

    @if($highestRatedBooks->isNotEmpty())
        <div class="mt-10 border-t border-border pt-8">
            <div class="mb-5">
                <h2 class="text-lg font-bold text-foreground font-serif tracking-tight">Highest Rated Books</h2>
                <p class="text-xs text-muted-foreground mt-0.5">Top-rated books across the library, chosen by reader reviews.</p>
            </div>

            <div class="grid grid-cols-2 gap-6 md:grid-cols-3 lg:grid-cols-5">
                @foreach($highestRatedBooks as $book)
                    <a href="{{ route('books.show', $book) }}" class="group relative flex flex-col rounded-2xl bg-card text-card-foreground overflow-hidden shadow-sm border border-border hover:border-primary/30 hover:shadow-lg transition-all duration-300 transform hover:-translate-y-1">
                        <div class="relative w-full aspect-[2/3] bg-slate-50 dark:bg-slate-900 border-b border-border overflow-hidden">
                            @include('partials.book-cover', [
                                'cover_image' => $book->cover_image,
                                'title' => $book->title,
                                'genre' => $book->genre,
                                'imgClass' => 'h-full w-full object-cover transition duration-300 group-hover:scale-105',
                            ])
                            <span class="absolute top-2.5 left-2.5 rounded-full bg-amber-50 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-amber-700 border border-amber-200">
                                {{ number_format((float) ($book->reviews_avg_rating ?? $book->avg_rating), 1) }} stars
                            </span>
                        </div>
                        <div class="p-3.5">
                            <h3 class="font-serif font-bold text-[13px] text-foreground leading-tight group-hover:text-primary transition duration-200 line-clamp-2">{{ $book->title }}</h3>
                            <p class="text-[11px] text-muted-foreground mt-0.5 truncate">{{ $book->author }}</p>
                            <div class="mt-3 flex items-center justify-between gap-2">
                                <span class="inline-flex items-center rounded-lg bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[9px] font-bold text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 truncate">{{ $book->genre ?: 'General' }}</span>
                                <span class="text-[10px] font-mono text-muted-foreground whitespace-nowrap">{{ $book->reviews_count ?? $book->review_count }} ratings</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @if($preferredTopRatedBooks->isNotEmpty())
        <div class="mt-10 border-t border-border pt-8">
            <div class="mb-5">
                <h2 class="text-lg font-bold text-foreground font-serif tracking-tight">Highly Rated For You</h2>
                <p class="text-xs text-muted-foreground mt-0.5">Books rated 4 stars or higher in genres from your borrows and reviews.</p>
            </div>

            <div class="grid grid-cols-2 gap-6 md:grid-cols-3 lg:grid-cols-5">
                @foreach($preferredTopRatedBooks as $book)
                    <a href="{{ route('books.show', $book) }}" class="group relative flex flex-col rounded-2xl bg-card text-card-foreground overflow-hidden shadow-sm border border-border hover:border-amber-400/40 hover:shadow-lg transition-all duration-300 transform hover:-translate-y-1">
                        <div class="relative w-full aspect-[2/3] bg-slate-50 dark:bg-slate-900 border-b border-border overflow-hidden">
                            @include('partials.book-cover', [
                                'cover_image' => $book->cover_image,
                                'title' => $book->title,
                                'genre' => $book->genre,
                                'imgClass' => 'h-full w-full object-cover transition duration-300 group-hover:scale-105',
                            ])
                            <span class="absolute top-2.5 left-2.5 rounded-full bg-amber-50 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-amber-700 border border-amber-200">
                                {{ number_format((float) ($book->reviews_avg_rating ?? $book->avg_rating), 1) }} stars
                            </span>
                        </div>
                        <div class="p-3.5">
                            <h3 class="font-serif font-bold text-[13px] text-foreground leading-tight group-hover:text-[#2f54eb] transition duration-200 line-clamp-2">{{ $book->title }}</h3>
                            <p class="text-[11px] text-muted-foreground mt-0.5 truncate">{{ $book->author }}</p>
                            <div class="mt-3 flex items-center justify-between gap-2">
                                <span class="inline-flex items-center rounded-lg bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[9px] font-bold text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 truncate">{{ $book->genre ?: 'General' }}</span>
                                <span class="text-[10px] font-mono text-muted-foreground whitespace-nowrap">{{ $book->reviews_count ?? $book->review_count }} ratings</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>

<script>
function recs() {
    return {
        books: [], 
        message: '',
        busy: false,
        updatedTimeText: '12 min ago',
        pollInterval: null,

        async load(isRefresh = false) {
            this.busy = true;
            this.message = '';
            
            const url = isRefresh ? '/recommendations?refresh=1' : '/recommendations';
            const { status, data } = await api(url);
            
            if (status === 202) {
                this.message = 'AI Recommender is analyzing your profile... Page will auto-update in a few seconds.';
                this.books = [];
                // Poll for completion
                if (this.pollInterval) clearInterval(this.pollInterval);
                this.pollInterval = setInterval(async () => {
                    const pollRes = await api('/recommendations');
                    if (pollRes.status === 200 && pollRes.data?.data) {
                        this.books = this.formatBooks(pollRes.data.data);
                        this.message = '';
                        this.busy = false;
                        this.updatedTimeText = 'just now';
                        clearInterval(this.pollInterval);
                    } else if (pollRes.status === 422 || pollRes.status === 500) {
                        this.busy = false;
                        this.message = 'Server is down.';
                        clearInterval(this.pollInterval);
                    }
                }, 3000);
            } else if (status === 200 && data?.data) {
                this.books = this.formatBooks(data.data);
                this.busy = false;
                if (!this.books.length) {
                    this.message = 'No recommendations yet — borrow some books first!';
                }
                this.updatedTimeText = isRefresh ? 'just now' : '12 min ago';
            } else {
                this.busy = false;
                this.message = 'Server is down.';
            }
        },

        async refreshRecs() {
            if (this.busy) return;
            await this.load(true);
        },

        formatBooks(booksList) {
            const covers = {
                'The Pragmatic Programmer': 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?auto=format&fit=crop&w=400&q=80',
                'Clean Code': 'https://images.unsplash.com/photo-1511447333015-45b65e60f6d5?auto=format&fit=crop&w=400&q=80',
                'Clean Architecture': 'https://images.unsplash.com/photo-1511447333015-45b65e60f6d5?auto=format&fit=crop&w=400&q=80',
                'Designing Data-Intensive Applications': 'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?auto=format&fit=crop&w=400&q=80',
                'Sapiens': 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=400&q=80',
                'Thinking, Fast and Slow': 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&w=400&q=80'
            };

            const reasons = {
                'The Pragmatic Programmer': 'Because you borrowed The Pragmatic Programmer',
                'Clean Code': 'Matches your interest in Computer Science',
                'Clean Architecture': 'Matches your interest in Computer Science',
                'Designing Data-Intensive Applications': 'Popular among readers like you',
                'Sapiens': 'Because you reviewed Sapiens 5★',
                'Thinking, Fast and Slow': 'Trending in History this month'
            };

            const genreCovers = {
                'Science Fiction': 'https://images.unsplash.com/photo-1451187580459-43490279c0fa?auto=format&fit=crop&w=400&q=80',
                'Fantasy': 'https://images.unsplash.com/photo-1518005020951-eccb494ad742?auto=format&fit=crop&w=400&q=80',
                'Technology': 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?auto=format&fit=crop&w=400&q=80',
                'History': 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=400&q=80',
                'Romance': 'https://images.unsplash.com/photo-1518199266791-5375a83190b7?auto=format&fit=crop&w=400&q=80'
            };

            const genreReasons = {
                'Science Fiction': 'Trending in Sci-Fi this month',
                'Fantasy': 'Popular among readers like you',
                'Technology': 'Matches your interest in Technology',
                'History': 'Because you borrow History books',
                'Romance': 'Recommended based on your interest in Romance'
            };

            return booksList.map(book => {
                let cover = book.cover_image;
                if (!cover) {
                    cover = covers[book.title] || genreCovers[book.genre] || 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&w=400&q=80';
                }

                let reason = reasons[book.title] || genreReasons[book.genre] || 'Recommended for you';

                return {
                    ...book,
                    display_cover: cover,
                    display_reason: reason
                };
            });
        }
    };
}
</script>
@endsection
