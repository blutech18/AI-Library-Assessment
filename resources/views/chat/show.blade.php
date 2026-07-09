@extends('layouts.app')
@section('title', 'Library Chat')

@section('content')
@php
    $memberName = $thread->member->user->name ?? 'Member';
    $peerName = $isStaff ? $memberName : 'Library Staff';
    $peerInitials = \Illuminate\Support\Str::of($peerName)->explode(' ')->filter()->map(fn($part) => mb_substr($part, 0, 1))->take(2)->implode('');
    $categories = \App\Models\ChatThread::CATEGORIES;
    $categoryTone = [
        'borrowing' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300',
        'reservation' => 'bg-violet-100 text-violet-700 dark:bg-violet-900/30 dark:text-violet-300',
        'account' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300',
        'catalog' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300',
        'other' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
    ];
    $quickReplies = [
        'Please bring your library ID when you visit the circulation desk.',
        'Your reservation is still pending. We will notify you when it is ready.',
        'This book is currently unavailable. You can place or keep a reservation request.',
        'Please visit the circulation desk so staff can verify your account.',
    ];
@endphp

<div class="h-[calc(100dvh-7.5rem)] overflow-hidden rounded-2xl border border-border bg-card text-card-foreground shadow-sm lg:h-[calc(100dvh-9rem)] lg:min-h-[660px]"
     data-chat-status-url="{{ route('chat.status', $thread) }}"
     data-chat-latest-id="{{ $thread->messages->last()?->id ?? 0 }}">
    <div class="grid h-full grid-cols-1 lg:grid-cols-[390px_minmax(0,1fr)]">
        <!-- Sidebar: Hidden on mobile, visible on desktop -->
        <aside class="hidden min-h-0 flex-col bg-card lg:border-r lg:border-border lg:flex">
            @include('partials.chat-sidebar', ['activeThreadId' => $thread->id])
        </aside>

        <!-- Conversation pane -->
        <section class="flex min-h-0 flex-col bg-background/50">
            <div class="flex h-full flex-col">
                <header class="flex shrink-0 items-center justify-between gap-2 border-b border-border bg-card px-3 py-2 sm:gap-4 sm:px-4 sm:py-2.5">
                    <div class="flex min-w-0 items-center gap-2 sm:gap-2.5">
                        <a href="{{ route('chat.index') }}" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-muted text-muted-foreground transition hover:bg-accent hover:text-foreground lg:hidden" title="Back to chats">
                            <x-icon name="chevron-right" class="h-4 w-4 rotate-180" />
                        </a>
                        <div class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-primary to-sky-500 text-xs font-black text-white shadow-sm">
                            {{ $peerInitials ?: 'LC' }}
                            @if($thread->status === 'open')
                                <span class="absolute bottom-0 right-0 h-2.5 w-2.5 rounded-full border-2 border-card bg-emerald-400"></span>
                            @endif
                        </div>
                        <div class="min-w-0">
                            <div class="flex min-w-0 flex-wrap items-center gap-1.5">
                                <h1 class="max-w-[42vw] truncate text-xs font-extrabold text-foreground sm:max-w-none sm:text-sm leading-none">{{ $peerName }}</h1>
                                <span class="rounded-full px-1.5 py-0.5 text-[9px] font-bold leading-none {{ $thread->status === 'open' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">{{ ucfirst($thread->status) }}</span>
                            </div>
                            <p class="mt-1 truncate text-[10px] font-bold text-muted-foreground leading-none">{{ $thread->subject ?: 'Library support' }}</p>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                        <span class="hidden rounded-full px-2 py-0.5 text-[9px] font-extrabold sm:inline-flex {{ $categoryTone[$thread->category] ?? $categoryTone['other'] }}">{{ $categories[$thread->category] ?? 'Other' }}</span>
                        @if($isStaff && $thread->status === 'open')
                            <form method="POST" action="{{ route('chat.close', $thread) }}">
                                @csrf
                                <button type="submit" class="inline-flex h-8 items-center justify-center rounded-full border border-border bg-background px-3 text-xs font-black text-foreground transition hover:bg-muted">
                                    Close
                                </button>
                            </form>
                        @endif
                    </div>
                </header>

                @if(session('success'))
                    <div class="shrink-0 border-b border-emerald-200 bg-emerald-50 px-4 py-1.5 text-[10px] font-semibold text-emerald-700 dark:border-emerald-900/30 dark:bg-emerald-950/20 dark:text-emerald-400">{{ session('success') }}</div>
                @endif

                <main id="chat-scroll" class="min-h-0 flex-1 overflow-y-auto bg-background/30 px-3 py-3 sm:px-4 sm:py-4">
                    <div class="mx-auto max-w-3xl space-y-2">
                        <!-- Centered conversation header in history -->
                        <div class="flex flex-col items-center justify-center py-6 text-center border-b border-border/40 mb-5 select-none">
                            <div class="relative flex h-16 w-16 items-center justify-center rounded-full bg-gradient-to-br from-primary to-sky-500 text-lg font-black text-white shadow-md mb-2.5">
                                {{ $peerInitials ?: 'LC' }}
                                @if($thread->status === 'open')
                                    <span class="absolute bottom-0 right-0 h-4 w-4 rounded-full border-2 border-card bg-emerald-400"></span>
                                @endif
                            </div>
                            <h2 class="text-sm font-black text-foreground">{{ $peerName }}</h2>
                            <p class="text-[11px] font-bold text-muted-foreground mt-0.5">{{ $thread->subject ?: 'Library support' }}</p>
                            
                            <div class="mt-2.5 flex items-center gap-1.5">
                                <span class="rounded-full px-2 py-0.5 text-[9px] font-extrabold {{ $categoryTone[$thread->category] ?? $categoryTone['other'] }}">{{ $categories[$thread->category] ?? 'Other' }}</span>
                                <span class="rounded-full px-2 py-0.5 text-[9px] font-extrabold {{ $thread->status === 'open' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">{{ ucfirst($thread->status) }}</span>
                            </div>
                            
                            @if($isStaff)
                                <p class="text-[9px] font-bold text-muted-foreground mt-2">Member Code: {{ $thread->member->member_code ?? 'N/A' }}</p>
                            @endif
                        </div>

                        @foreach($thread->messages as $message)
                            @php
                                $sentByMe = $message->sender_id === auth()->id();
                                $senderName = $message->sender->name ?? 'User';
                                $senderInitials = \Illuminate\Support\Str::of($senderName)->explode(' ')->filter()->map(fn($part) => mb_substr($part, 0, 1))->take(2)->implode('');
                            @endphp
                            <div class="flex items-end gap-2 {{ $sentByMe ? 'justify-end' : 'justify-start' }} mb-1 font-sans">
                                @unless($sentByMe)
                                    <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-slate-200 text-[9px] font-black text-slate-700 dark:bg-slate-800 dark:text-slate-200 shadow-sm" title="{{ $senderName }}">
                                        {{ $senderInitials ?: 'U' }}
                                    </div>
                                @endunless
                                <div class="max-w-[82%] sm:max-w-[75%]">
                                    <div class="{{ $sentByMe ? 'rounded-2xl rounded-br-sm bg-primary text-primary-foreground' : 'rounded-2xl rounded-tl-none bg-card text-foreground border border-border/40' }} px-3.5 py-2 shadow-sm">
                                        <p class="whitespace-pre-wrap break-words text-xs sm:text-[13px] leading-relaxed">{{ $message->body }}</p>
                                    </div>
                                    <p class="mt-0.5 px-1 text-[8.5px] font-bold text-muted-foreground/75 {{ $sentByMe ? 'text-right' : 'text-left' }}">
                                        {{ $message->created_at->format('M j, H:i') }}
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </main>

                @if($thread->status === 'open')
                    <footer class="shrink-0 border-t border-border bg-card px-3 py-2 sm:px-4 sm:py-2.5">
                        <form id="chat-reply-form" method="POST" action="{{ route('chat.messages.store', $thread) }}" class="mx-auto max-w-3xl">
                            @csrf
                            @if($isStaff)
                                <div class="mb-1 flex items-center justify-between select-none">
                                    <span class="text-[9px] font-bold uppercase tracking-wider text-muted-foreground">Quick Replies</span>
                                </div>
                                <div class="mb-2 grid grid-cols-2 gap-1.5 w-full min-w-0 select-none">
                                    @foreach($quickReplies as $reply)
                                        <button type="button"
                                                onclick="setChatReply(@js($reply))"
                                                class="inline-flex h-7 items-center justify-center rounded-full bg-muted/60 border border-border/40 px-2.5 text-[9.5px] font-bold text-foreground transition hover:bg-primary/10 hover:text-primary hover:border-primary/20 truncate"
                                                title="{{ $reply }}">
                                            {{ \Illuminate\Support\Str::limit($reply, 38) }}
                                        </button>
                                    @endforeach
                                </div>
                            @endif

                            <div class="flex items-end gap-1.5 rounded-[1.25rem] border border-border bg-background p-1 shadow-sm focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/15 sm:gap-2">
                                <textarea id="chat-reply-body"
                                          name="body"
                                          rows="1"
                                          required
                                          maxlength="4000"
                                          placeholder="Type a message..."
                                          class="max-h-28 min-h-8 flex-1 resize-none border-0 bg-transparent px-3 py-1.5 text-xs font-semibold text-foreground outline-none placeholder:text-muted-foreground/60 focus:ring-0"></textarea>
                                <button type="submit" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-sm shadow-primary/20 transition hover:opacity-90" title="Send message">
                                    <x-icon name="chevron-right" class="h-4 w-4" />
                                </button>
                            </div>
                            @error('body')
                                <span class="mt-1 block text-[10px] font-semibold text-red-600">{{ $message }}</span>
                            @enderror
                        </form>
                    </footer>
                @else
                    <footer class="shrink-0 border-t border-border bg-card px-4 py-3 select-none">
                        <div class="mx-auto max-w-3xl rounded-xl bg-muted px-4 py-2 text-xs font-extrabold text-muted-foreground text-center">
                            This conversation is closed.
                        </div>
                    </footer>
                @endif
            </div>
        </section>
    </div>
