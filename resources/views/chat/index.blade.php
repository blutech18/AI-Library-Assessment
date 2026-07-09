@extends('layouts.app')
@section('title', 'Library Chat')

@section('content')
@php
    $statusOptions = ['open' => 'Open', 'closed' => 'Closed'];
    $categoryTone = [
        'borrowing' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300',
        'reservation' => 'bg-violet-100 text-violet-700 dark:bg-violet-900/30 dark:text-violet-300',
        'account' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300',
        'catalog' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300',
        'other' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
    ];
    $hasFilters = $status !== 'open' || $category !== 'all' || $search !== '';
@endphp

<div class="h-[calc(100dvh-7.5rem)] overflow-hidden rounded-2xl border border-border bg-card text-card-foreground shadow-sm lg:h-[calc(100dvh-9rem)] lg:min-h-[660px]">
    <div class="grid h-full grid-cols-1 lg:grid-cols-[390px_minmax(0,1fr)]">
        <aside class="flex min-h-0 flex-col bg-card lg:border-r lg:border-border">
            @include('partials.chat-sidebar', ['activeThreadId' => null])
        </aside>

        <section class="hidden min-h-0 bg-background/50 lg:flex lg:flex-col items-center justify-center p-8">
            @if(! $isStaff)
                <div class="w-full max-w-md rounded-2xl border border-border bg-card p-6 shadow-sm">
                    <div class="mb-5 flex items-center gap-3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-sm shadow-primary/20">
                            <x-icon name="support-hub" class="h-5.5 w-5.5" />
                        </span>
                        <div>
                            <h2 class="text-lg font-black text-foreground">Start a Conversation</h2>
                            <p class="text-xs font-semibold text-muted-foreground">Send a message to library staff.</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('chat.store') }}" class="space-y-4">
                        @csrf
                        <div class="grid gap-4 sm:grid-cols-[160px_minmax(0,1fr)]">
                            <label class="block">
                                <span class="mb-1.5 block text-xs font-bold text-muted-foreground">Category</span>
                                <select name="category" required class="min-h-10 w-full rounded-xl border border-border bg-background px-3 text-xs font-bold text-foreground outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/15">
                                    @foreach($categories as $value => $label)
                                        <option value="{{ $value }}" @selected(old('category', 'borrowing') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('category')<span class="mt-1 block text-[10px] font-semibold text-red-600">{{ $message }}</span>@enderror
                            </label>

                            <label class="block">
                                <span class="mb-1.5 block text-xs font-bold text-muted-foreground">Subject</span>
                                <input type="text" name="subject" value="{{ old('subject') }}" maxlength="120" placeholder="Help, book question..." class="min-h-10 w-full rounded-xl border border-border bg-background px-3 text-xs font-semibold text-foreground outline-none transition placeholder:text-muted-foreground/50 focus:border-primary focus:ring-2 focus:ring-primary/15">
                                @error('subject')<span class="mt-1 block text-[10px] font-semibold text-red-600">{{ $message }}</span>@enderror
                            </label>
                        </div>

                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold text-muted-foreground">Message</span>
                            <textarea name="body" rows="4" required maxlength="4000" placeholder="Type your message for library staff..." class="w-full rounded-xl border border-border bg-background px-4 py-2.5 text-xs font-medium text-foreground outline-none transition placeholder:text-muted-foreground/50 focus:border-primary focus:ring-2 focus:ring-primary/15">{{ old('body') }}</textarea>
                            @error('body')<span class="mt-1 block text-[10px] font-semibold text-red-600">{{ $message }}</span>@enderror
                        </label>

                        <div class="flex justify-end">
                            <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-full bg-primary px-5 text-xs font-black text-primary-foreground shadow-sm shadow-primary/20 transition hover:opacity-90">
                                Send Message
                            </button>
                        </div>
                    </form>
                </div>
            @else
                <div class="max-w-sm text-center">
                    <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-primary/10 text-primary">
                        <x-icon name="chat" class="h-8 w-8" />
                    </div>
                    <h2 class="text-xl font-black text-foreground">Select a Conversation</h2>
                    <p class="mt-2 text-xs font-medium leading-relaxed text-muted-foreground">Choose a member chat from the inbox. Unread conversations are highlighted and sorted by latest activity.</p>
                </div>
            @endif
        </section>
    </div>
</div>

@if(! $isStaff)
    <div class="mt-4 rounded-2xl border border-border bg-card p-4 shadow-sm lg:hidden">
        <h2 class="text-sm font-black text-foreground">Start a Conversation</h2>
        <form method="POST" action="{{ route('chat.store') }}" class="mt-3 space-y-3">
            @csrf
            <label class="block">
                <span class="mb-1 block text-xs font-bold text-muted-foreground">Category</span>
                <select name="category" required class="min-h-10 w-full rounded-xl border border-border bg-background px-3 text-xs font-bold text-foreground outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/15">
                    @foreach($categories as $value => $label)
                        <option value="{{ $value }}" @selected(old('category', 'borrowing') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-bold text-muted-foreground">Subject</span>
                <input type="text" name="subject" value="{{ old('subject') }}" maxlength="120" placeholder="Borrowing help..." class="min-h-10 w-full rounded-xl border border-border bg-background px-3 text-xs font-semibold text-foreground outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/15">
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-bold text-muted-foreground">Message</span>
                <textarea name="body" rows="3" required maxlength="4000" placeholder="Type your message..." class="w-full rounded-xl border border-border bg-background px-4 py-2 text-xs font-medium text-foreground outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/15">{{ old('body') }}</textarea>
            </label>
            <button type="submit" class="inline-flex min-h-10 w-full items-center justify-center rounded-full bg-primary px-5 text-xs font-black text-primary-foreground shadow-sm shadow-primary/20 transition hover:opacity-90">
                Send Message
            </button>
        </form>
    </div>
@endif
@endsection
