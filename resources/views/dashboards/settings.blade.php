@extends('layouts.app')
@section('title', 'Settings')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight text-foreground font-serif">Settings</h1>
    <p class="text-xs text-muted-foreground mt-0.5 font-medium font-sans">Profile, library rules, and system health.</p>
</div>

@if($user->isStaff() && !$hasSystemKey)
    <div class="mb-6 rounded-xl bg-rose-50 dark:bg-rose-950/40 p-4 text-sm text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-900/50 flex items-center gap-2 animate-fade-in">
        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        </svg>
        <span class="font-semibold">Server is down. No Groq API Key has been configured in the system. AI cataloging, recommendation generation, and PDF imports are currently disabled. @if($user->isAdmin()) Please add a valid key below to enable them. @endif</span>
    </div>
@endif

@if(session('success'))
    <div class="mb-6 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 p-4 text-sm text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900/50 flex items-center gap-2 animate-fade-in">
        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span class="font-semibold">{{ session('success') }}</span>
    </div>
@endif

@if($user->isMember())
    <!-- Member Dashboard Content placed on Member Profile page -->
    @php
        $dueSoon = $activeBorrows->filter(fn($b) => $b->due_date && now()->diffInDays($b->due_date, false) <= 3 && now()->diffInDays($b->due_date, false) >= 0);
        $overdue = $activeBorrows->filter(fn($b) => $b->status === 'overdue' || ($b->due_date && now()->gt($b->due_date)));
        $gradients = [
            'bg-gradient-to-br from-cyan-500 to-teal-650 dark:from-cyan-600 dark:to-teal-800',
            'bg-gradient-to-br from-rose-500 to-red-600 dark:from-rose-700 dark:to-red-800',
            'bg-gradient-to-br from-blue-500 to-indigo-700 dark:from-blue-700 dark:to-indigo-900',
            'bg-gradient-to-br from-amber-500 to-orange-600 dark:from-amber-600 dark:to-orange-850',
        ];
    @endphp

    @if($memberStats['outstanding_fine'] > 0 || $overdue->isNotEmpty())
        <div class="mb-6 rounded-xl border border-red-200 dark:border-red-900/30 bg-red-50 dark:bg-red-900/20 px-4 py-3 text-sm font-semibold text-red-700 dark:text-red-400 animate-fade-in">
            {{ $overdue->count() }} {{ Str::plural('book', $overdue->count()) }} overdue. Outstanding fine: {{ library_money($memberStats['outstanding_fine']) }}.
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
        
        <!-- Left Side: Profile & Checkouts (8 cols) -->
        <div class="lg:col-span-8 space-y-6">
            
            <!-- Welcome Header Card -->
            <section class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between rounded-3xl bg-gradient-to-r from-blue-600 to-indigo-700 border border-blue-500/20 p-6 text-white shadow-lg shadow-blue-500/10 relative overflow-hidden">
                <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(255,255,255,0.12),transparent)] pointer-events-none"></div>
                <div class="absolute -right-10 -bottom-10 h-40 w-40 rounded-full bg-white/5 blur-2xl pointer-events-none"></div>
                
                <div class="flex items-center gap-4 relative z-10">
                    <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-white/15 border border-white/15 text-xl font-black text-white shadow-inner">
                        {{ \Illuminate\Support\Str::of($user->name)->explode(' ')->map(fn($p) => mb_substr($p, 0, 1))->take(2)->implode('') }}
                    </div>
                    <div>
                        <p class="text-[9px] font-black uppercase tracking-[0.2em] text-white/70">Adaptive Library System Profile</p>
                        <h1 class="text-2xl font-black tracking-tight text-white mt-0.5">{{ $user->name }}</h1>
                        <div class="mt-2.5 flex flex-wrap gap-2">
                            <span class="rounded-full bg-white/10 px-3 py-1 text-[10px] font-bold text-white border border-white/10 backdrop-blur-md">Card #{{ $memberStats['member_code'] }}</span>
                            <span class="rounded-full px-3 py-1 text-[10px] font-bold border backdrop-blur-md {{ $memberStats['membership_expired'] ? 'bg-rose-500/20 border-rose-500/30 text-rose-200' : 'bg-emerald-500/20 border-emerald-500/30 text-emerald-200' }}">
                                {{ $memberStats['membership_expired'] ? 'Renewal Needed' : 'Active Member' }}
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Profile Settings Form -->
            <div class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm">
                <h2 class="text-base font-bold text-foreground font-serif mb-6">Profile Settings</h2>
                <form method="POST" action="{{ route('system.settings.save') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wide">Full name</label>
                            <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                                   class="mt-1.5 block w-full rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm placeholder:text-muted-foreground shadow-sm transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wide">Email</label>
                            <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                                   class="mt-1.5 block w-full rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm placeholder:text-muted-foreground shadow-sm transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wide">Phone</label>
                            <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="+1 (555) 014-2099"
                                   class="mt-1.5 block w-full rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm placeholder:text-muted-foreground shadow-sm transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wide">Department</label>
                            <input type="text" name="department" value="{{ old('department', $user->department) }}" placeholder="Student / General"
                                   class="mt-1.5 block w-full rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm placeholder:text-muted-foreground shadow-sm transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                        </div>
                    </div>
                    <div class="pt-2">
                        <button type="submit" class="inline-flex items-center rounded-xl bg-slate-900 text-white dark:bg-slate-100 dark:text-slate-900 px-5 py-2.5 text-sm font-bold shadow-sm hover:bg-slate-800 dark:hover:bg-slate-200 transition">Save changes</button>
                    </div>
                </form>
            </div>

            <!-- Active Borrowed Books Grid -->
            <div class="rounded-2xl border border-border bg-card p-6 shadow-sm">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-muted-foreground">Personal shelf</p>
                        <h2 class="text-base font-bold text-foreground">Borrowed Books</h2>
                    </div>
                    <a href="{{ route('member.history') }}" class="text-xs font-bold text-primary">View history</a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    @forelse($activeBorrows as $b)
                        @php
                            $book = $b->book;
                            $dLeft = $b->due_date ? now()->startOfDay()->diffInDays($b->due_date->copy()->startOfDay(), false) : null;
                            $late = $dLeft !== null && $dLeft < 0;
                            $gradientClass = $gradients[$book->id % count($gradients)];
                        @endphp
                        <a href="{{ route('books.show', $book) }}" 
                           class="group relative aspect-[4/3] rounded-3xl {{ $gradientClass }} shadow-md hover:shadow-lg transition-all duration-350 hover:-translate-y-1 flex flex-col justify-between p-5 text-white border border-white/10 overflow-hidden">
                            <div class="absolute inset-0 bg-gradient-to-tr from-transparent via-white/5 to-white/10 pointer-events-none"></div>
                            
                            <div class="flex items-center justify-between w-full relative z-10">
                                @if($late)
                                    <span class="inline-flex items-center rounded-full bg-amber-500/20 border border-amber-500/30 px-2.5 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-amber-200 animate-pulse">
                                        {{ abs($dLeft) }}d Overdue
                                    </span>
                                @elseif($dLeft !== null && $dLeft <= 3)
                                    <span class="inline-flex items-center rounded-full bg-amber-500/20 border border-amber-450/30 px-2.5 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-amber-100">
                                        Due in {{ $dLeft }}d
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-blue-500/20 border border-blue-450/30 px-2.5 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-blue-100">
                                        Active Loan
                                    </span>
                                @endif
                                <div class="h-7 w-7 rounded-lg bg-white/15 border border-white/10 flex items-center justify-center text-white/80 group-hover:scale-110 transition duration-300">
                                    <x-icon name="book" class="h-4 w-4" />
                                </div>
                            </div>

                            @if($book->cover_image)
                                <div class="my-auto mx-auto w-12 aspect-[2/3] rounded overflow-hidden shadow border border-white/20 transform group-hover:scale-105 transition duration-300">
                                    <img src="{{ $book->cover_image }}" alt="{{ $book->title }}" class="h-full w-full object-cover">
                                </div>
                            @endif

                            <div class="space-y-2.5 relative z-10">
                                <div>
                                    <h3 class="font-sans font-black text-sm text-white tracking-tight leading-tight line-clamp-1" title="{{ $book->title }}">
                                        {{ $book->title }}
                                    </h3>
                                    <p class="text-[9px] text-white/70 font-bold uppercase tracking-wider mt-0.5 truncate">{{ $book->author }}</p>
                                </div>
                                <div class="text-[9px] font-mono font-bold text-white/60 pt-0.5 border-t border-white/10 flex justify-between items-center">
                                    <span>Due: {{ optional($b->due_date)->format('M j, Y') }}</span>
                                    @if($b->live_fine_amount > 0)
                                        <span class="text-rose-200 font-black">{{ library_money($b->live_fine_amount) }}</span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    @empty
                        <div class="col-span-full py-10 text-center">
                            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-primary/10 text-primary">
                                <x-icon name="book" class="h-6 w-6" />
                            </div>
                            <p class="mt-3 text-sm font-bold text-foreground">No borrowed books</p>
                            <p class="mt-1 text-xs text-muted-foreground">Your active checkouts will appear here.</p>
                        </div>
                    @endforelse
                </div>
            </div>

        </div>

        <!-- Right Side: Stats & Lists (4 cols) -->
        <div class="lg:col-span-4 space-y-6">
            
            <!-- Library Cards Statistics Widget -->
            <div class="rounded-2xl border border-border bg-card p-5 shadow-sm space-y-4">
                <h3 class="text-xs font-black uppercase tracking-wider text-muted-foreground border-b border-border pb-3">Library Card Status</h3>
                
                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <p class="text-[9px] font-bold uppercase text-blue-600 dark:text-blue-400">Borrowed</p>
                        <p class="text-2xl font-black text-foreground">{{ $memberStats['active_borrows'] }}</p>
                        <p class="text-[10px] text-muted-foreground">Max 3 books</p>
                    </div>
                    <div class="space-y-1">
                        <p class="text-[9px] font-bold uppercase text-amber-600 dark:text-amber-500">Due Soon</p>
                        <p class="text-2xl font-black text-foreground">{{ $dueSoon->count() }}</p>
                        <p class="text-[10px] text-muted-foreground">Next 3 days</p>
                    </div>
                    <div class="space-y-1 pt-2">
                        <p class="text-[9px] font-bold uppercase text-purple-600 dark:text-purple-400">Reservations</p>
                        <p class="text-2xl font-black text-foreground">{{ $memberStats['active_reservations'] }}</p>
                        <p class="text-[10px] text-muted-foreground">Holds queue</p>
                    </div>
                    <div class="space-y-1 pt-2">
                        <p class="text-[9px] font-bold uppercase text-emerald-600 dark:text-emerald-400">Fines Due</p>
                        <p class="text-2xl font-black text-foreground">{{ library_money($memberStats['outstanding_fine']) }}</p>
                        <p class="text-[10px] text-muted-foreground">Accrued</p>
                    </div>
                </div>
            </div>

            <!-- My Reservations holds -->
            <div class="rounded-2xl border border-border bg-card p-5 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-border pb-3">
                    <h3 class="text-xs font-black uppercase tracking-wider text-muted-foreground">My Reservations</h3>
                    <a href="{{ route('reservations.index') }}" class="text-[10px] font-bold text-primary">View all</a>
                </div>
                <div class="space-y-2.5">
                    @forelse($reservations as $r)
                        <div class="rounded-xl bg-muted/60 p-3 text-xs space-y-1">
                            <p class="font-bold text-foreground truncate">{{ $r->book->title ?? 'Book' }}</p>
                            <div class="flex items-center justify-between text-[10px]">
                                <span class="text-muted-foreground font-mono">Requested {{ $r->created_at->diffForHumans() }}</span>
                                <span class="rounded bg-primary/10 text-primary px-1.5 py-0.5 font-bold uppercase tracking-wider">{{ $r->status }}</span>
                            </div>
                        </div>
                    @empty
                        <p class="text-center text-xs text-muted-foreground py-2">No active hold requests.</p>
                    @endforelse
                </div>
            </div>

            <!-- Recent Reviews -->
            <div class="rounded-2xl border border-border bg-card p-5 shadow-sm space-y-4">
                <h3 class="text-xs font-black uppercase tracking-wider text-muted-foreground border-b border-border pb-3">Recent Reviews</h3>
                <div class="space-y-2.5">
                    @forelse($reviews as $rv)
                        <div class="rounded-xl bg-muted/60 p-3 text-xs space-y-1">
                            <p class="font-bold text-foreground truncate">{{ $rv->book->title ?? 'Book' }}</p>
                            <p class="text-muted-foreground text-[10px] line-clamp-2">
                                <span class="text-amber-500 font-extrabold">{{ $rv->rating }}★</span> &middot; {{ $rv->comment ?: 'No comments' }}
                            </p>
                        </div>
                    @empty
                        <p class="text-center text-xs text-muted-foreground py-2">No reviews written yet.</p>
                    @endforelse
                </div>
            </div>

        </div>

    </div>
