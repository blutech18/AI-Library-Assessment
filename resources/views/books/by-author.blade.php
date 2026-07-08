@extends('layouts.app')
@section('title', $author->name . ' — Author')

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
            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-primary/10 to-blue-500/10 border border-border text-2xl font-extrabold text-primary">
                {{ strtoupper(substr($author->name, 0, 1)) }}
            </div>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-foreground">{{ $author->name }}</h1>
                <p class="text-xs text-muted-foreground mt-0.5 font-medium">
                    {{ $books->total() }} {{ Str::plural('book', $books->total()) }} in the catalog
                </p>
            </div>
        </div>
        @if($author->bio)
            <p class="mt-4 text-sm text-foreground/80 leading-relaxed max-w-2xl">{{ $author->bio }}</p>
        @endif
    </div>

    <!-- Books Grid -->
    @if($books->isEmpty())
        <div class="text-center py-16 rounded-2xl border border-dashed border-border">
            <p class="text-sm font-bold text-foreground">No books found for this author.</p>
            <p class="mt-1 text-xs text-muted-foreground">Try browsing the full catalog.</p>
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
                            <p class="text-[11px] text-muted-foreground mt-0.5 truncate">{{ $book->published_year ?: 'Year unknown' }}</p>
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