</div>

@if($thread->status === 'open')
    <script>
        function setChatReply(text) {
            const box = document.getElementById('chat-reply-body');
            if (!box) return;
            box.value = text;
            box.dispatchEvent(new Event('input'));
            box.focus();
        }

        (() => {
            const root = document.querySelector('[data-chat-status-url]');
            const scroll = document.getElementById('chat-scroll');
            const replyBox = document.getElementById('chat-reply-body');
            const replyForm = document.getElementById('chat-reply-form');

            if (scroll) {
                scroll.scrollTop = scroll.scrollHeight;
            }

            if (replyBox) {
                const resize = () => {
                    replyBox.style.height = 'auto';
                    replyBox.style.height = Math.min(replyBox.scrollHeight, 144) + 'px';
                };
                replyBox.addEventListener('input', resize);
                replyBox.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter' && !event.shiftKey) {
                        event.preventDefault();
                        if (replyBox.value.trim() && replyForm) {
                            replyForm.submit();
                        }
                    }
                });
                resize();
            }

            if (!root) return;

            const statusUrl = root.dataset.chatStatusUrl;
            let latestId = Number(root.dataset.chatLatestId || 0);

            window.setInterval(async () => {
                if (document.hidden) return;

                try {
                    const response = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
                    if (!response.ok) return;

                    const data = await response.json();
                    const nextLatestId = Number(data.latest_message_id || 0);

                    if (nextLatestId > latestId && (!replyBox || replyBox.value.trim() === '')) {
                        window.location.reload();
                    }

                    latestId = Math.max(latestId, nextLatestId);
                } catch (error) {
                    // Chat remains usable if polling is interrupted.
                }
            }, 8000);
        })();
    </script>
@endif
@endsection
