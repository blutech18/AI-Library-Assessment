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

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
    
    <!-- Profile Card (Left) -->
    <div class="{{ $user->isStaff() ? 'lg:col-span-7' : 'lg:col-span-12' }} rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm">
        <h2 class="text-base font-bold text-foreground font-serif mb-6">Profile</h2>
        
        <div class="flex items-center gap-4 mb-6">
            <!-- Large circle avatar -->
            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-primary/10 text-lg font-bold uppercase text-primary ring-2 ring-background">
                {{ \Illuminate\Support\Str::of($user->name)->explode(' ')->map(fn($p) => mb_substr($p,0,1))->take(2)->implode('') }}
            </span>
            <div>
                <div class="text-base font-bold text-foreground">{{ $user->name }}</div>
                <div class="inline-flex items-center rounded-full bg-primary/10 px-2 py-0.5 text-xs font-bold text-primary mt-1 ring-1 ring-inset ring-primary/20 uppercase tracking-wide">
                    {{ $user->role }}
                </div>
            </div>
        </div>

        @if($user->isMember() && $user->member)
            @php
                $membershipStatus = $user->member->membership_expires_at === null
                    ? 'No expiry date'
                    : ($user->member->hasExpiredMembership() ? 'Expired' : 'Active');
                $membershipStatusClass = $user->member->membership_expires_at === null
                    ? 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'
                    : ($user->member->hasExpiredMembership()
                        ? 'bg-red-50 dark:bg-red-950/40 text-red-700 dark:text-red-400 border border-red-200 dark:border-red-900/50'
                        : 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-400 dark:border-emerald-900/50');
            @endphp
            <div class="mb-6 rounded-xl border border-border bg-muted/40 p-4">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <p class="text-[10px] font-bold text-muted-foreground uppercase tracking-wider">Membership status</p>
                        <span class="mt-1 inline-flex rounded-full border px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider {{ $membershipStatusClass }}">
                            {{ $membershipStatus }}
                        </span>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold text-muted-foreground uppercase tracking-wider">Membership expires</p>
                        <p class="mt-1 text-sm font-bold text-foreground">
                            {{ optional($user->member->membership_expires_at)->format('M d, Y') ?? 'No expiry date' }}
                        </p>
                    </div>
                </div>
            </div>
        @endif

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
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wide">Fine Per Overdue Day</label>
                    <input type="number" name="fine_per_day" value="{{ old('fine_per_day', number_format($finePerDay, 2, '.', '')) }}" min="0" max="100" step="0.01"
                           class="mt-1.5 block w-full rounded-xl border border-input bg-background text-foreground px-3.5 py-2.5 text-sm placeholder:text-muted-foreground shadow-sm transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary @error('fine_per_day') border-red-500 @enderror">
                    @error('fine_per_day')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>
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

    <!-- Library Rules Card (Right) -->
    @if($user->isStaff())
    <div class="lg:col-span-5 rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm flex flex-col justify-between">
        <div>
            <h2 class="text-base font-bold text-foreground font-serif">Library rules</h2>
            <p class="text-xs text-muted-foreground mt-0.5 mb-6">Read-only - configured by administrator</p>
            
            <div class="divide-y divide-border">
                <div class="flex items-center justify-between py-3.5 text-sm">
                    <span class="text-muted-foreground font-medium">Fine rate</span>
                    <span class="font-bold text-foreground font-mono">${{ number_format($finePerDay, 2) }} / overdue day</span>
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
                    <span class="font-bold text-foreground font-mono">$5.00</span>
                </div>
            </div>
        </div>
    </div>
    @endif

</div>

<!-- System Health Row (Bottom) - Admin/Librarian Only -->
@if($user->isStaff())
<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    
    <!-- AI Provider Card -->
    <div class="rounded-2xl border border-border bg-card p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3.5">
            <span class="text-[10px] font-bold text-muted-foreground uppercase tracking-widest">AI Provider</span>
            @if($hasSystemKey)
            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 dark:bg-emerald-950/30 px-2.5 py-0.5 text-2xs font-semibold text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900/50">
                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
                Healthy
            </span>
            @else
            <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 dark:bg-rose-950/30 px-2.5 py-0.5 text-2xs font-semibold text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-900/50">
                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
                Server is down.
            </span>
            @endif
        </div>
        <div class="space-y-3.5">
            <div class="flex items-center gap-2.5">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400">
                    <x-icon name="sparkles" class="h-4.5 w-4.5" />
                </div>
                <div>
                    <p class="text-xs font-bold text-foreground">Groq &middot; {{ str_replace('llama3-70b-8192', 'llama-3.1', $currentModel) }}</p>
                    <p class="text-[10px] text-muted-foreground font-medium mt-0.5">4.2s avg response time</p>
                </div>
            </div>
            
            <!-- Model Selector -->
            <form method="POST" action="{{ route('system.settings.ai-model') }}" class="pt-2 border-t border-border">
                @csrf
                <label class="block text-[9px] font-bold text-muted-foreground uppercase tracking-wider mb-2">Switch Model</label>
                <div class="flex gap-2">
                    <select name="ai_model" class="flex-1 rounded-lg border border-input bg-background text-foreground text-xs px-2.5 py-1.5 shadow-sm focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                        @foreach($availableModels as $key => $label)
                            <option value="{{ $key }}" @selected($key === $currentModel)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-lg bg-primary text-primary-foreground text-xs font-bold px-3 py-1.5 hover:bg-primary/90 transition">Update</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Queue Worker Card -->
    <div class="rounded-2xl border border-border bg-card p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3.5">
            <span class="text-[10px] font-bold text-muted-foreground uppercase tracking-widest">Queue Worker</span>
            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 dark:bg-emerald-950/30 px-2.5 py-0.5 text-2xs font-semibold text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900/50">
                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
                Running
            </span>
        </div>
        <div class="flex items-center gap-2.5">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400">
                <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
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
            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 dark:bg-emerald-950/30 px-2.5 py-0.5 text-2xs font-semibold text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900/50">
                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
                Configured
            </span>
        </div>
        <div class="flex items-center gap-2.5">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400">
                <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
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
