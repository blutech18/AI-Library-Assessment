@extends('layouts.app')
@section('title', 'Reviews')

@section('content')
<div class="mb-6 flex items-start gap-3">
    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
        <x-icon name="star" class="h-5 w-5" />
    </span>
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-foreground">Reviews</h1>
        <p class="text-sm text-muted-foreground font-medium font-sans">Manage reader reviews, ratings, and catalog comments.</p>
    </div>
</div>

<div class="overflow-hidden rounded-2xl border border-border bg-card text-card-foreground shadow-sm">
    <table class="w-full text-sm">
        <thead class="bg-muted text-left text-xs font-bold uppercase tracking-wider text-muted-foreground border-b border-border">
            <tr>
                <th class="px-5 py-3.5">Book</th>
                <th class="px-5 py-3.5">Member</th>
                <th class="px-5 py-3.5">Rating</th>
                <th class="px-5 py-3.5">Comment</th>
                <th class="px-5 py-3.5">Date Added</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border">
            @forelse($reviews as $rev)
                <tr class="hover:bg-muted/50 transition">
                    <td class="px-5 py-4">
                        <div class="flex items-center gap-3">
                            <div class="flex h-12 w-9 shrink-0 items-center justify-center overflow-hidden rounded bg-muted text-muted-foreground border border-border">
                                    @include('partials.book-cover', [
                                        'cover_image' => $rev->book->cover_image,
                                        'title' => $rev->book->title,
                                        'genre' => $rev->book->genre,
                                        'imgClass' => 'h-12 w-full object-cover'
                                    ])
                            </div>
                            <div>
                                <a href="{{ route('books.show', $rev->book) }}" class="font-bold text-foreground hover:text-primary hover:underline transition">{{ $rev->book->title }}</a>
                                <div class="text-xs text-muted-foreground font-medium mt-0.5">{{ $rev->book->author }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="px-5 py-4">
                        <span class="font-bold text-foreground">{{ $rev->member->user->name }}</span>
                        <div class="text-xs text-muted-foreground font-mono mt-0.5">{{ $rev->member->member_code }}</div>
                    </td>
                    <td class="px-5 py-4">
                        <div class="flex items-center gap-0.5 text-amber-500 font-bold">
                            @for($i = 1; $i <= 5; $i++)
                                <x-icon name="star" class="h-4 w-4 {{ $i <= $rev->rating ? 'text-amber-500' : 'text-slate-200 dark:text-slate-700' }}" />
                            @endfor
                            <span class="ml-1 text-xs text-muted-foreground font-medium">({{ $rev->rating }})</span>
                        </div>
                    </td>
                    <td class="px-5 py-4 text-foreground/80 max-w-xs break-words">
                        {{ $rev->comment ?: '—' }}
                    </td>
                    <td class="px-5 py-4 font-mono text-xs text-foreground/80">
                        {{ $rev->created_at->format('M j, Y') }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-6 text-center text-muted-foreground">No book reviews yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $reviews->links() }}</div>
@endsection
