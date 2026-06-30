@extends('layouts.app')
@section('title', 'Stock Management')

@section('content')
<div class="mb-6 flex items-start gap-3">
    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
        <x-icon name="box" class="h-5 w-5" />
    </span>
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-foreground">Stock Management</h1>
        <p class="text-sm text-muted-foreground font-medium">Overview of the total copies, circulation status, and incoming shipments.</p>
    </div>
</div>

<form method="GET" class="mb-6 flex items-center gap-3">
    <div class="relative">
        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-muted-foreground">
            <x-icon name="search" class="h-4 w-4" />
        </span>
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search title, author, ISBN"
               class="w-72 rounded-xl border border-input bg-background py-2.5 pl-10 pr-3.5 text-sm text-foreground placeholder:text-muted-foreground/60 shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring">
    </div>
    @if(request('search'))
        <a href="{{ route('stock.global') }}" class="text-sm font-semibold text-muted-foreground transition hover:text-foreground">Clear</a>
    @endif
</form>

<div class="overflow-hidden rounded-2xl border border-border bg-card text-card-foreground shadow-sm">
    <table class="w-full text-sm">
        <thead class="bg-muted text-left text-xs font-bold uppercase tracking-wider text-muted-foreground border-b border-border">
            <tr>
                <th class="px-5 py-3.5">Book</th>
                <th class="px-5 py-3.5">ISBN</th>
                <th class="px-5 py-3.5">Stock status</th>
                <th class="px-5 py-3.5">Copies Available / Total</th>
                <th class="px-5 py-3.5">Pending Shipments</th>
                <th class="px-5 py-3.5 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border">
            @forelse($books as $book)
                <tr class="hover:bg-muted/50 transition">
                    <td class="px-5 py-4">
                        <div class="flex items-center gap-3">
                            <div class="flex h-12 w-9 shrink-0 items-center justify-center overflow-hidden rounded bg-muted text-muted-foreground border border-border">
                                @if($book->cover_image)
                                    <img src="{{ asset('storage/'.$book->cover_image) }}" alt="" class="h-12 w-full object-cover">
                                @else
                                    <x-icon name="book" class="h-4 w-4" />
                                @endif
                            </div>
                            <div>
                                <a href="{{ route('books.show', $book) }}" class="font-bold text-foreground hover:text-primary hover:underline transition">{{ $book->title }}</a>
                                <div class="text-xs text-muted-foreground font-medium mt-0.5">{{ $book->author }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="px-5 py-4 font-mono text-xs font-bold text-muted-foreground">{{ $book->isbn ?: '—' }}</td>
                    <td class="px-5 py-4">
                        @include('partials.stock-badge', ['status' => $book->stock_status])
                    </td>
                    <td class="px-5 py-4 text-foreground/80 font-semibold">{{ $book->available_copies }} / {{ $book->total_copies }}</td>
                    <td class="px-5 py-4 text-foreground/80">
                        @php $pending = $book->stocks->where('status', 'pending')->count(); @endphp
                        @if($pending > 0)
                            <span class="inline-flex rounded-full bg-amber-50 dark:bg-amber-950/40 px-2 py-0.5 text-xs font-bold text-amber-700 dark:text-amber-400">
                                {{ $pending }} pending
                            </span>
                        @else
                            <span class="text-muted-foreground text-xs">None</span>
                        @endif
                    </td>
                    <td class="px-5 py-4 text-right">
                        <a href="{{ route('stock.index', $book) }}" class="rounded-xl border border-border bg-background px-3.5 py-2 text-xs font-semibold text-foreground hover:bg-muted transition">Manage Stock</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-5 py-6 text-center text-muted-foreground">No books found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $books->links() }}</div>
@endsection
