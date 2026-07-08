@extends('layouts.app')
@section('title', $publisher->name . ' — Publisher')

@section('content')
<div>
    <!-- Page Header -->
    <div class="mb-6">
        <a href="{{ route('books.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-muted-foreground hover:text-foreground transition mb-3">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
            Back to Catalog
        </a>
        <div class="flex items-center gap-4">
            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-amber-500/10 to-orange-500/10 border border-border">
                <svg class="h-6 w-6 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
            </div>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-foreground">{{ $publisher->name }}</h1>
                <div class="flex items-center gap-3 mt-0.5">
                    <p class="text-xs text-muted-foreground font-medium">
                        {{ $books->total() }} {{ Str::plural('title', $books->total()) }} published
                    </p>
                    @if($publisher->website)
                        <a href="{{ $publisher->website }}" target="_blank" rel="noopener"
                           class="text-xs font-bold text-primary hover:underline">
                            Visit website →
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Books Grid -->
    @if($books->isEmpty())
        <div class="text-center py-16 rounded-2xl border border-dashed border-border">
            <p class="text-sm font-bold text-foreground">No books found for this publisher.</p>
        </div>
    @else
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-6">
            @foreach($books as $book)
                <a href="{{ route('books.show', $book) }}" class="group relative flex flex-col library-card overflow-hidden transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md">
                    <!-- Cover -->
                    <div class="relative w-full aspect-[2/3] bg-slate-50 dark:bg-slate-900 border-b border-border flex items-center justify-center overflow-hidden">
                        @include('partials.book-cover', [
                            'cover_image' => $book->cover_image,
                            'title' => $book->title,
                            'genre' => $book->genre,
                            'imgClass' => 'h-full w-full object-cover transition duration-300 group-hover:scale-105'
                        ])
                        <div class="absolute top-2.5 left-2.5">
                            @include('partials.stock-badge', [
                                'book' => $book,
                                'baseClass' => 'inline-flex items-center justify-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider leading-none'
                            ])
                        </div>
                        <div class="absolute bottom-1.5 right-1.5 rounded-md bg-black/60 px-2 py-0.5 text-[10px] font-mono font-bold text-white/90 backdrop-blur-sm">
                            {{ $book->available_copies }}/{{ $book->total_copies }}
                        </div>
                    </div>
                    <!-- Info -->
                    <div class="p-3.5 flex flex-col flex-grow">
                        <div class="flex-1 min-w-0">
                            <h3 class="font-serif font-bold text-[13px] text-foreground leading-tight group-hover:text-primary transition duration-200 line-clamp-2">
                                {{ $book->title }}
                            </h3>
                            <p class="text-[11px] text-muted-foreground mt-0.5 truncate">
                                @foreach($book->authors as $idx => $a)
                                    {{ $a->name }}@if($idx < $book->authors->count() - 1), @endif
                                @endforeach
                                @if($book->authors->isEmpty()){{ $book->author }}@endif
                            </p>
                        </div>
                        <div class="pt-2.5 border-t border-border text-[10px] text-muted-foreground font-sans">
                            <span class="font-semibold truncate">{{ $book->genre ?: 'General' }}</span>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $books->links() }}
        </div>
    @endif
</div>
@endsection
