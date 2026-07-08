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

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6 items-start" 
     x-data="setupManager(
         {{ old('fine_per_day', $finePerDay) }}, 
         {{ old('grace_period_days', $gracePeriodDays) }}, 
         {{ old('default_borrow_duration', $defaultBorrowDuration) }}, 
         {{ old('max_books_per_member', $maxBooksPerMember) }}
     )">
    
    <!-- Setup Card -->
    <div class="lg:col-span-8 rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm">
        <h2 class="text-base font-bold text-foreground font-serif mb-6">Transaction Rules</h2>
        
        <!-- Presets Selection Bar -->
        <div class="mb-6 rounded-2xl bg-muted/40 p-4 border border-border/50">
            <span class="block text-[10px] font-extrabold uppercase tracking-wider text-muted-foreground mb-3">Policy Quick Presets</span>
            <div class="flex flex-wrap gap-2.5">
                <button type="button" @click="applyPreset('standard')" 
                        class="inline-flex items-center gap-1.5 rounded-xl border px-4 py-2 text-xs font-bold transition shadow-sm hover:bg-muted"
                        :class="isPresetActive('standard') ? 'border-primary bg-primary/5 text-primary' : 'border-border bg-background text-foreground'">
                    <span class="h-1.5 w-1.5 rounded-full bg-primary"></span>
                    Standard Policy
                </button>
                <button type="button" @click="applyPreset('strict')" 
                        class="inline-flex items-center gap-1.5 rounded-xl border px-4 py-2 text-xs font-bold transition shadow-sm hover:bg-muted"
                        :class="isPresetActive('strict') ? 'border-amber-500 bg-amber-500/5 text-amber-600 dark:text-amber-400' : 'border-border bg-background text-foreground'">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                    Strict (Academic)
                </button>
                <button type="button" @click="applyPreset('relaxed')" 
                        class="inline-flex items-center gap-1.5 rounded-xl border px-4 py-2 text-xs font-bold transition shadow-sm hover:bg-muted"
                        :class="isPresetActive('relaxed') ? 'border-emerald-500 bg-emerald-500/5 text-emerald-600 dark:text-emerald-400' : 'border-border bg-background text-foreground'">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    Relaxed Policy
                </button>
            </div>
        </div>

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
                        <input type="number" name="fine_per_day" x-model="finePerDay" min="0" max="100" step="0.01"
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
                        <input type="number" name="grace_period_days" x-model.number="gracePeriod" min="0" max="365" step="1"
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
                        <input type="number" name="default_borrow_duration" x-model.number="borrowDuration" min="1" max="365" step="1"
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
                        <input type="number" name="max_books_per_member" x-model.number="maxBooks" min="1" max="100" step="1"
                               class="block w-full rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm placeholder:text-muted-foreground shadow-sm transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary @error('max_books_per_member') border-red-500 @enderror">
                    </div>
                    <p class="text-[10px] text-muted-foreground mt-1.5">Maximum active checkouts allowed at a time.</p>
                    @error('max_books_per_member')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="pt-4 flex justify-end">
                <button type="submit"
                        class="inline-flex items-center justify-center rounded-xl bg-gradient-to-r from-primary to-indigo-600 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-primary/20 hover:scale-[1.02] active:scale-95 transition-all">
                    Save Changes
                </button>
            </div>
        </form>
    </div>

    <!-- Simulation Sandbox Card (Right) -->
    <div class="lg:col-span-4 space-y-6">
        <div class="rounded-3xl border border-border bg-card text-card-foreground shadow-lg overflow-hidden relative flex flex-col">
            <!-- Sandbox Header -->
            <div class="p-5 pb-4 bg-muted/20 border-b border-border/50 flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-foreground">Simulation Sandbox</h3>
                    <p class="text-[10px] font-semibold text-muted-foreground mt-0.5">Test policy rules live</p>
                </div>
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-primary/10 text-primary">
                    <x-icon name="sparkles" class="h-4.5 w-4.5" />
                </div>
            </div>
            
            <!-- Sandbox Body -->
            <div class="p-5 space-y-5">
                <!-- Slider Control -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="block text-[10px] font-extrabold uppercase tracking-widest text-muted-foreground">Days Overdue</label>
                        <span class="font-mono text-sm font-black text-foreground" x-text="sandboxDays + ' days'"></span>
                    </div>
                    <input type="range" min="0" max="60" x-model.number="sandboxDays" 
                           class="w-full h-2 bg-muted rounded-lg appearance-none cursor-pointer accent-primary">
                    <div class="flex justify-between text-[9px] font-bold text-muted-foreground px-1">
                        <span>On Time (0d)</span>
                        <span>30d</span>
                        <span>Max (60d)</span>
                    </div>
                </div>

                <!-- Live calculations -->
                <div class="space-y-3.5 pt-2">
                    <!-- Status Badge -->
                    <div class="flex items-center justify-between p-3 rounded-xl border border-border bg-muted/30">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Status</span>
                        <template x-if="sandboxDays == 0">
                            <span class="inline-flex rounded-full bg-emerald-500/10 px-2 py-0.5 text-[10px] font-extrabold text-emerald-600 dark:text-emerald-400">On Time</span>
                        </template>
                        <template x-if="sandboxDays > 0 && sandboxDays <= gracePeriod">
                            <span class="inline-flex rounded-full bg-blue-500/10 px-2 py-0.5 text-[10px] font-extrabold text-blue-600 dark:text-blue-400">Grace Period</span>
                        </template>
                        <template x-if="sandboxDays > gracePeriod">
                            <span class="inline-flex rounded-full bg-rose-500/10 px-2 py-0.5 text-[10px] font-extrabold text-rose-600 dark:text-rose-400">Overdue (Accruing)</span>
                        </template>
                    </div>

                    <!-- Details breakdown -->
                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between font-medium">
                            <span class="text-muted-foreground">Grace Period Deduction</span>
                            <span class="text-foreground" x-text="'-' + gracePeriod + ' days'"></span>
                        </div>
                        <div class="flex justify-between font-medium">
                            <span class="text-muted-foreground">Billable Overdue Days</span>
                            <span class="text-foreground font-bold" x-text="billableDays + ' days'"></span>
                        </div>
                    </div>
                    
                    <!-- Tear line divider -->
                    <div class="relative py-1">
                        <div class="absolute inset-0 flex items-center" aria-hidden="true">
                            <div class="w-full border-t border-dashed border-border/80"></div>
                        </div>
                    </div>

                    <!-- Calculated Fine Output -->
                    <div class="flex items-center justify-between p-3.5 rounded-2xl bg-primary/5 border border-primary/10">
                        <div>
                            <span class="block text-[9px] font-extrabold uppercase tracking-wider text-primary">Simulated Fine</span>
                            <span class="block text-[10px] text-muted-foreground mt-0.5" x-text="billableDays + 'd overdue × $' + Number(finePerDay || 0).toFixed(2)"></span>
                        </div>
                        <span class="text-xl font-black text-primary" x-text="simulatedFine"></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Explanatory Guidelines -->
        <div class="rounded-2xl border border-border bg-card/60 p-5 shadow-sm space-y-4">
            <h4 class="text-xs font-extrabold uppercase tracking-wider text-foreground">Rule Guidelines</h4>
            <ul class="space-y-3.5 text-xs text-muted-foreground">
                <li class="flex items-start gap-2.5">
                    <span class="flex h-1.5 w-1.5 shrink-0 rounded-full bg-primary mt-1.5"></span>
                    <span>Borrowers can checkout up to <strong class="text-foreground" x-text="maxBooks"></strong> books for a duration of <strong class="text-foreground" x-text="borrowDuration"></strong> days.</span>
                </li>
                <li class="flex items-start gap-2.5">
                    <span class="flex h-1.5 w-1.5 shrink-0 rounded-full bg-primary mt-1.5"></span>
                    <span>Daily overdue fine of <strong class="text-foreground" x-text="'$' + Number(finePerDay || 0).toFixed(2)"></strong> starts accruing on day <strong class="text-foreground" x-text="gracePeriod + 1"></strong> (after grace period).</span>
                </li>
            </ul>
        </div>
    </div>

