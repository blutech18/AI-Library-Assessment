@extends('layouts.app')
@section('title', 'Borrows')

@section('content')
@php
    $isStaff = auth()->user()->isStaff();
    $queue ??= $isStaff ? 'borrow' : 'history';
    $isReturnQueue = $isStaff && $queue === 'return';
    $pageTitle = $isStaff ? ($isReturnQueue ? 'Return Queue' : 'Borrow Request') : 'Transaction History';
    $pageSubtitle = $isStaff
        ? ($isReturnQueue ? 'Process active and overdue book returns.' : 'Issue books and review borrowed, overdue, returned, and cancelled request activity.')
        : 'Review your active loans and completed reading history.';
    $listTitle = $isStaff ? ($isReturnQueue ? 'Books Awaiting Return' : 'Borrow Requests') : 'Transaction History';
@endphp
<div x-data="borrowManager(
    {{ json_encode($members->map(fn($m) => [
        'id' => $m->id,
        'code' => $m->member_code,
        'name' => $m->user->name,
        'email' => $m->user->email,
        'active' => $m->active_borrows_count ?? $m->activeBorrows()->count(),
        'fine' => $m->live_fine_total,
        'profile' => route('members.show', $m),
    ])->values()) }},
    {{ json_encode($books->map(function($b) {
        $genreCovers = [
            'Science Fiction'  => 'https://images.unsplash.com/photo-1451187580459-43490279c0fa?auto=format&fit=crop&w=400&q=80',
            'Sci-Fi'           => 'https://images.unsplash.com/photo-1451187580459-43490279c0fa?auto=format&fit=crop&w=400&q=80',
            'Fantasy'          => 'https://images.unsplash.com/photo-1518005020951-eccb494ad742?auto=format&fit=crop&w=400&q=80',
            'Technology'       => 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?auto=format&fit=crop&w=400&q=80',
            'Computer Science' => 'https://images.unsplash.com/photo-1511447333015-45b65e60f6d5?auto=format&fit=crop&w=400&q=80',
            'History'          => 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=400&q=80',
            'Romance'          => 'https://images.unsplash.com/photo-1518199266791-5375a83190b7?auto=format&fit=crop&w=400&q=80',
            'Mystery'          => 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&w=400&q=80',
            'Thriller'         => 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&w=400&q=80',
            'Biography'        => 'https://images.unsplash.com/photo-1474932430478-367dbb6832c1?auto=format&fit=crop&w=400&q=80',
            'Self-Help'        => 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?auto=format&fit=crop&w=400&q=80',
            'Philosophy'       => 'https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=400&q=80',
            'Psychology'       => 'https://images.unsplash.com/photo-1527856263669-12c3a0af2aa6?auto=format&fit=crop&w=400&q=80',
            'Business'         => 'https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=400&q=80',
            'Economics'        => 'https://images.unsplash.com/photo-1444653614773-995cb1ef9efa?auto=format&fit=crop&w=400&q=80',
            'Politics'         => 'https://images.unsplash.com/photo-1529107386315-e1a2ed48a620?auto=format&fit=crop&w=400&q=80',
            'Science'          => 'https://images.unsplash.com/photo-1532094349884-543559759b6f?auto=format&fit=crop&w=400&q=80',
            'Art'              => 'https://images.unsplash.com/photo-1513364776144-60967b0f800f?auto=format&fit=crop&w=400&q=80',
            'Music'            => 'https://images.unsplash.com/photo-1470225620780-dba8ba36b745?auto=format&fit=crop&w=400&q=80',
            'Travel'           => 'https://images.unsplash.com/photo-1476514525535-07fb3b4ae5f1?auto=format&fit=crop&w=400&q=80',
            'Dystopian'        => 'https://images.unsplash.com/photo-1635070041078-e363dbe005cb?auto=format&fit=crop&w=400&q=80',
            'Classic'          => 'https://images.unsplash.com/photo-1544947950-fa07a98d237f?auto=format&fit=crop&w=400&q=80',
            'Children'         => 'https://images.unsplash.com/photo-1503676260728-1c00da094a0b?auto=format&fit=crop&w=400&q=80',
            'Education'        => 'https://images.unsplash.com/photo-1503676260728-1c00da094a0b?auto=format&fit=crop&w=400&q=80',
            'default'          => 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&w=400&q=80',
        ];
        $cover = $b->cover_image ? asset('storage/' . $b->cover_image) : ($genreCovers[trim($b->genre)] ?? $genreCovers['default']);
        return [
            'id' => $b->id,
            'title' => $b->title,
            'author' => $b->author,
            'genre' => $b->genre ?: 'General',
            'year' => $b->published_year,
            'cover' => $cover,
            'available' => $b->available_copies,
            'total' => $b->total_copies,
        ];
    })->values()) }},
    {{ app(\App\Services\LibrarySettings::class)->defaultBorrowDuration() }}
)">

    {{-- Operational header --}}
    <div class="mb-6 rounded-3xl border border-border bg-card/60 backdrop-blur-xl text-card-foreground shadow-sm px-5 sm:px-8 py-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
            <div class="flex items-center gap-4">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-primary/20 to-primary/5 text-primary ring-1 ring-inset ring-primary/20 shadow-inner">
                    <x-icon name="borrows" class="h-7 w-7" />
                </div>
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-foreground">{{ $pageTitle }}</h1>
                    <p class="text-sm text-muted-foreground mt-1 font-medium">{{ $pageSubtitle }}</p>
                </div>
            </div>
        </div>
        
        {{-- Stats Row --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4">
            <!-- Card 1: Total Records (Blue) -->
            <div class="relative overflow-hidden rounded-2xl border border-blue-500/20 bg-gradient-to-br from-blue-500 to-indigo-600 p-5 text-white shadow-lg shadow-blue-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-blue-500/30 flex flex-col justify-between min-h-[110px] group">
                <div class="relative z-10">
                    <p class="text-[10px] font-extrabold uppercase tracking-widest text-white/80">Total Records</p>
                    <p class="text-2xl font-black tracking-tight mt-1">{{ $counts['total'] }}</p>
                </div>
                <x-icon name="borrows" class="absolute right-4 bottom-4 h-12 w-12 text-white/10 group-hover:scale-110 transition duration-300 pointer-events-none" />
            </div>
            <!-- Card 2: Borrowed (Purple) -->
            <div class="relative overflow-hidden rounded-2xl border border-purple-500/20 bg-gradient-to-br from-purple-500 to-fuchsia-600 p-5 text-white shadow-lg shadow-purple-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-purple-500/30 flex flex-col justify-between min-h-[110px] group">
                <div class="relative z-10">
                    <p class="text-[10px] font-extrabold uppercase tracking-widest text-white/80">Borrowed</p>
                    <p class="text-2xl font-black tracking-tight mt-1">{{ $counts['active'] }}</p>
                </div>
                <x-icon name="borrows" class="absolute right-4 bottom-4 h-12 w-12 text-white/10 group-hover:scale-110 transition duration-300 pointer-events-none" />
            </div>
            <!-- Card 3: Overdue (Orange) -->
            <div class="relative overflow-hidden rounded-2xl border border-amber-500/20 bg-gradient-to-br from-amber-500 to-orange-600 p-5 text-white shadow-lg shadow-amber-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-amber-500/30 flex flex-col justify-between min-h-[110px] group">
                <div class="relative z-10">
                    <p class="text-[10px] font-extrabold uppercase tracking-widest text-white/80">Overdue</p>
                    <p class="text-2xl font-black tracking-tight mt-1">{{ $counts['overdue'] }}</p>
                </div>
                <x-icon name="alert-circle" class="absolute right-4 bottom-4 h-12 w-12 text-white/10 group-hover:scale-110 transition duration-300 pointer-events-none" />
            </div>
            <!-- Card 4: Returned (Pink/Red) -->
            <div class="relative overflow-hidden rounded-2xl border border-rose-500/20 bg-gradient-to-br from-rose-500 to-pink-600 p-5 text-white shadow-lg shadow-rose-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-rose-500/30 flex flex-col justify-between min-h-[110px] group">
                <div class="relative z-10">
                    <p class="text-[10px] font-extrabold uppercase tracking-widest text-white/80">Returned</p>
                    <p class="text-2xl font-black tracking-tight mt-1">{{ $counts['returned'] }}</p>
                </div>
                <x-icon name="check-circle" class="absolute right-4 bottom-4 h-12 w-12 text-white/10 group-hover:scale-110 transition duration-300 pointer-events-none" />
            </div>
            <!-- Card 5: Cancelled Holds (Slate) -->
            <div class="relative overflow-hidden rounded-2xl border border-slate-500/20 bg-gradient-to-br from-slate-500 to-slate-700 p-5 text-white shadow-lg shadow-slate-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-slate-500/30 flex flex-col justify-between min-h-[110px] group">
                <div class="relative z-10">
                    <p class="text-[10px] font-extrabold uppercase tracking-widest text-white/80">Cancelled Holds</p>
                    <p class="text-2xl font-black tracking-tight mt-1">{{ $counts['cancelled'] }}</p>
                </div>
                <x-icon name="close" class="absolute right-4 bottom-4 h-12 w-12 text-white/10 group-hover:scale-110 transition duration-300 pointer-events-none" />
            </div>
        </div>
    </div>

    <div class="flex flex-col gap-6 w-full">
        @if($isStaff && ! $isReturnQueue)
            {{-- Issue form --}}
            <div class="w-full min-w-0">
                <div class="rounded-3xl border border-border bg-card/90 backdrop-blur-md text-card-foreground shadow-sm overflow-hidden flex flex-col h-full relative">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-primary to-indigo-500"></div>
                    <div class="p-5 sm:p-6">
                        <div class="mb-6 flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary ring-1 ring-inset ring-primary/20">
                                <x-icon name="plus" class="h-5 w-5" />
                            </span>
                            <div>
                                <h2 class="text-lg font-extrabold tracking-tight text-foreground">New Borrow Transaction</h2>
                                <p class="mt-0.5 text-xs font-semibold text-muted-foreground">Find a borrower, select a catalog item, and process the checkout ticket.</p>
                            </div>
                        </div>
                        
                        <div x-show="message" x-cloak class="mb-5 rounded-2xl px-4 py-3 text-sm font-semibold border"
                             :class="error ? 'border-destructive/20 bg-destructive/10 text-destructive' : 'border-success/20 bg-success/10 text-success'" x-text="message"></div>

                        <div class="grid grid-cols-1 lg:grid-cols-[1.2fr_0.8fr] gap-6 items-start">
                            <!-- Left Column: Inputs and Previews -->
                            <div class="space-y-6">
                                <!-- Member Searchable dropdown -->
                                <div class="relative" x-data="{ open: false }" @click.away="open = false">
                                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">Borrower (Member)</label>
                                    <div class="relative">
                                        <input type="text" 
                                               x-model="memberSearch" 
                                               @focus="open = true; showMembers = true" 
                                               @input="memberId = ''; open = true; showMembers = true"
                                               placeholder="Search by member code or name..." 
                                               class="block w-full rounded-2xl border border-input bg-background dark:bg-slate-900 pl-4 pr-10 py-3 text-sm font-medium text-foreground shadow-sm transition-all focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                                        
                                        <div class="absolute inset-y-0 right-0 flex items-center pr-3">
                                            <button x-show="memberSearch" type="button" @click="clearMember(); open = false" class="text-muted-foreground hover:text-foreground">
                                                <x-icon name="close" class="h-4 w-4" />
                                            </button>
                                            <button x-show="!memberSearch" type="button" @click="open = !open" class="text-muted-foreground hover:text-foreground">
                                                <x-icon name="chevron-down" class="h-4 w-4" />
                                            </button>
                                        </div>
                                    </div>

                                    <div x-show="open && filteredMembers.length > 0" 
                                         x-cloak 
                                         class="absolute z-30 mt-1.5 max-h-60 w-full overflow-y-auto rounded-2xl border border-border bg-popover p-1.5 shadow-xl">
                                        <template x-for="m in filteredMembers" :key="m.id">
                                            <button type="button" 
                                                    @click="selectMember(m); open = false" 
                                                    class="w-full text-left rounded-xl px-3 py-2.5 text-sm font-medium text-foreground hover:bg-accent transition-colors flex items-center justify-between">
                                                <span x-text="m.code + ' — ' + m.name"></span>
                                            </button>
                                        </template>
                                    </div>
                                    <div x-show="open && filteredMembers.length === 0" 
                                         x-cloak 
                                         class="absolute z-30 mt-1.5 w-full rounded-2xl border border-border bg-popover p-4 shadow-xl text-center text-xs text-muted-foreground font-semibold">
                                        No matching members found.
                                    </div>

                                    <!-- Compact Selected Member Profile Badge -->
                                    <div class="mt-3 rounded-2xl border border-primary/10 bg-primary/5 p-4 transition-all duration-300" x-show="selectedMemberObj" x-cloak x-transition.opacity>
                                        <div class="flex items-center gap-4">
                                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full border border-primary/20 bg-primary/10 text-sm font-black uppercase text-primary" x-text="initials(selectedMemberObj.name)"></span>
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center justify-between gap-2">
                                                    <p class="truncate text-sm font-bold text-foreground" x-text="selectedMemberObj.name"></p>
                                                    <span class="font-mono text-[10px] font-bold uppercase tracking-wider text-primary bg-primary/10 px-2 py-0.5 rounded-full" x-text="selectedMemberObj.code"></span>
                                                </div>
                                                <p class="truncate text-xs text-muted-foreground mt-0.5" x-text="selectedMemberObj.email"></p>
                                                <div class="mt-2 flex items-center gap-4 text-xs font-semibold text-muted-foreground">
                                                    <span class="flex items-center gap-1.5">
                                                        <span class="h-1.5 w-1.5 rounded-full bg-indigo-500"></span>
                                                        Active loans: <strong class="text-foreground" x-text="selectedMemberObj.active"></strong>
                                                    </span>
                                                    <span class="flex items-center gap-1.5">
                                                        <span class="h-1.5 w-1.5 rounded-full" :class="Number(selectedMemberObj.fine) > 0 ? 'bg-rose-500' : 'bg-emerald-500'"></span>
                                                        Fines: <strong :class="Number(selectedMemberObj.fine) > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400'" x-text="money(selectedMemberObj.fine)"></strong>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Book Searchable dropdown -->
                                <div class="relative" x-data="{ open: false }" @click.away="open = false">
                                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">Book Title</label>
                                    <div class="relative">
                                        <input type="text" 
                                               x-model="bookSearch" 
                                               @focus="open = true; showBooks = true" 
                                               @input="bookId = ''; open = true; showBooks = true"
                                               placeholder="Search by book title..." 
                                               class="block w-full rounded-2xl border border-input bg-background dark:bg-slate-900 pl-4 pr-10 py-3 text-sm font-medium text-foreground shadow-sm transition-all focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                                        
                                        <div class="absolute inset-y-0 right-0 flex items-center pr-3">
                                            <button x-show="bookSearch" type="button" @click="clearBook(); open = false" class="text-muted-foreground hover:text-foreground">
                                                <x-icon name="close" class="h-4 w-4" />
                                            </button>
                                            <button x-show="!bookSearch" type="button" @click="open = !open" class="text-muted-foreground hover:text-foreground">
                                                <x-icon name="chevron-down" class="h-4 w-4" />
                                            </button>
                                        </div>
                                    </div>

                                    <div x-show="open && filteredBooks.length > 0" 
                                         x-cloak 
                                         class="absolute z-30 mt-1.5 max-h-60 w-full overflow-y-auto rounded-2xl border border-border bg-popover p-1.5 shadow-xl">
                                        <template x-for="b in filteredBooks" :key="b.id">
                                            <button type="button" 
                                                    @click="selectBook(b); open = false" 
                                                    class="w-full text-left rounded-xl px-3 py-2.5 text-sm font-medium text-foreground hover:bg-accent transition-colors flex items-center justify-between">
                                                <span x-text="b.title"></span>
                                                <span class="library-chip bg-primary/10 text-primary text-[10px] font-extrabold" x-text="b.available + ' avail.'"></span>
                                            </button>
                                        </template>
                                    </div>
                                    <div x-show="open && filteredBooks.length === 0" 
                                         x-cloak 
                                         class="absolute z-30 mt-1.5 w-full rounded-2xl border border-border bg-popover p-4 shadow-xl text-center text-xs text-muted-foreground font-semibold">
                                        No matching books found.
                                    </div>

                                    <!-- Compact Selected Book Info Badge -->
                                    <div class="mt-3 rounded-2xl border border-primary/10 bg-primary/5 p-4 transition-all duration-300" x-show="selectedBookObj" x-cloak x-transition.opacity>
                                        <div class="flex items-start gap-4">
                                            <div class="relative w-12 h-16 shrink-0 rounded-lg overflow-hidden border border-border bg-card shadow-sm flex items-center justify-center">
                                                <img :src="selectedBookObj?.cover" :alt="selectedBookObj?.title" class="h-full w-full object-cover">
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center justify-between gap-2">
                                                    <p class="truncate text-sm font-bold text-foreground" x-text="selectedBookObj?.title"></p>
                                                    <span class="truncate rounded-full bg-primary/10 px-2 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-primary" x-text="selectedBookObj?.genre"></span>
                                                </div>
                                                <p class="text-xs text-muted-foreground mt-0.5">by <span class="text-foreground font-semibold" x-text="selectedBookObj?.author"></span></p>
                                                <div class="mt-2.5 flex items-center gap-3">
                                                    <span class="text-[10px] font-bold text-muted-foreground">Published: <span class="font-mono text-foreground" x-text="selectedBookObj?.year || '—'"></span></span>
                                                    <span class="h-1.5 w-1.5 rounded-full bg-border"></span>
                                                    <span class="inline-flex items-center gap-1">
                                                        <span class="h-2 w-2 rounded-full" :class="selectedBookObj?.available > 0 ? 'bg-emerald-500' : 'bg-red-500'"></span>
                                                        <span class="text-[10px] font-bold" :class="selectedBookObj?.available > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400'" x-text="selectedBookObj?.available + ' / ' + selectedBookObj?.total + ' copies available'"></span>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Due Date Options -->
                                <div class="rounded-2xl border border-border bg-card/50 p-4 shadow-sm">
                                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">Due Date Settings</label>
                                    <div class="flex flex-col sm:flex-row gap-3 items-center">
                                        <input type="date" x-model="dueDate" class="w-full sm:w-auto min-w-[160px] rounded-xl border border-input bg-background dark:bg-slate-900 px-3 py-2 text-sm font-bold text-foreground shadow-sm transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                                        <div class="flex flex-wrap gap-1.5 w-full sm:w-auto">
                                            <button type="button" @click="setDueInDays(7)" class="rounded-lg border border-border bg-background px-3 py-1.5 text-xs font-bold text-foreground hover:bg-muted transition">7 Days</button>
                                            <button type="button" @click="setDueInDays(14)" class="rounded-lg border border-border bg-background px-3 py-1.5 text-xs font-bold text-foreground hover:bg-muted transition">14 Days</button>
                                            <button type="button" @click="setDueInDays(30)" class="rounded-lg border border-border bg-background px-3 py-1.5 text-xs font-bold text-foreground hover:bg-muted transition">30 Days</button>
                                            <button type="button" @click="resetDueDate()" class="rounded-lg border border-primary/20 bg-primary/5 px-3 py-1.5 text-xs font-bold text-primary hover:bg-primary/10 transition">Reset</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Column: Interactive Digital Receipt -->
                            <div class="lg:sticky lg:top-6">
                                <div class="rounded-3xl border border-border bg-card text-card-foreground shadow-xl overflow-hidden relative flex flex-col">
                                    <!-- Receipt Header -->
                                    <div class="p-5 pb-4 bg-muted/20 border-b border-border/50 flex items-center justify-between">
                                        <div>
                                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-foreground">Transaction Receipt</h3>
                                            <p class="text-[10px] font-semibold text-muted-foreground mt-0.5">Checkout Receipt Preview</p>
                                        </div>
                                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-primary/10 text-primary">
                                            <x-icon name="borrows" class="h-4.5 w-4.5" />
                                        </div>
                                    </div>
                                    
                                    <!-- Receipt Body -->
                                    <div class="p-5 space-y-4">
                                        <!-- Borrower Segment -->
                                        <div class="space-y-1.5">
                                            <span class="block text-[9px] font-extrabold uppercase tracking-widest text-muted-foreground">Borrower</span>
                                            <div x-show="selectedMemberObj" x-cloak class="flex items-center gap-2">
                                                <span class="h-2 w-2 rounded-full bg-primary animate-pulse"></span>
                                                <span class="text-sm font-bold text-foreground" x-text="selectedMemberObj?.name"></span>
                                                <span class="font-mono text-[10px] font-bold text-muted-foreground" x-text="'(' + selectedMemberObj?.code + ')'"></span>
                                            </div>
                                            <div x-show="!selectedMemberObj" class="rounded-xl border border-dashed border-border p-3 text-center text-xs text-muted-foreground font-semibold">
                                                Select Borrower
                                            </div>
                                        </div>

                                        <!-- Book Segment -->
                                        <div class="space-y-1.5">
                                            <span class="block text-[9px] font-extrabold uppercase tracking-widest text-muted-foreground">Catalog Item</span>
                                            <div x-show="selectedBookObj" x-cloak class="flex items-center gap-2">
                                                <span class="h-2 w-2 rounded-full bg-primary animate-pulse"></span>
                                                <span class="text-sm font-bold text-foreground line-clamp-1" x-text="selectedBookObj?.title"></span>
                                            </div>
                                            <div x-show="!selectedBookObj" class="rounded-xl border border-dashed border-border p-3 text-center text-xs text-muted-foreground font-semibold">
                                                Select Book Item
                                            </div>
                                        </div>

                                        <!-- Date details -->
                                        <div class="grid grid-cols-2 gap-3 pt-1">
                                            <div class="rounded-xl bg-muted/40 p-3 border border-border/50">
                                                <span class="block text-[9px] font-extrabold uppercase tracking-wider text-muted-foreground">Issue Date</span>
                                                <span class="block mt-1 text-xs font-bold text-foreground">{{ now()->format('M j, Y') }}</span>
                                            </div>
                                            <div class="rounded-xl bg-primary/5 p-3 border border-primary/10">
                                                <span class="block text-[9px] font-extrabold uppercase tracking-wider text-primary">Due Date</span>
                                                <span class="block mt-1 text-xs font-bold text-primary" x-text="previewDueDate"></span>
                                            </div>
                                        </div>
                                        
                                        <!-- Tear line divider -->
                                        <div class="relative py-2">
                                            <div class="absolute inset-0 flex items-center" aria-hidden="true">
                                                <div class="w-full border-t border-dashed border-border/80"></div>
                                            </div>
                                            <div class="relative flex justify-center text-xs font-semibold uppercase">
                                                <span class="bg-card px-3 text-muted-foreground text-[9px] tracking-wider">TEAR HERE</span>
                                            </div>
                                        </div>

                                        <!-- Barcode styling -->
                                        <div class="flex flex-col items-center justify-center py-1.5 space-y-1">
                                            <div class="flex items-center justify-center gap-[2px] h-8 opacity-75 dark:opacity-60">
                                                <div class="w-[2px] h-8 bg-foreground"></div>
                                                <div class="w-[1px] h-8 bg-foreground"></div>
                                                <div class="w-[3px] h-8 bg-foreground"></div>
                                                <div class="w-[1px] h-8 bg-foreground"></div>
                                                <div class="w-[4px] h-8 bg-foreground"></div>
                                                <div class="w-[2px] h-8 bg-foreground"></div>
                                                <div class="w-[1px] h-8 bg-foreground"></div>
                                                <div class="w-[3px] h-8 bg-foreground"></div>
                                                <div class="w-[2px] h-8 bg-foreground"></div>
                                                <div class="w-[1px] h-8 bg-foreground"></div>
                                                <div class="w-[4px] h-8 bg-foreground"></div>
                                                <div class="w-[2px] h-8 bg-foreground"></div>
                                                <div class="w-[1px] h-8 bg-foreground"></div>
                                                <div class="w-[3px] h-8 bg-foreground"></div>
                                            </div>
                                            <span class="text-[9px] font-mono tracking-widest text-muted-foreground" x-text="selectedMemberObj ? 'M-' + selectedMemberObj.code + '-TX' : 'TX-PENDING'"></span>
                                        </div>

                                        <!-- Primary Action Button inside the Receipt -->
                                        <div class="pt-2">
                                            <button @click="issue" :disabled="busy || !memberId || !bookId"
                                                    class="group flex w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-r from-primary to-indigo-600 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-primary/30 transition-all duration-300 hover:scale-[1.02] hover:shadow-primary/40 disabled:opacity-50 disabled:hover:scale-100 disabled:shadow-none">
                                                <x-icon name="borrows" class="h-4.5 w-4.5 transition-transform group-hover:-rotate-12" />
                                                <span x-show="!busy">Issue Book Ticket</span>
                                                <span x-show="busy">Issuing...</span>
                                            </button>
                                            <p class="mt-2 text-center text-[10px] text-muted-foreground font-medium">Issue date is automatically set to today.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Checkout Success Receipt Details -->
                        <div x-show="issuedReceipt" x-cloak class="mt-6 rounded-2xl border border-emerald-500/20 bg-emerald-500/10 p-5" x-transition.opacity>
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div>
                                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Issued Receipt</p>
                                    <h3 class="mt-1 text-lg font-black text-foreground">Checkout complete</h3>
                                </div>
                                <span class="inline-flex w-fit rounded-full bg-emerald-600 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-white">Active</span>
                            </div>
                            <div class="mt-4 grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-4">
                                <div class="rounded-xl border border-border bg-card p-3">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Borrower</p>
                                    <p class="mt-1 truncate font-bold text-foreground" x-text="issuedReceipt?.member?.user?.name || selectedMemberObj?.name"></p>
                                </div>
                                <div class="rounded-xl border border-border bg-card p-3">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Book</p>
                                    <p class="mt-1 truncate font-bold text-foreground" x-text="issuedReceipt?.book?.title || selectedBookObj?.title"></p>
                                </div>
                                <div class="rounded-xl border border-border bg-card p-3">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Borrowed</p>
                                    <p class="mt-1 font-mono font-bold text-foreground" x-text="formatDate(issuedReceipt?.borrowed_at)"></p>
                                </div>
                                <div class="rounded-xl border border-border bg-card p-3">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Due</p>
                                    <p class="mt-1 font-mono font-bold text-foreground" x-text="formatDate(issuedReceipt?.due_date)"></p>
                                </div>
                            </div>
                            <a x-show="selectedMemberObj" :href="selectedMemberObj?.profile" class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-foreground px-4 py-3 text-xs font-bold text-background transition hover:opacity-90">
                                View Borrower Details
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Borrow list --}}
        <div class="w-full min-w-0">
            <div class="overflow-hidden rounded-3xl border {{ $isReturnQueue ? 'border-emerald-500/20' : 'border-border' }} bg-card/80 backdrop-blur-md text-card-foreground shadow-sm flex flex-col h-full">
                <div class="flex items-center justify-between border-b border-border/50 px-6 py-5 {{ $isReturnQueue ? 'bg-emerald-500/5' : 'bg-muted/20' }}">
                    <h2 class="text-lg font-extrabold tracking-tight text-foreground">{{ $listTitle }}</h2>
                </div>
                <div class="overflow-x-auto flex-1">
                    <table class="library-data-table w-full text-sm">
                        <thead class="border-b border-border {{ $isReturnQueue ? 'bg-emerald-500/5' : 'bg-muted' }} text-left text-[11px] font-bold uppercase tracking-[0.06em] text-muted-foreground">
                            <tr>
                                <th class="px-5 py-3.5">Book Details</th>
                                @if($isStaff)
                                    <th class="px-5 py-3.5 min-w-[200px]">Member Profile</th>
                                @endif
                                <th class="px-5 py-3.5">Due Date</th>
                                <th class="px-5 py-3.5">Status</th>
                                <th class="px-5 py-3.5 text-right">Fine</th>
                                @if($isStaff)
                                    <th class="px-5 py-3.5 text-right">{{ $isReturnQueue ? 'Process Return' : 'Action' }}</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @forelse($borrows as $b)
                                @php
                                    $displayStatus = $b->display_status;
                                    $displayFine = $b->live_fine_amount;
                                    $lateReferenceDate = $b->returned_at ?? now();
                                @endphp
                                <tr class="transition hover:bg-muted/45 align-middle group">
                                    <td class="px-5 py-4 max-w-[240px]">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-12 w-9 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-border bg-muted text-muted-foreground">
                                                @include('partials.book-cover', [
                                                    'cover_image' => $b->book->cover_image,
                                                    'title' => $b->book->title,
                                                    'genre' => $b->book->genre,
                                                    'imgClass' => 'h-12 w-full object-cover'
                                                ])
                                            </div>
                                            <div class="min-w-0">
                                                <a href="{{ route('books.show', $b->book) }}" class="block max-w-[240px] truncate font-bold text-foreground transition hover:text-primary hover:underline">{{ $b->book->title }}</a>
                                                <div class="mt-0.5 text-xs font-medium text-muted-foreground">{{ $b->book->author }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    @if($isStaff)
                                        <td class="px-5 py-4">
                                            @if($b->member)
                                                <div class="flex items-center gap-3">
                                                    <!-- Circular Avatar -->
                                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-primary/20 bg-gradient-to-br from-blue-50 to-indigo-100 text-xs font-extrabold uppercase text-primary shadow-sm ring-2 ring-white dark:border-white/15 dark:from-[#234EF4] dark:to-[#4F6BFF] dark:text-white dark:ring-white/10">
                                                        {{ \Illuminate\Support\Str::of($b->member->user->name)->explode(' ')->map(fn($p) => mb_substr($p,0,1))->take(2)->implode('') }}
                                                    </span>
                                                    <div class="text-left min-w-0">
                                                        <a href="{{ route('members.show', $b->member) }}" class="block text-sm font-semibold text-foreground hover:text-primary transition leading-none truncate">{{ $b->member->user->name }}</a>
                                                        <span class="block text-[11px] text-muted-foreground font-medium mt-1 truncate leading-none">{{ $b->member->user->email }}</span>
                                                    </div>
                                                </div>
                                            @else
                                                <span class="text-muted-foreground">—</span>
                                            @endif
                                        </td>
                                    @endif
                                    <td class="px-5 py-4 font-mono text-xs text-foreground/80">
                                        {{ optional($b->due_date)->format('M j, Y') }}
                                    </td>
                                    <td class="px-5 py-4">
                                        @php
                                            $cls = $displayStatus === 'returned' 
                                                ? 'bg-muted text-muted-foreground'
                                                : ($displayStatus === 'overdue' 
                                                    ? 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400' 
                                                    : 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400');
                                        @endphp
                                        <span class="library-chip {{ $cls }}">{{ ucfirst($displayStatus) }}</span>
                                        @if($displayStatus === 'overdue' && $b->due_date)
                                            <div class="mt-1 text-[11px] font-bold text-[#DC2626]">
                                                {{ $b->due_date->copy()->startOfDay()->diffInDays($lateReferenceDate->copy()->startOfDay()) }}d late
                                            </div>
                                        @endif
                                    </td>
                                    <td class="table-actions px-5 py-4">
                                        <span class="font-bold {{ $displayFine > 0 ? 'text-foreground' : 'text-muted-foreground' }}">${{ number_format($displayFine, 2) }}</span>
                                    </td>
                                    @if($isStaff)
                                         <td class="px-5 py-4 text-right">
                                             @if($b->status !== 'returned')
                                                 @if($isReturnQueue)
                                                     @php $payload = ['id' => $b->id, 'book' => $b->book->title ?? '—', 'member' => $b->member->user->name ?? '—', 'due' => optional($b->due_date)->format('M j, Y')]; @endphp
                                                     <button @click="openReturn({{ \Illuminate\Support\Js::from($payload) }})"
                                                         class="inline-flex min-h-10 items-center justify-center rounded-xl bg-success px-4 text-xs font-bold text-success-foreground shadow-sm shadow-success/20 transition hover:opacity-90 active:scale-95">
                                                         Process Return
                                                     </button>
                                                 @else
                                                     <a href="{{ route('books.show', $b->book) }}"
                                                         class="inline-flex min-h-10 items-center justify-center rounded-xl bg-primary px-4 text-xs font-bold text-primary-foreground shadow-sm shadow-primary/20 transition hover:opacity-90 active:scale-95">
                                                         View Details
                                                     </a>
                                                 @endif
                                             @else
                                                 <span class="text-muted-foreground/60">-</span>
                                             @endif
                                         </td>
                                     @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $isStaff ? 6 : 4 }}" class="px-5 py-20 text-center">
                                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-muted/50 text-muted-foreground mb-4 ring-1 ring-inset ring-border/50">
                                            <x-icon name="borrows" class="h-8 w-8 opacity-50" />
                                        </div>
                                        <h3 class="text-lg font-extrabold text-foreground">{{ $isReturnQueue ? 'No returns waiting' : 'No borrow records yet' }}</h3>
                                        <p class="mt-1.5 text-sm text-muted-foreground max-w-sm mx-auto leading-relaxed">{{ $isReturnQueue ? 'Active and overdue loans ready for return processing will appear here.' : 'Borrowed, overdue, and returned book transactions will appear here. Cancelled hold requests are counted in the history summary.' }}</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-border bg-muted/10 px-5 py-4">{{ $borrows->links() }}</div>
            </div>
        </div>
    </div>

    @if($isStaff)
        {{-- Return modal with live fine preview (AC-44 / AC-79) --}}
        <div x-show="returnOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="returnOpen = false"></div>
            <div class="relative w-full max-w-md rounded-[2rem] bg-card text-card-foreground p-7 shadow-2xl border border-border" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-8 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 scale-100" x-transition:leave-end="opacity-0 translate-y-4 scale-95" @keydown.escape.window="returnOpen = false">
                <div class="flex items-center gap-4 mb-6 pb-5 border-b border-border/50">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-400 to-emerald-600 text-white shadow-lg shadow-emerald-500/30">
                        <x-icon name="borrows" class="h-6 w-6" />
                    </div>
                    <div>
                        <h3 class="text-lg font-black tracking-tight text-foreground">Return Book</h3>
                        <p class="text-xs font-bold uppercase tracking-wider text-muted-foreground mt-0.5">Process Transaction</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="rounded-2xl bg-muted/40 p-4 border border-border/50">
                        <p class="text-sm font-semibold text-foreground" x-text="active.book"></p>
                        <p class="text-xs font-medium text-muted-foreground mt-1">Borrowed by <span class="font-bold text-foreground/80" x-text="active.member"></span></p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-2xl bg-blue-50/50 dark:bg-blue-900/10 border border-blue-100 dark:border-blue-900/30 p-3.5">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Date Today</span>
                            <span class="block mt-1 font-bold text-blue-950 dark:text-blue-100">{{ now()->format('M j, Y') }}</span>
                        </div>
                        <div class="rounded-2xl bg-muted/40 border border-border/50 p-3.5">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Due Date</span>
                            <span class="block mt-1 font-bold text-foreground" x-text="active.due"></span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-muted-foreground mb-2 px-1">Return Date</label>
                        <input type="date" x-model="when" @change="previewFine()"
                               class="block w-full rounded-2xl border border-input bg-background dark:bg-slate-900 px-4 py-3 text-sm font-medium text-foreground shadow-sm transition-all hover:bg-background focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    </div>

                    <div class="mt-4 flex items-center justify-between rounded-2xl border p-4 transition-colors"
                         :class="fine > 0 ? 'border-destructive/20 bg-destructive/10 text-destructive' : 'border-success/20 bg-success/10 text-success'">
                         <div class="flex items-center gap-2">
                             <x-icon name="alert-circle" x-show="fine > 0" class="h-4.5 w-4.5" />
                             <x-icon name="check-circle" x-show="fine === 0" class="h-4.5 w-4.5" />
                             <span class="text-sm font-bold tracking-tight">Calculated Fine</span>
                         </div>
                         <span class="text-xl font-black" x-text="fine > 0 ? '$' + fine.toFixed(2) : 'None'"></span>
                    </div>
                </div>

                <div class="mt-8 flex justify-end gap-3">
                    <button @click="returnOpen = false" class="rounded-2xl border border-border bg-background px-5 py-3 text-sm font-bold text-foreground hover:bg-muted transition-colors">Cancel</button>
                    <button @click="confirmReturn" :disabled="busy"
                            class="flex items-center gap-2 rounded-2xl bg-gradient-to-r from-emerald-500 to-emerald-600 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-emerald-500/20 hover:scale-[1.02] hover:shadow-emerald-500/30 transition-all disabled:opacity-50 disabled:hover:scale-100">
                        <x-icon name="spinner" x-show="busy" x-cloak class="h-4.5 w-4.5 animate-spin" />
                        <span x-show="!busy">Confirm Return</span>
                        <span x-show="busy">Processing...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

<script>
function borrowManager(members, books, defaultBorrowDays) {
    return {
        memberId: '', bookId: '', message: '', error: false, busy: false, issuedReceipt: null, checkoutExpanded: false,
        returnOpen: false, active: { id: null, book: '', member: '', due: '' },
        when: new Date().toISOString().slice(0, 10), fine: 0,
        dueDate: '',

        // Autocomplete search states
        memberSearch: '',
        showMembers: false,
        bookSearch: '',
        showBooks: false,

        membersList: members || [],
        booksList: books || [],
        defaultBorrowDays: defaultBorrowDays || 14,

        init() {
            const urlParams = new URLSearchParams(window.location.search);
            const urlMemberId = urlParams.get('member_id');
            const urlBookId = urlParams.get('book_id');

            if (urlMemberId) {
                const found = this.membersList.find(m => m.id == urlMemberId);
                if (found) this.selectMember(found);
            }
            if (urlBookId) {
                const found = this.booksList.find(b => b.id == urlBookId);
                if (found) this.selectBook(found);
            }
            this.resetDueDate();
        },

        get filteredMembers() {
            const q = this.memberSearch.toLowerCase().trim();
            if (!q) return this.membersList;
            return this.membersList.filter(m => 
                m.name.toLowerCase().includes(q) || 
                m.code.toLowerCase().includes(q)
            );
        },

        get filteredBooks() {
            const q = this.bookSearch.toLowerCase().trim();
            if (!q) return this.booksList;

            const terms = q.split(/\s+/).filter(Boolean);
            if (!terms.length) return [];

            return this.booksList.filter((book) => {
                const title = (book.title || '').toLowerCase();
                return terms.every((term) => title.includes(term));
            });
        },

        get selectedMemberObj() {
            if (!this.memberId) return null;
            return this.membersList.find(m => m.id == this.memberId) || null;
        },

        get selectedBookObj() {
            if (!this.bookId) return null;
            return this.booksList.find(b => b.id == this.bookId) || null;
        },

        get previewDueDate() {
            const due = this.dueDate ? new Date(this.dueDate + 'T00:00:00') : this.defaultDueDate();
            return due.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
        },

        defaultDueDate() {
            const due = new Date();
            due.setDate(due.getDate() + Number(this.defaultBorrowDays || 14));
            return due;
        },

        resetDueDate() {
            this.dueDate = this.defaultDueDate().toISOString().slice(0, 10);
        },

        setDueInDays(days) {
            const due = new Date();
            due.setDate(due.getDate() + Number(days || this.defaultBorrowDays || 14));
            this.dueDate = due.toISOString().slice(0, 10);
        },

        initials(name) {
            return String(name || '').split(' ').filter(Boolean).slice(0, 2).map(part => part[0]).join('').toUpperCase() || 'M';
        },

        money(value) {
            return '$' + Number(value || 0).toFixed(2);
        },

        formatDate(value) {
            if (!value) return '-';
            return new Date(String(value).replace(' ', 'T')).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
        },

        selectMember(member) {
            this.memberId = member.id;
            this.memberSearch = member.code + ' — ' + member.name;
            this.showMembers = false;
            this.issuedReceipt = null;
        },

        selectBook(book) {
            this.bookId = book.id;
            this.bookSearch = book.title;
            this.showBooks = false;
            this.issuedReceipt = null;
        },

        clearMember() {
            this.memberId = '';
            this.memberSearch = '';
            this.showMembers = false;
            this.issuedReceipt = null;
        },

        clearBook() {
            this.bookId = '';
            this.bookSearch = '';
            this.showBooks = false;
            this.issuedReceipt = null;
        },

        async issue() {
            if (!this.memberId || !this.bookId) { this.error = true; this.message = 'Select a member and a book.'; return; }
            this.busy = true;
            const { ok, data } = await api('/borrows', { method: 'POST', body: { member_id: this.memberId, book_id: this.bookId, due_date: this.dueDate } });
            this.busy = false;
            this.error = !ok;
            this.message = ok ? 'Book issued successfully. Receipt is ready.' : (data?.message || 'Could not issue book.');
            if (ok) {
                this.issuedReceipt = data?.data || null;
                const selected = this.selectedBookObj;
                if (selected && selected.available > 0) selected.available -= 1;
                const member = this.selectedMemberObj;
                if (member) member.active = Number(member.active || 0) + 1;
            }
        },

        openReturn(borrow) {
            this.active = borrow;
            this.when = new Date().toISOString().slice(0, 10);
            this.fine = 0;
            this.returnOpen = true;
            this.previewFine();
        },
        async previewFine() {
            const { data } = await api('/borrows/' + this.active.id + '/fine-preview?return_date=' + this.when);
            this.fine = data?.fine_amount ?? 0;
        },
        async confirmReturn() {
            this.busy = true;
            const { ok, data } = await api('/borrows/' + this.active.id + '/return', {
                method: 'PUT',
                body: { return_date: this.when }
            });
            this.busy = false;
            if (ok) { location.reload(); }
            else { this.returnOpen = false; this.error = true; this.message = data?.message || 'Could not return book.'; }
        }
    };
}
</script>
@endsection
