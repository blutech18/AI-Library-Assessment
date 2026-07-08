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

@php
    $initialTransactionTab = 'rules';
    if ($errors->hasAny(['high_risk_rate_threshold', 'medium_risk_rate_threshold', 'overdue_count_high_trigger', 'max_overdue_fine_allowed', 'max_books_per_member', 'max_books_high_risk', 'max_books_medium_risk', 'max_books_low_risk'])) {
        $initialTransactionTab = 'risk';
    }
@endphp

<div class="grid grid-cols-1 gap-6 mb-6 items-start"
     x-data="setupManager(
         {{ old('fine_per_day', $finePerDay) }},
         {{ old('grace_period_days', $gracePeriodDays) }},
         {{ old('default_borrow_duration', $defaultBorrowDuration) }},
         {{ old('max_books_per_member', $maxBooksPerMember) }}
     )">
    <div class="overflow-hidden rounded-3xl border border-border bg-card shadow-sm">
        <div class="border-b border-border bg-muted/30 px-6 pt-5 pb-0 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="pb-4">
                <h2 class="text-base font-extrabold text-foreground tracking-tight">Transaction Management</h2>
                <p class="text-xs font-medium text-muted-foreground mt-0.5 font-sans">Configure transaction rules, risk policy, and sandbox settings in one place.</p>
            </div>

            <div class="flex gap-2 self-end shrink-0 overflow-x-auto max-w-full">
                <button type="button" @click="activeTab = 'rules'"
                        :class="activeTab === 'rules' ? 'border-primary text-primary bg-primary/5' : 'border-transparent text-muted-foreground hover:bg-muted'"
                        class="rounded-t-2xl border-t border-x border-border/80 px-4 py-2.5 text-xs font-extrabold uppercase tracking-wider transition focus:outline-none whitespace-nowrap">
                    Transaction Rules
                </button>
                <button type="button" @click="activeTab = 'risk'"
                        :class="activeTab === 'risk' ? 'border-primary text-primary bg-primary/5' : 'border-transparent text-muted-foreground hover:bg-muted'"
                        class="rounded-t-2xl border-t border-x border-border/80 px-4 py-2.5 text-xs font-extrabold uppercase tracking-wider transition focus:outline-none whitespace-nowrap">
                    Risk Policy
                </button>
                <button type="button" @click="activeTab = 'sandbox'"
                        :class="activeTab === 'sandbox' ? 'border-primary text-primary bg-primary/5' : 'border-transparent text-muted-foreground hover:bg-muted'"
                        class="rounded-t-2xl border-t border-x border-border/80 px-4 py-2.5 text-xs font-extrabold uppercase tracking-wider transition focus:outline-none whitespace-nowrap">
                    Simulation Sandbox
                </button>
            </div>
        </div>

        <div x-show="activeTab === 'rules'" class="p-6" x-cloak x-transition.opacity.duration.150ms>
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
                <div class="xl:col-span-8 rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm min-w-0">
                    <h3 class="text-sm font-extrabold uppercase tracking-wider text-foreground">Transaction Rules</h3>
                    <p class="text-xs font-medium text-muted-foreground mt-1">Set the core borrowing behavior for all members.</p>

                    <div class="mt-6 rounded-2xl bg-muted/40 p-4 border border-border/50">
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

                    <form method="POST" action="{{ route('system.settings.transaction') }}" class="mt-6 space-y-6">
                        @csrf

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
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

                        </div>

                        <div class="flex justify-end">
                            <button type="submit"
                                    class="inline-flex items-center justify-center rounded-xl bg-gradient-to-r from-primary to-indigo-600 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-primary/20 hover:scale-[1.02] active:scale-95 transition-all">
                                Save Changes
                            </button>
                        </div>
                    </form>
                </div>

                <div class="xl:col-span-4 space-y-6 min-w-0">
                    <div class="rounded-2xl border border-border bg-card/70 p-5 shadow-sm">
                        <h4 class="text-xs font-extrabold uppercase tracking-wider text-foreground">Rule Guidelines</h4>
                        <ul class="mt-4 space-y-3.5 text-xs text-muted-foreground">
                            <li class="flex items-start gap-2.5">
                                <span class="flex h-1.5 w-1.5 shrink-0 rounded-full bg-primary mt-1.5"></span>
                                <span>Borrowing caps are managed under the Risk Policy tab so limit changes stay in one place.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="flex h-1.5 w-1.5 shrink-0 rounded-full bg-primary mt-1.5"></span>
                                <span>Daily overdue fine of <strong class="text-foreground" x-text="'$' + Number(finePerDay || 0).toFixed(2)"></strong> starts accruing on day <strong class="text-foreground" x-text="gracePeriod + 1"></strong> (after grace period).</span>
                            </li>
                        </ul>
                    </div>

                    <div class="rounded-2xl border border-border bg-card/70 p-5 shadow-sm">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <h4 class="text-xs font-extrabold uppercase tracking-wider text-foreground">Live Preview</h4>
                                <p class="text-[10px] font-semibold text-muted-foreground mt-0.5">Transaction fine calculation</p>
                            </div>
                            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-primary/10 text-primary">
                                <x-icon name="sparkles" class="h-4.5 w-4.5" />
                            </div>
                        </div>

                        <div class="mt-5 rounded-2xl bg-primary/5 border border-primary/10 p-4">
                            <div class="flex items-center justify-between">
                                <span class="text-[9px] font-extrabold uppercase tracking-wider text-primary">Simulated Fine</span>
                                <span class="font-mono text-lg font-black text-primary" x-text="simulatedFine"></span>
                            </div>
                            <p class="mt-1 text-[10px] text-muted-foreground" x-text="billableDays + 'd overdue × $' + Number(finePerDay || 0).toFixed(2)"></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div x-show="activeTab === 'risk'" class="p-6" x-cloak x-transition.opacity.duration.150ms>
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
                <div class="xl:col-span-8 rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm min-w-0">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <h3 class="text-sm font-extrabold uppercase tracking-wider text-foreground">Risk Policy</h3>
                            <p class="text-xs font-medium text-muted-foreground mt-1">Member risk thresholds and checkout caps.</p>
                        </div>
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600">
                            <x-icon name="shield" class="h-5 w-5" />
                        </div>
                    </div>

                    <form method="POST" action="{{ route('system.settings.risk') }}" class="mt-6 space-y-4">
                        @csrf

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wide">Default borrow cap</label>
                                <input type="number" name="max_books_per_member" value="{{ old('max_books_per_member', $maxBooksPerMember) }}" min="1" max="100" step="1"
                                       class="mt-1.5 block w-full rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm shadow-sm transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary @error('max_books_per_member') border-red-500 @enderror">
                                @error('max_books_per_member')
                                    <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wide">High risk rate</label>
                                <input type="number" name="high_risk_rate_threshold" value="{{ old('high_risk_rate_threshold', $riskSetting->high_risk_rate_threshold) }}" min="0" max="1" step="0.01"
                                       class="mt-1.5 block w-full rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm shadow-sm transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary @error('high_risk_rate_threshold') border-red-500 @enderror">
                                @error('high_risk_rate_threshold')
                                    <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wide">Medium risk rate</label>
                                <input type="number" name="medium_risk_rate_threshold" value="{{ old('medium_risk_rate_threshold', $riskSetting->medium_risk_rate_threshold) }}" min="0" max="1" step="0.01"
                                       class="mt-1.5 block w-full rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm shadow-sm transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary @error('medium_risk_rate_threshold') border-red-500 @enderror">
                                @error('medium_risk_rate_threshold')
                                    <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wide">High overdue trigger</label>
                                <input type="number" name="overdue_count_high_trigger" value="{{ old('overdue_count_high_trigger', $riskSetting->overdue_count_high_trigger) }}" min="1" max="100" step="1"
                                       class="mt-1.5 block w-full rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm shadow-sm transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary @error('overdue_count_high_trigger') border-red-500 @enderror">
                                @error('overdue_count_high_trigger')
                                    <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wide">Max overdue fine</label>
                                <input type="number" name="max_overdue_fine_allowed" value="{{ old('max_overdue_fine_allowed', $riskSetting->max_overdue_fine_allowed) }}" min="0" max="100" step="0.01"
                                       class="mt-1.5 block w-full rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm shadow-sm transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary @error('max_overdue_fine_allowed') border-red-500 @enderror">
                                @error('max_overdue_fine_allowed')
                                    <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wide">High risk cap</label>
                                <input type="number" name="max_books_high_risk" value="{{ old('max_books_high_risk', $riskSetting->max_books_high_risk) }}" min="0" max="100" step="1"
                                       class="mt-1.5 block w-full rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm shadow-sm transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary @error('max_books_high_risk') border-red-500 @enderror">
                                @error('max_books_high_risk')
                                    <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wide">Medium risk cap</label>
                                <input type="number" name="max_books_medium_risk" value="{{ old('max_books_medium_risk', $riskSetting->max_books_medium_risk) }}" min="0" max="100" step="1"
                                       class="mt-1.5 block w-full rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm shadow-sm transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary @error('max_books_medium_risk') border-red-500 @enderror">
                                @error('max_books_medium_risk')
                                    <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wide">Low risk cap</label>
                                <input type="number" name="max_books_low_risk" value="{{ old('max_books_low_risk', $riskSetting->max_books_low_risk) }}" min="0" max="100" step="1"
                                       class="mt-1.5 block w-full rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm shadow-sm transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary @error('max_books_low_risk') border-red-500 @enderror">
                                @error('max_books_low_risk')
                                    <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="flex justify-end pt-1">
                            <button type="submit" class="inline-flex items-center rounded-xl bg-slate-900 text-white dark:bg-slate-100 dark:text-slate-900 px-5 py-2.5 text-sm font-bold shadow-sm hover:bg-slate-800 dark:hover:bg-slate-200 transition">
                                Save risk policy
                            </button>
                        </div>
                    </form>
                </div>

                <div class="xl:col-span-4 space-y-6 min-w-0">
                    <div class="rounded-2xl border border-border bg-card/70 p-5 shadow-sm">
                        <h4 class="text-xs font-extrabold uppercase tracking-wider text-foreground">Policy Notes</h4>
                        <ul class="mt-4 space-y-3.5 text-xs text-muted-foreground">
                            <li class="flex items-start gap-2.5">
                                <span class="flex h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500 mt-1.5"></span>
                                <span>Members with higher overdue ratios will be capped according to their risk tier.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="flex h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500 mt-1.5"></span>
                                <span>The high risk tier is triggered once overdue items reach the configured threshold.</span>
                            </li>
                        </ul>
                    </div>

                    <div class="rounded-2xl border border-border bg-card/70 p-5 shadow-sm">
                        <h4 class="text-xs font-extrabold uppercase tracking-wider text-foreground">Borrowing Caps</h4>
                        <div class="mt-4 space-y-3 text-xs">
                            <div class="flex items-center justify-between rounded-xl border border-border bg-muted/30 px-3 py-2">
                                <span class="font-semibold text-muted-foreground">Default Member Cap</span>
                                <span class="font-extrabold text-foreground">{{ $maxBooksPerMember }}</span>
                            </div>
                            <div class="flex items-center justify-between rounded-xl border border-border bg-muted/30 px-3 py-2">
                                <span class="font-semibold text-muted-foreground">High Risk</span>
                                <span class="font-extrabold text-foreground">{{ $riskSetting->max_books_high_risk ?? '' }}</span>
                            </div>
                            <div class="flex items-center justify-between rounded-xl border border-border bg-muted/30 px-3 py-2">
                                <span class="font-semibold text-muted-foreground">Medium Risk</span>
                                <span class="font-extrabold text-foreground">{{ $riskSetting->max_books_medium_risk ?? '' }}</span>
                            </div>
                            <div class="flex items-center justify-between rounded-xl border border-border bg-muted/30 px-3 py-2">
                                <span class="font-semibold text-muted-foreground">Low Risk</span>
                                <span class="font-extrabold text-foreground">{{ $riskSetting->max_books_low_risk ?? '' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div x-show="activeTab === 'sandbox'" class="p-6" x-cloak x-transition.opacity.duration.150ms>
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
                <div class="xl:col-span-8 rounded-2xl border border-border bg-card text-card-foreground shadow-sm overflow-hidden relative flex flex-col min-w-0">
                    <div class="p-5 pb-4 bg-muted/20 border-b border-border/50 flex items-center justify-between">
                        <div>
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-foreground">Simulation Sandbox</h3>
                            <p class="text-[10px] font-semibold text-muted-foreground mt-0.5">Test policy rules live</p>
                        </div>
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-primary/10 text-primary">
                            <x-icon name="sparkles" class="h-4.5 w-4.5" />
                        </div>
                    </div>

                    <div class="p-5 space-y-5">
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

                        <div class="space-y-3.5 pt-2">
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

                            <div class="relative py-1">
                                <div class="absolute inset-0 flex items-center" aria-hidden="true">
                                    <div class="w-full border-t border-dashed border-border/80"></div>
                                </div>
                            </div>

                            <div class="flex items-center justify-between p-3.5 rounded-2xl bg-primary/5 border border-primary/10">
                                <div>
                                    <span class="block text-[9px] font-extrabold uppercase tracking-wider text-primary">Simulated Fine</span>
                                    <span class="block text-[10px] text-muted-foreground mt-0.5" x-text="billableDays + 'd overdue x $' + Number(finePerDay || 0).toFixed(2)"></span>
                                </div>
                                <span class="text-xl font-black text-primary" x-text="simulatedFine"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="xl:col-span-4 space-y-6 min-w-0">
                    <div class="rounded-2xl border border-border bg-card/70 p-5 shadow-sm">
                        <h4 class="text-xs font-extrabold uppercase tracking-wider text-foreground">Rule Guidelines</h4>
                        <ul class="mt-4 space-y-3.5 text-xs text-muted-foreground">
                            <li class="flex items-start gap-2.5">
                                <span class="flex h-1.5 w-1.5 shrink-0 rounded-full bg-primary mt-1.5"></span>
                                <span>Use the slider to see how overdue days change the total fine in real time.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="flex h-1.5 w-1.5 shrink-0 rounded-full bg-primary mt-1.5"></span>
                                <span>The live preview respects the same grace period and fine rate from transaction rules.</span>
                            </li>
                        </ul>
                    </div>

                    <div class="rounded-2xl border border-border bg-card/70 p-5 shadow-sm">
                        <h4 class="text-xs font-extrabold uppercase tracking-wider text-foreground">Quick Check</h4>
                        <div class="mt-4 space-y-3 text-xs">
                            <div class="flex items-center justify-between rounded-xl border border-border bg-muted/30 px-3 py-2">
                                <span class="font-semibold text-muted-foreground">Grace Period</span>
                                <span class="font-extrabold text-foreground" x-text="gracePeriod + ' days'"></span>
                            </div>
                            <div class="flex items-center justify-between rounded-xl border border-border bg-muted/30 px-3 py-2">
                                <span class="font-semibold text-muted-foreground">Daily Fine</span>
                                <span class="font-extrabold text-foreground" x-text="'$' + Number(finePerDay || 0).toFixed(2)"></span>
                            </div>
                            <div class="flex items-center justify-between rounded-xl border border-border bg-muted/30 px-3 py-2">
                                <span class="font-semibold text-muted-foreground">Max Books</span>
                                <span class="font-extrabold text-foreground" x-text="maxBooks"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function setupManager(fine, grace, duration, max) {
    return {
        activeTab: @js($initialTransactionTab),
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