</div>

<script>
function setupManager(fine, grace, duration, max) {
    return {
        finePerDay: fine || 0.50,
        gracePeriod: grace || 3,
        borrowDuration: duration || 14,
        maxBooks: max || 5,
        sandboxDays: 10,

        get billableDays() {
            if (this.sandboxDays <= this.gracePeriod) return 0;
            return this.sandboxDays - this.gracePeriod;
        },

        get simulatedFine() {
            const total = this.billableDays * Number(this.finePerDay || 0);
            return '$' + total.toFixed(2);
        },

        applyPreset(type) {
            if (type === 'standard') {
                this.finePerDay = 0.50;
                this.gracePeriod = 3;
                this.borrowDuration = 14;
                this.maxBooks = 5;
            } else if (type === 'strict') {
                this.finePerDay = 1.00;
                this.gracePeriod = 1;
                this.borrowDuration = 7;
                this.maxBooks = 3;
            } else if (type === 'relaxed') {
                this.finePerDay = 0.00;
                this.gracePeriod = 7;
                this.borrowDuration = 30;
                this.maxBooks = 10;
            }
        },

        isPresetActive(type) {
            if (type === 'standard') {
                return Number(this.finePerDay) === 0.50 && 
                       Number(this.gracePeriod) === 3 && 
                       Number(this.borrowDuration) === 14 && 
                       Number(this.maxBooks) === 5;
            } else if (type === 'strict') {
                return Number(this.finePerDay) === 1.00 && 
                       Number(this.gracePeriod) === 1 && 
                       Number(this.borrowDuration) === 7 && 
                       Number(this.maxBooks) === 3;
            } else if (type === 'relaxed') {
                return Number(this.finePerDay) === 0.00 && 
                       Number(this.gracePeriod) === 7 && 
                       Number(this.borrowDuration) === 30 && 
                       Number(this.maxBooks) === 10;
            }
            return false;
        }
    };
}
</script>
@endsection
