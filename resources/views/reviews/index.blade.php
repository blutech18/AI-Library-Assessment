@extends('layouts.app')
@section('title', 'Reviews')

@section('content')
<div>
    {{-- Standardized Header --}}
    <div class="mb-8 rounded-3xl border border-border bg-card px-6 py-6 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-5 motion-fade-up">
        <div class="flex items-start gap-4">
            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-primary/10 text-primary shadow-inner">
                <x-icon name="star" class="h-7 w-7" />
            </div>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-foreground">Reader Reviews</h1>
                <p class="text-sm font-medium text-muted-foreground mt-1">Monitor member feedback, ratings, and catalog comments.</p>
            </div>
        </div>
        
        <div class="flex items-center gap-4">
            <div class="text-right hidden sm:block">
                <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Total Reviews</p>
                <p class="text-xl font-extrabold text-foreground leading-none mt-1">{{ $reviews->total() }}</p>
            </div>
        </div>
    </div>

    @if($reviews->isEmpty())
        <div class="flex flex-col items-center justify-center rounded-3xl border border-dashed border-border bg-card py-24 text-center shadow-sm motion-fade-up" style="animation-delay: 100ms;">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-slate-100 dark:bg-slate-800/80 text-slate-500 dark:text-slate-400 mb-4 shadow-sm">
                <x-icon name="star" class="h-8 w-8 opacity-75" />
            </div>
            <h3 class="text-base font-extrabold text-foreground">No reviews yet</h3>
            <p class="mt-1 text-xs text-muted-foreground max-w-sm mx-auto leading-relaxed">When readers leave feedback and rate books in the catalog, their reviews will appear here.</p>
        </div>
    @else
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach($reviews as $rev)
                <div class="group relative flex flex-col justify-between overflow-hidden rounded-3xl border border-border bg-card p-6 shadow-sm transition-all duration-300 hover:-translate-y-1.5 hover:shadow-xl hover:shadow-primary/5 motion-fade-up" style="animation-delay: {{ ($loop->index % 12) * 50 }}ms;">
                    {{-- Reviewer Info --}}
                    <div class="flex items-start justify-between mb-5">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 dark:bg-slate-800/80 text-xs font-extrabold text-slate-700 dark:text-slate-300 ring-1 ring-border/80 shadow-sm">
                                {{ \Illuminate\Support\Str::of($rev->member->user->name)->explode(' ')->map(fn($p) => mb_substr($p, 0, 1))->take(2)->implode('') }}
                            </div>
                            <div>
                                <p class="text-sm font-bold text-foreground leading-tight">{{ $rev->member->user->name }}</p>
                                <p class="text-[10px] font-bold text-muted-foreground mt-0.5">{{ $rev->created_at->diffForHumans() }}</p>
                            </div>
                        </div>
                        <div class="flex items-center rounded-xl bg-amber-50 dark:bg-amber-950/40 px-2.5 py-1.5 ring-1 ring-amber-200/50 shadow-sm">
                            <x-icon name="star" class="h-3.5 w-3.5 text-amber-500" />
                            <span class="ml-1 text-[11px] font-extrabold text-amber-700 dark:text-amber-500">{{ number_format($rev->rating, 1) }}</span>
                        </div>
                    </div>

                    {{-- Comment --}}
                    <div class="flex-1 mb-6 relative">
                        @if($rev->comment)
                            <x-icon name="star" class="h-8 w-8 absolute -top-2 -left-1 text-primary/5 -z-10 rotate-12" />
                            <p class="text-[13px] text-foreground/90 leading-relaxed">"{{ Str::limit($rev->comment, 180) }}"</p>
                        @else
                            <p class="text-[13px] text-muted-foreground italic leading-relaxed">No written comment provided. Left a star rating only.</p>
                        @endif
                    </div>

                    {{-- Book Reference --}}
                    <div class="mt-auto pt-4 border-t border-border/60">
                        <a href="{{ route('books.show', $rev->book) }}" class="flex items-center gap-3.5 rounded-xl p-2 -mx-2 transition hover:bg-muted/80 group/book">
                            <div class="h-14 w-10 shrink-0 overflow-hidden rounded-md shadow-sm bg-muted ring-1 ring-border/50">
                                @include('partials.book-cover', [
                                    'cover_image' => $rev->book->cover_image,
                                    'title' => $rev->book->title,
                                    'genre' => $rev->book->genre,
                                    'imgClass' => 'h-full w-full object-cover transition duration-500 group-hover/book:scale-110'
                                ])
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-xs font-extrabold text-foreground group-hover/book:text-primary transition">{{ $rev->book->title }}</p>
                                <p class="truncate text-[10px] font-medium text-muted-foreground mt-1">{{ $rev->book->author }}</p>
                            </div>
                            <div class="ml-auto opacity-0 transition-opacity group-hover/book:opacity-100 pr-1">
                                <x-icon name="plus" class="h-4 w-4 text-primary rotate-45" /> {{-- Arrow equivalent if plus rotate 45 wait maybe just right arrow --}}
                            </div>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
        
        <div class="mt-10 flex justify-center">
            {{ $reviews->links() }}
        </div>
    @endif
</div>
@endsection
