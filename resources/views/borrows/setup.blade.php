@extends('layouts.app')
@section('title', 'Transaction Setup')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight text-foreground font-serif">Transaction Setup</h1>
    <p class="text-xs text-muted-foreground mt-0.5 font-medium font-sans">Configure library transaction rules and fines.</p>
</div>

@if(session('success'))
    <div class="mb-6 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 p-4 text-sm text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900/50 flex items-center gap-2 animate-fade-in">
        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span class="font-semibold">{{ session('success') }}</span>
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
    
    <!-- Setup Card -->
    <div class="lg:col-span-8 rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm">
        <h2 class="text-base font-bold text-foreground font-serif mb-6">Transaction Rules</h2>
        
        <form method="POST" action="{{ route('system.settings.transaction') }}" class="space-y-6">
            @csrf
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Row 1 -->
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wide">Fine Per Overdue Day</label>
                    <div class="relative mt-1.5">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                            <span class="text-muted-foreground sm:text-sm font-medium">$</span>
                        </div>
                        <input type="number" name="fine_per_day" value="{{ old('fine_per_day', number_format($finePerDay, 2, '.', '')) }}" min="0" max="100" step="0.01"
                               class="block w-full rounded-xl border border-input bg-background text-foreground pl-7 pr-3.5 py-2.5 text-sm placeholder:text-muted-foreground shadow-sm transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary @error('fine_per_day') border-red-500 @enderror">
                    </div>
                    <p class="text-[10px] text-muted-foreground mt-1.5">Amount charged for each day a book is overdue.</p>
                    @error('fine_per_day')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wide">Grace Period (Days)</label>
                    <div class="relative mt-1.5">
                        <input type="number" name="grace_period_days" value="{{ old('grace_period_days', $gracePeriodDays) }}" min="0" max="365" step="1"
                               class="block w-full rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm placeholder:text-muted-foreground shadow-sm transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary @error('grace_period_days') border-red-500 @enderror">
                    </div>
                    <p class="text-[10px] text-muted-foreground mt-1.5">Days after due date before fines are applied.</p>
                    @error('grace_period_days')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Row 2 -->
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wide">Default Borrow Duration (Days)</label>
                    <div class="relative mt-1.5">
                        <input type="number" name="default_borrow_duration" value="{{ old('default_borrow_duration', $defaultBorrowDuration) }}" min="1" max="365" step="1"
                               class="block w-full rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm placeholder:text-muted-foreground shadow-sm transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary @error('default_borrow_duration') border-red-500 @enderror">
                    </div>
                    <p class="text-[10px] text-muted-foreground mt-1.5">Standard loan duration given to members.</p>
                    @error('default_borrow_duration')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wide">Max Books Per Member</label>
                    <div class="relative mt-1.5">
                        <input type="number" name="max_books_per_member" value="{{ old('max_books_per_member', $maxBooksPerMember) }}" min="1" max="100" step="1"
                               class="block w-full rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm placeholder:text-muted-foreground shadow-sm transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary @error('max_books_per_member') border-red-500 @enderror">
                    </div>
                    <p class="text-[10px] text-muted-foreground mt-1.5">Maximum active checkouts allowed at a time.</p>
                    @error('max_books_per_member')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="pt-2 border-t border-border/50">
                <button type="submit"
                        class="inline-flex items-center rounded-xl bg-primary text-primary-foreground px-5 py-2.5 text-sm font-bold shadow-md shadow-primary/10 transition hover:opacity-90 active:scale-95">
                    Save changes
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
