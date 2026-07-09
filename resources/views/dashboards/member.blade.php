@extends('layouts.app')
@section('title', 'Home')

@section('content')
@php
    $gradients = [
        'bg-gradient-to-br from-cyan-500 to-teal-655 dark:from-cyan-600 dark:to-teal-850',
        'bg-gradient-to-br from-rose-500 to-red-606 dark:from-rose-700 dark:to-red-800',
        'bg-gradient-to-br from-blue-500 to-indigo-705 dark:from-blue-700 dark:to-indigo-900',
        'bg-gradient-to-br from-amber-500 to-orange-655 dark:from-amber-600 dark:to-orange-850',
    ];
@endphp

<style>
    /* Simplified pagination to hide Showing X to Y results descriptions */
    .pagination-simple nav p {
        display: none !important;
    }
    .pagination-simple nav > div:first-child {
        display: none !important;
    }
    .pagination-simple nav > div:last-child {
        width: auto !important;
        justify-content: center !important;
    }
</style>

<div class="space-y-8">
    
    <!-- Large Centered Header Block (Mockup style) -->
    <div class="text-center pt-8 pb-2 max-w-3xl mx-auto space-y-3.5">
        <span class="text-[10px] font-black uppercase tracking-[0.2em] text-primary">Bleu Open Library System</span>
        <h1 class="text-3xl sm:text-4.5xl font-black tracking-tight text-foreground leading-tight">
            Browse every book in your learning library.
        </h1>
        <p class="text-xs sm:text-sm font-medium text-muted-foreground max-w-xl mx-auto leading-relaxed">
            Find assigned textbooks, practice collections, source readers, and skill books across every subject available to your student account.
        </p>
    </div>

    <!-- Floating Sticky Search Card Panel with Tag Pills (Mockup Style) -->
    <div x-data="{ showAllTags: false }" 
         class="sticky top-4 z-30 w-full max-w-3xl mx-auto bg-card/95 dark:bg-card/95 backdrop-blur-md rounded-3xl border border-border/80 shadow-xl p-5 space-y-4 transition-all duration-200">
        <form method="GET" action="{{ route('member.dashboard') }}" class="relative">
            @if(request('sort')) <input type="hidden" name="sort" value="{{ request('sort') }}"> @endif
            @if(request('category')) <input type="hidden" name="category" value="{{ request('category') }}"> @endif
            
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-muted-foreground">
                <x-icon name="search" class="h-5 w-5 text-primary" />
            </span>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search books, subjects, grade levels, or topics..."
                   class="w-full rounded-2xl border border-border bg-muted/20 dark:bg-slate-900 py-3 pl-11 pr-10 text-xs text-foreground placeholder:text-muted-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary shadow-inner transition-all duration-200">
        </form>

        <!-- Inline Category Tags -->
        <div class="flex flex-wrap items-center gap-1.5 pt-1 overflow-x-auto max-w-full">
            <a href="{{ route('member.dashboard', array_merge(request()->query(), ['category' => null, 'page' => null])) }}" 
               class="px-2.5 py-1 rounded-full text-[10px] font-bold transition border select-none whitespace-nowrap {{ !request('category') ? 'border-primary bg-primary text-white' : 'border-border bg-card text-muted-foreground hover:text-foreground' }}">
                All
            </a>
            
            @foreach($categories->take(5) as $c)
                <a href="{{ route('member.dashboard', array_merge(request()->query(), ['category' => $c->slug, 'page' => null])) }}" 
                   class="px-2.5 py-1 rounded-full text-[10px] font-bold transition border select-none whitespace-nowrap {{ request('category') === $c->slug ? 'border-primary bg-primary text-white' : 'border-border bg-card text-muted-foreground hover:text-foreground' }}">
                    {{ $c->name }}
                </a>
            @endforeach

            @if($categories->count() > 5)
                <button @click="showAllTags = !showAllTags" type="button"
                        class="px-2.5 py-1 rounded-full text-[10px] font-bold transition border bg-card text-muted-foreground hover:text-foreground flex items-center gap-1">
                    <span>More Tags</span>
                    <x-icon name="chevron-down" class="h-3 w-3 transition-transform duration-200" ::class="showAllTags ? 'rotate-180' : ''" />
                </button>
            @endif
        </div>

        <!-- Collapsible Extra Tags -->
        @if($categories->count() > 5)
            <div x-show="showAllTags" x-collapse x-cloak class="pt-2.5 border-t border-dashed border-border/80">
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach($categories->skip(5) as $c)
                        <a href="{{ route('member.dashboard', array_merge(request()->query(), ['category' => $c->slug, 'page' => null])) }}" 
                           class="px-2.5 py-1 rounded-full text-[10px] font-bold transition border select-none whitespace-nowrap {{ request('category') === $c->slug ? 'border-primary bg-primary text-white' : 'border-border bg-card text-muted-foreground hover:text-foreground' }}">
                            {{ $c->name }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <!-- Centered Results & Sort Options (No border-b weird white line) -->
    <div class="flex flex-col items-center justify-center gap-3.5 max-w-7xl mx-auto pt-2">
        <span class="text-[10px] font-black uppercase tracking-wider text-muted-foreground">
            {{ $books->total() }} Books Available
        </span>
        
        <div class="flex items-center rounded-xl bg-slate-100 dark:bg-slate-800 p-0.5 border border-border shadow-sm shrink-0">
            <a href="{{ route('member.dashboard', array_merge(request()->query(), ['sort' => 'latest', 'page' => null])) }}"
               class="rounded-lg px-3.5 py-1 text-[10px] font-bold transition-all duration-200 select-none {{ request('sort', 'latest') === 'latest' ? 'bg-white dark:bg-slate-900 text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">
                Latest
            </a>
            <a href="{{ route('member.dashboard', array_merge(request()->query(), ['sort' => 'name', 'page' => null])) }}" 
               class="rounded-lg px-3.5 py-1 text-[10px] font-bold transition-all duration-200 select-none {{ request('sort') === 'name' ? 'bg-white dark:bg-slate-900 text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">
                Title A-Z
            </a>
        </div>
    </div>

    <!-- Catalog Grid -->
    <div class="max-w-7xl mx-auto space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-8">
            @forelse($books as $book)
                @php
                    $gradientClass = $gradients[$book->id % count($gradients)];
                @endphp
                <a href="{{ route('books.show', $book) }}" 
                   class="group relative aspect-[3/4] rounded-3xl shadow-lg hover:shadow-xl transition-all duration-350 hover:-translate-y-1.5 flex flex-col justify-between p-7 text-white border border-white/10 overflow-hidden bg-slate-900">
                    
                    <!-- Cover image backdrop -->
                    <div class="absolute inset-0 z-0 select-none pointer-events-none overflow-hidden rounded-3xl">
                        @include('partials.book-cover', [
                            'cover_image' => $book->cover_image,
                            'title' => $book->title,
                            'genre' => $book->genre,
                            'imgClass' => 'h-full w-full object-cover transition-transform duration-500 group-hover:scale-105 filter brightness-[0.75] saturate-[1.1]'
                        ])
                        <!-- Heavy dark gradient overlay to ensure readable typography -->
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/90 to-transparent"></div>
                    </div>

                    <!-- Top Badge row -->
                    <div class="flex items-center justify-between w-full relative z-10">
                        <div>
                            @if(in_array($book->ai_status, ['pending', 'processing'], true))
                                <span class="inline-flex items-center gap-1 rounded-full bg-white/10 px-2 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-white border border-white/20">
                                    <x-icon name="spinner" class="h-2.5 w-2.5 animate-spin" />
                                    Processing...
                                </span>
                            @else
                                @php
                                    $badgeBg = $book->available_copies > 0 ? 'bg-emerald-500/20 border-emerald-400/30 text-emerald-100' : 'bg-rose-500/20 border-rose-450/30 text-rose-100';
                                    $badgeText = $book->available_copies > 0 ? 'Available' : 'No Copies';
                                @endphp
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[9px] font-extrabold uppercase tracking-wider border {{ $badgeBg }}">
                                    {{ $badgeText }}
                                </span>
                            @endif
                        </div>
                        
                        <!-- Star rating detail -->
                        @if($book->avg_rating > 0)
                            <div class="flex items-center gap-1 rounded-full bg-black/40 border border-white/10 px-2.5 py-0.5 text-[9px] font-extrabold text-amber-450">
                                <span>★</span>
                                <span>{{ number_format($book->avg_rating, 1) }}</span>
                                <span class="text-white/60 font-bold">({{ $book->review_count }})</span>
                            </div>
                        @endif
                    </div>

                    <div class="flex-grow relative z-10"></div>

                    <!-- Bottom metadata (spacious layout & larger text) -->
                    <div class="space-y-3 relative z-10">
                        <div>
                            <span class="text-[9px] font-bold text-white/50 uppercase tracking-widest">{{ $book->published_year ?? 'N/A' }} Edition</span>
                            <h3 class="font-sans font-black text-base sm:text-lg text-white tracking-tight leading-tight truncate mt-0.5" title="{{ $book->title }}">
                                {{ $book->title }}
                            </h3>
                            <p class="text-[10px] sm:text-xs text-white/90 font-bold uppercase tracking-wider mt-1 truncate">{{ $book->author }}</p>
                        </div>
                        
                        @if(!empty($book->description))
                            <p class="text-[10.5px] leading-relaxed text-white/70 line-clamp-3 font-medium select-none">
                                {{ Str::limit($book->description, 110) }}
                            </p>
                        @endif
                        
                        <div class="flex flex-wrap gap-1.5 pt-1">
                            @if($book->genre)
                                <span class="rounded bg-white/15 border border-white/10 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-white/95">
                                    {{ $book->genre }}
                                </span>
                            @endif
                            @foreach($book->categories->take(1) as $cat)
                                @if(!$book->genre || strtolower(trim($cat->name)) !== strtolower(trim($book->genre)))
                                    <span class="rounded bg-white/15 border border-white/10 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-white/95">
                                        {{ $cat->name }}
                                    </span>
                                @endif
                            @endforeach
                        </div>
                        
                        <div class="text-[10px] sm:text-xs font-mono font-bold text-white/60 pt-1.5 border-t border-white/10 flex justify-between items-center">
                            <span>ISBN: {{ $book->isbn }}</span>
                            <span>{{ $book->available_copies }}/{{ $book->total_copies }} copies</span>
                        </div>
                    </div>
                </a>
            @empty
                <div class="col-span-full py-16 text-center">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-primary/10 text-primary">
                        <x-icon name="book" class="h-7 w-7" />
                    </div>
                    <h2 class="mt-4 text-base font-bold text-foreground">No catalog results</h2>
                    <p class="mt-1 text-sm text-muted-foreground">Try another title, author, or ISBN.</p>
                </div>
            @endforelse
        </div>

        <!-- Pagination (Simple links) -->
        @if($books->hasPages())
            <div class="mt-8 flex justify-center pagination-simple">
                {{ $books->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
