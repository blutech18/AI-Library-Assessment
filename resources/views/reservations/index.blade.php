@extends('layouts.app')
@section('title', 'Reservations')

@section('content')
<div class="mb-6 flex items-start gap-3">
    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
        <x-icon name="calendar" class="h-5 w-5" />
    </span>
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-foreground">Reservations</h1>
        <p class="text-sm text-muted-foreground font-medium font-sans">Monitor active book reservation queues and notify members upon book returns.</p>
    </div>
</div>

<div class="overflow-hidden rounded-2xl border border-border bg-card text-card-foreground shadow-sm">
    <table class="w-full text-sm">
        <thead class="bg-muted text-left text-xs font-bold uppercase tracking-wider text-muted-foreground border-b border-border">
            <tr>
                <th class="px-5 py-3.5">Book</th>
                <th class="px-5 py-3.5">Member</th>
                <th class="px-5 py-3.5">Date Reserved</th>
                <th class="px-5 py-3.5">Queue Status</th>
                <th class="px-5 py-3.5">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border">
            @forelse($reservations as $res)
                <tr class="hover:bg-muted/50 transition">
                    <td class="px-5 py-4">
                        <div class="flex items-center gap-3">
                            <div class="flex h-12 w-9 shrink-0 items-center justify-center overflow-hidden rounded bg-muted text-muted-foreground border border-border">
                                    @include('partials.book-cover', [
                                        'cover_image' => $res->book->cover_image,
                                        'title' => $res->book->title,
                                        'genre' => $res->book->genre,
                                        'imgClass' => 'h-12 w-full object-cover'
                                    ])
                            </div>
                            <div>
                                <a href="{{ route('books.show', $res->book) }}" class="font-bold text-foreground hover:text-primary hover:underline transition">{{ $res->book->title }}</a>
                                <div class="text-xs text-muted-foreground font-medium mt-0.5">{{ $res->book->author }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="px-5 py-4">
                        <span class="font-bold text-foreground">{{ $res->member->user->name }}</span>
                        <div class="text-xs text-muted-foreground font-mono mt-0.5">{{ $res->member->member_code }}</div>
                    </td>
                    <td class="px-5 py-4 font-mono text-xs text-foreground/80">
                        {{ $res->created_at->format('M j, Y H:i') }}
                    </td>
                    <td class="px-5 py-4">
                        @if($res->status === 'pending')
                            <span class="inline-flex rounded-full bg-blue-50 dark:bg-blue-950/40 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-blue-700 dark:text-blue-400 ring-1 ring-inset ring-blue-600/10">Pending</span>
                            <div class="text-[10px] text-amber-650 dark:text-amber-400 font-medium mt-1">
                                Will be denied if not collected within 48 hours of approval.
                            </div>
                        @elseif($res->status === 'fulfilled')
                            <span class="inline-flex rounded-full bg-green-50 dark:bg-green-950/40 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-green-700 dark:text-green-400 ring-1 ring-inset ring-green-600/10">Fulfilled</span>
                            @if($res->expires_at)
                                <div class="text-[10px] text-rose-600 dark:text-rose-450 font-bold mt-1">
                                    Expires: {{ $res->expires_at->format('M j, Y H:i') }}
                                </div>
                            @endif
                        @else
                            <span class="inline-flex rounded-full bg-muted px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-foreground/90 dark:text-muted-foreground ring-1 ring-inset ring-slate-600/10">{{ ucfirst($res->status) }}</span>
                        @endif
                    </td>
                    <td class="px-5 py-4 whitespace-nowrap">
                        @if($res->status === 'pending' && auth()->user()->isStaff())
                            <div class="flex items-center gap-2">
                                <form method="POST" action="{{ route('reservations.approve', $res) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-500 shadow-sm transition">
                                        Approve
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('reservations.deny', $res) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-red-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-red-500 shadow-sm transition">
                                        Deny
                                    </button>
                                </form>
                            </div>
                        @else
                            <span class="text-muted-foreground/60">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-6 text-center text-muted-foreground">No active reservations yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $reservations->links() }}</div>
@endsection
