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

<div class="border-b border-border p-3 bg-card shrink-0">
    @if(session('success') && !isset($activeThreadId))
        <div class="mb-3 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 dark:border-emerald-900/30 dark:bg-emerald-950/20 dark:text-emerald-400">{{ session('success') }}</div>
    @endif

    <div class="flex items-center justify-between gap-3">
        <div>
            <p class="text-[9px] font-extrabold uppercase tracking-[0.14em] text-muted-foreground">{{ $isStaff ? 'Support Inbox' : 'Messages' }}</p>
            <h1 class="mt-0.5 text-lg font-black tracking-tight text-foreground">Library Chat</h1>
        </div>
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-sm shadow-primary/20">
            <x-icon name="chat" class="h-4.5 w-4.5" />
        </span>
    </div>

    <form method="GET" action="{{ route('chat.index') }}" class="mt-3 space-y-2">
        <input type="hidden" name="status" value="{{ $status }}">
        @if($category !== 'all')
            <input type="hidden" name="category" value="{{ $category }}">
        @endif
        <label class="relative block">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-muted-foreground/60" />
            <input type="search"
                   name="q"
                   value="{{ $search }}"
                   placeholder="{{ $isStaff ? 'Search people or messages' : 'Search your chats' }}"
                   class="h-9 w-full rounded-full border border-border bg-muted/40 pl-9 pr-3 text-xs font-semibold text-foreground outline-none transition placeholder:text-muted-foreground/60 focus:border-primary focus:bg-background focus:ring-2 focus:ring-primary/15">
        </label>
    </form>

    <div class="mt-2.5 space-y-2">
        <!-- Status Filter -->
        <div class="flex items-center gap-2">
            <span class="text-[9px] font-black uppercase tracking-wider text-muted-foreground w-10 shrink-0">Status</span>
            <div class="flex flex-1 flex-wrap gap-1 items-center">
                @foreach($statusOptions as $value => $label)
                    <a href="{{ route('chat.index', array_filter(['status' => $value, 'category' => $category !== 'all' ? $category : null, 'q' => $search ?: null])) }}"
                       class="inline-flex h-6 items-center justify-center rounded-full px-2.5 text-[10px] font-extrabold transition {{ $status === $value ? 'bg-primary text-primary-foreground shadow-sm' : 'bg-muted text-foreground hover:bg-accent' }}">
                        {{ $label }}
                    </a>
                @endforeach
                @if($hasFilters)
                    <a href="{{ route('chat.index') }}"
                       class="inline-flex h-6 items-center justify-center rounded-full px-2 text-[10px] font-extrabold text-muted-foreground transition hover:bg-muted hover:text-foreground">
                        Clear
                    </a>
                @endif
            </div>
        </div>

        <!-- Topic Filter -->
        <div class="flex items-start gap-2">
            <span class="text-[9px] font-black uppercase tracking-wider text-muted-foreground w-10 shrink-0 mt-1">Topic</span>
            <div class="flex flex-1 flex-wrap gap-1 items-center">
                <a href="{{ route('chat.index', array_filter(['status' => $status, 'q' => $search ?: null])) }}"
                   class="inline-flex h-6 items-center justify-center rounded-full px-2.5 text-[10px] font-extrabold transition {{ $category === 'all' ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-950' : 'bg-muted text-foreground hover:bg-accent' }}">
                    All
                </a>
                @foreach($categories as $value => $label)
                    <a href="{{ route('chat.index', array_filter(['status' => $status, 'category' => $value, 'q' => $search ?: null])) }}"
                       class="inline-flex h-6 items-center justify-center rounded-full px-2.5 text-[10px] font-extrabold transition shrink-0 {{ $category === $value ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-950' : 'bg-muted text-foreground hover:bg-accent' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</div>

<div class="min-h-0 flex-1 overflow-y-auto p-1.5 space-y-0.5 bg-card">
    @forelse($threads as $thread)
        @php
            $latest = $thread->latestMessage;
            $memberName = $thread->member->user->name ?? 'Member';
            $displayName = $isStaff ? $memberName : 'Library Staff';
            $initials = \Illuminate\Support\Str::of($displayName)->explode(' ')->filter()->map(fn($part) => mb_substr($part, 0, 1))->take(2)->implode('');
            $isUnread = $thread->unread_count > 0;
            $isActive = isset($activeThreadId) && $activeThreadId === $thread->id;
        @endphp
        <a href="{{ route('chat.show', $thread) }}" class="block select-none font-sans">
            <div class="flex gap-2.5 rounded-xl px-2.5 py-2 transition-all duration-150 items-center {{ $isActive ? 'bg-primary/10 text-primary dark:bg-primary/20 dark:text-primary-foreground' : ($isUnread ? 'bg-primary/5 hover:bg-muted/70' : 'hover:bg-muted/70') }}">
                <div class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-primary to-sky-500 text-xs font-black text-white shadow-sm">
                    {{ $initials ?: 'LC' }}
                    @if($thread->status === 'open')
                        <span class="absolute bottom-0 right-0 h-2.5 w-2.5 rounded-full border-2 border-card bg-emerald-400"></span>
                    @endif
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-baseline justify-between gap-1.5">
                        <p class="truncate text-xs font-extrabold text-foreground">{{ $displayName }}</p>
                        <span class="shrink-0 text-[9px] font-bold text-muted-foreground/80">{{ $latest ? $latest->created_at->diffForHumans(null, true) : $thread->created_at->diffForHumans(null, true) }}</span>
                    </div>
                    <p class="mt-0.5 truncate text-[10px] font-bold text-muted-foreground">{{ $thread->subject ?: 'Library support' }}</p>
                    <div class="mt-1 flex items-center gap-1.5">
                        <p class="min-w-0 flex-1 truncate text-[11px] {{ $isUnread ? 'font-extrabold text-foreground' : 'font-medium text-muted-foreground/75' }}">
                            {{ $latest ? \Illuminate\Support\Str::limit($latest->body, 50) : 'No messages yet.' }}
                        </p>
                        @if($isUnread)
                            <span class="flex h-4.5 min-w-4.5 shrink-0 items-center justify-center rounded-full bg-primary px-1 text-[9px] font-black text-primary-foreground">{{ $thread->unread_count }}</span>
                        @endif
                    </div>
                </div>
            </div>
        </a>
    @empty
        <div class="px-4 py-12 text-center select-none">
            <div class="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-muted text-muted-foreground/60">
                <x-icon name="chat" class="h-5 w-5" />
            </div>
            <h3 class="text-xs font-black text-foreground">{{ $hasFilters ? 'No matches' : 'No chats yet' }}</h3>
            <p class="mx-auto mt-1 max-w-[200px] text-[10px] leading-relaxed text-muted-foreground">
                {{ $isStaff ? 'Messages will appear here.' : 'Start a conversation with library staff.' }}
            </p>
        </div>
    @endforelse
</div>

@if($threads->hasPages())
    <div class="border-t border-border px-3 py-2 bg-card text-xs select-none">{{ $threads->links() }}</div>
@endif