@else
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
        
        <!-- Left Side: Profile & Settings -->
        <div class="{{ $user->isStaff() ? 'lg:col-span-7' : 'lg:col-span-12' }} space-y-6">
            <!-- Welcome Header Card -->
            <section class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between rounded-3xl bg-gradient-to-r from-blue-600 to-indigo-700 border border-blue-500/20 p-6 text-white shadow-lg shadow-blue-500/10 relative overflow-hidden mb-6">
                <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(255,255,255,0.12),transparent)] pointer-events-none"></div>
                <div class="absolute -right-10 -bottom-10 h-40 w-40 rounded-full bg-white/5 blur-2xl pointer-events-none"></div>
                
                <div class="flex items-center gap-4 relative z-10">
                    <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-white/15 border border-white/15 text-xl font-black text-white shadow-inner">
                        {{ \Illuminate\Support\Str::of($user->name)->explode(' ')->map(fn($p) => mb_substr($p,0,1))->take(2)->implode('') }}
                    </div>
                    <div>
                        <p class="text-[9px] font-black uppercase tracking-[0.2em] text-white/70">Adaptive Library System Profile</p>
                        <h1 class="text-2xl font-black tracking-tight text-white mt-0.5">{{ $user->name }}</h1>
                        <div class="mt-2.5 flex flex-wrap gap-2">
                            <span class="rounded-full bg-white/10 px-3 py-1 text-[10px] font-bold text-white border border-white/10 backdrop-blur-md uppercase tracking-wide">
                                {{ $user->role }}
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Profile Settings Form -->
            <div class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm">
                <h2 class="text-base font-bold text-foreground font-serif mb-6">Profile Settings</h2>
                <form method="POST" action="{{ route('system.settings.save') }}" class="space-y-4">
                @csrf
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wide">Full name</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                               class="mt-1.5 block w-full rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm placeholder:text-muted-foreground shadow-sm transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary @error('name') border-red-500 @enderror">
                        @error('name')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <div>
                        <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wide">Email</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                               class="mt-1.5 block w-full rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm placeholder:text-muted-foreground shadow-sm transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary @error('email') border-red-500 @enderror">
                        @error('email')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wide">Phone</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="+1 (555) 014-2099"
                               class="mt-1.5 block w-full rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm placeholder:text-muted-foreground shadow-sm transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary @error('phone') border-red-500 @enderror">
                        @error('phone')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <div>
                        <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wide">Department</label>
                        <input type="text" name="department" value="{{ old('department', $user->department) }}" placeholder="Reference & Cataloging"
                               class="mt-1.5 block w-full rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm placeholder:text-muted-foreground shadow-sm transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary @error('department') border-red-500 @enderror">
                        @error('department')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                @if($user->isStaff())
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @if($user->isAdmin())
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wide">Groq API Key</label>
                        <input type="password" name="groq_api_key" value="{{ old('groq_api_key', $user->groq_api_key) }}" placeholder="gsk_••••••••••••••••••••••••" required
                               class="mt-1.5 block w-full rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm placeholder:text-muted-foreground shadow-sm transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary @error('groq_api_key') border-red-500 @enderror">
                        <p class="text-[10px] text-muted-foreground mt-1">Provide your Groq API Key to enable cataloging and AI recommendations.</p>
                        @error('groq_api_key')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    @endif

                </div>
                @endif

                @if($user->isMember())
                <div class="rounded-xl border border-border bg-muted/30 p-4">
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wide">Reading interests</label>
                    <div class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-2">
                        @foreach($subjects as $subject)
                            <div class="rounded-xl border border-border bg-card p-3">
                                <label class="flex cursor-pointer items-center gap-2 text-xs font-extrabold text-foreground">
                                    <input type="checkbox" name="subject_ids[]" value="{{ $subject->id }}" @checked(in_array($subject->id, old('subject_ids', $selectedSubjectIds), true))
                                           class="h-3.5 w-3.5 rounded border-input text-primary focus:ring-primary">
                                    <span>{{ $subject->name }}</span>
                                </label>
                                @if($subject->children->isNotEmpty())
                                    <div class="mt-2 flex flex-wrap gap-1.5">
                                        @foreach($subject->children as $child)
                                            <label class="inline-flex cursor-pointer items-center gap-1 rounded-lg border border-border px-2 py-1 text-[10px] font-bold text-muted-foreground">
                                                <input type="checkbox" name="subject_ids[]" value="{{ $child->id }}" @checked(in_array($child->id, old('subject_ids', $selectedSubjectIds), true))
                                                       class="h-3 w-3 rounded border-input text-primary focus:ring-primary">
                                                <span>{{ $child->name }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    @error('subject_ids')
                        <p class="mt-2 text-xs text-red-500">{{ $message }}</p>
                    @enderror
                </div>
                @endif

                <div class="pt-2">
                    <button type="submit"
                            class="inline-flex items-center rounded-xl bg-slate-900 text-white dark:bg-slate-100 dark:text-slate-900 px-5 py-2.5 text-sm font-bold shadow-sm hover:bg-slate-800 dark:hover:bg-slate-200 transition">
                        Save changes
                    </button>
                </div>
            </form>
        </div>
        </div>

        <!-- Library Rules Card (Right) -->
        @if($user->isStaff())
        <div class="lg:col-span-5 rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm flex flex-col justify-between">
            <div>
                <h2 class="text-base font-bold text-foreground font-serif">Library rules</h2>
                <p class="text-xs text-muted-foreground mt-0.5 mb-6">Read-only - configured by administrator</p>

                <div class="divide-y divide-border">
                    <div class="flex items-center justify-between py-3.5 text-sm">
                        <span class="text-muted-foreground font-medium">Fine rate</span>
                        <span class="font-bold text-foreground font-mono">{{ library_money($finePerDay) }} / overdue day</span>
                    </div>
                    <div class="flex items-center justify-between py-3.5 text-sm">
                        <span class="text-muted-foreground font-medium">Borrow limit</span>
                        <span class="font-bold text-foreground font-mono">3 active books per member</span>
                    </div>
                    <div class="flex items-center justify-between py-3.5 text-sm">
                        <span class="text-muted-foreground font-medium">Loan duration</span>
                        <span class="font-bold text-foreground font-mono">14 days</span>
                    </div>
                    <div class="flex items-center justify-between py-3.5 text-sm">
                        <span class="text-muted-foreground font-medium">Reservation hold</span>
                        <span class="font-bold text-foreground font-mono">48 hours after notification</span>
                    </div>
                    <div class="flex items-center justify-between py-3.5 text-sm">
                        <span class="text-muted-foreground font-medium">Max fine to borrow</span>
                        <span class="font-bold text-foreground font-mono">{{ library_money(5) }}</span>
                    </div>
                </div>
            </div>
        </div>
        @endif

        </div>

@endif

<!-- System Health Row (Bottom) - Admin/Librarian Only -->
@if($user->isStaff())
<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    
    <!-- AI Provider Card -->
    <div class="rounded-2xl border border-border bg-card p-5 shadow-sm min-w-0">
        <div class="flex items-center justify-between mb-3.5">
            <span class="text-[10px] font-bold text-muted-foreground uppercase tracking-widest">AI Provider</span>
            @if($hasSystemKey)
            <div class="flex items-center gap-1.5">
                <div class="h-1.5 w-1.5 rounded-full bg-emerald-500 shadow-[0_0_8px_rgba(16,185,129,0.5)]"></div>
                <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider">Healthy</span>
            </div>
            @else
            <div class="flex items-center gap-1.5">
                <div class="h-1.5 w-1.5 rounded-full bg-rose-500 shadow-[0_0_8px_rgba(244,63,94,0.5)] animate-pulse"></div>
                <span class="text-[10px] font-bold text-rose-600 dark:text-rose-400 uppercase tracking-wider">Down</span>
            </div>
            @endif
        </div>
        <div class="space-y-3.5 min-w-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400">
                    <x-icon name="sparkles" class="h-4.5 w-4.5" />
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-bold text-foreground truncate">Groq &middot; {{ str_replace('llama3-70b-8192', 'llama-3.1', $currentModel) }}</p>
                    <p class="text-[10px] text-muted-foreground font-medium mt-0.5">4.2s avg response time</p>
                </div>
            </div>
            
            <!-- Model Selector -->
            <form method="POST" action="{{ route('system.settings.ai-model') }}" class="pt-2 border-t border-border space-y-2">
                @csrf
                <label class="block text-[9px] font-bold text-muted-foreground uppercase tracking-wider mb-2">Switch Model</label>
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <select name="ai_model" class="w-full min-w-0 rounded-lg border border-input bg-background text-foreground text-xs px-2.5 py-1.5 shadow-sm focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                        @foreach($availableModels as $key => $label)
                            <option value="{{ $key }}" @selected($key === $currentModel)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="w-full sm:w-auto shrink-0 rounded-lg bg-primary text-primary-foreground text-xs font-bold px-3 py-1.5 hover:bg-primary/90 transition">
                        Update
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Queue Worker Card -->
    <div class="rounded-2xl border border-border bg-card p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3.5">
            <span class="text-[10px] font-bold text-muted-foreground uppercase tracking-widest">Queue Worker</span>
            <div class="flex items-center gap-1.5">
                <div class="h-1.5 w-1.5 rounded-full bg-emerald-500 shadow-[0_0_8px_rgba(16,185,129,0.5)]"></div>
                <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider">Running</span>
            </div>
        </div>
        <div class="flex items-center gap-2.5">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
            </div>
            <div>
                <p class="text-xs font-bold text-foreground">2 workers active</p>
                <p class="text-[10px] text-muted-foreground font-medium mt-0.5 {{ $failedJobsCount > 0 ? 'text-red-500 font-bold' : '' }}">
                    {{ $failedJobsCount }} failed jobs
                </p>
            </div>
        </div>
    </div>

    <!-- API Key Card -->
    <div class="rounded-2xl border border-border bg-card p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3.5">
            <span class="text-[10px] font-bold text-muted-foreground uppercase tracking-widest">API Key</span>
            <div class="flex items-center gap-1.5">
                <div class="h-1.5 w-1.5 rounded-full bg-emerald-500 shadow-[0_0_8px_rgba(16,185,129,0.5)]"></div>
                <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider">Configured</span>
            </div>
        </div>
        <div class="flex items-center gap-2.5">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
            </div>
            <div>
                <p class="text-xs font-bold text-foreground font-mono">{{ $apiKeyMasked }}</p>
                <p class="text-[10px] text-muted-foreground font-medium mt-0.5">{{ $user->groq_usage_count ?? 0 }} API calls recorded</p>
            </div>
        </div>
    </div>

</div>
@endif
@endsection
