@extends('layouts.app')
@section('title', 'Members')

@section('content')
@php
    $canManageStaffDirectory = auth()->user()->isAdmin();
    $initialMemberTab = $canManageStaffDirectory && in_array($filters['role'], ['librarian', 'admin'], true)
        ? 'staff'
        : ($filters['expiry'] === 'expired' ? 'expired' : 'active');
@endphp
<div class="space-y-6 motion-fade-up" x-data="{ archiveOpen: false, archiveUrl: '', memberName: '', activeTab: '{{ $initialMemberTab }}' }">
    {{-- Header block --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 rounded-3xl border border-border bg-card p-6 shadow-sm">
        <div class="flex items-start gap-4">
            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-primary/10 text-primary shadow-inner">
                <x-icon name="users" class="h-7 w-7" />
            </div>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-foreground">Members</h1>
                <p class="text-sm font-medium text-muted-foreground mt-1">Manage library accounts, monitor membership status, and update access roles.</p>
            </div>
        </div>
        <div>
            <a href="{{ route('members.create') }}" class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl bg-primary text-primary-foreground px-5 py-2.5 text-xs font-bold shadow-md shadow-primary/10 transition hover:opacity-90 active:scale-95">
                <x-icon name="plus" class="h-4 w-4" />
                Add Member Account
            </a>
        </div>
    </div>

    {{-- Stats Row --}}
    @php
        $totalMembersCount = \App\Models\Member::where('member_code', '!=', 'STAFF')->count();
        $activeMembersCount = \App\Models\Member::where('member_code', '!=', 'STAFF')
            ->where(function ($q) {
                $q->whereNull('membership_expires_at')
                  ->orWhere('membership_expires_at', '>', now());
            })->count();
        $expiredMembersCount = \App\Models\Member::where('member_code', '!=', 'STAFF')
            ->whereNotNull('membership_expires_at')
            ->where('membership_expires_at', '<=', now())->count();
        $membersWithFines = \App\Models\Member::where('member_code', '!=', 'STAFF')->get()
            ->filter(fn ($member) => $member->live_fine_total > 0);
        $outstandingFinesSum = $membersWithFines->sum('live_fine_total');
        $activeMembershipRate = $totalMembersCount > 0 ? round(($activeMembersCount / $totalMembersCount) * 100) : 0;
        $expiredMembershipRate = $totalMembersCount > 0 ? round(($expiredMembersCount / $totalMembersCount) * 100) : 0;
        $membersWithFinesCount = $membersWithFines->count();
        $averageOutstandingFine = $membersWithFinesCount > 0 ? $outstandingFinesSum / $membersWithFinesCount : 0;
    @endphp
    
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Card 1: Total Accounts (Teal) -->
        <div tabindex="0" class="group relative z-10 flex min-h-[110px] flex-col justify-between rounded-2xl border border-teal-500/20 bg-gradient-to-br from-teal-500 to-emerald-600 p-5 text-white shadow-lg shadow-teal-500/20 transition hover:z-30 hover:-translate-y-1 hover:shadow-xl hover:shadow-teal-500/30 focus:z-30 focus:outline-none focus:ring-2 focus:ring-teal-300/70">
            <div class="relative z-10">
                <p class="text-[10px] font-extrabold uppercase tracking-widest text-white/80">Total Accounts</p>
                <p class="text-2xl font-black tracking-tight mt-1">{{ $totalMembersCount }}</p>
            </div>
            <x-icon name="users" class="absolute right-4 bottom-4 h-12 w-12 text-white/10 group-hover:scale-110 transition duration-300 pointer-events-none" />
            <div class="pointer-events-none absolute left-4 right-4 top-[calc(100%-0.5rem)] z-40 rounded-2xl border border-white/20 bg-white p-4 text-slate-800 opacity-0 shadow-2xl shadow-slate-900/20 ring-1 ring-slate-900/5 transition duration-200 group-hover:pointer-events-auto group-hover:translate-y-2 group-hover:opacity-100 group-focus:pointer-events-auto group-focus:translate-y-2 group-focus:opacity-100 dark:bg-slate-950 dark:text-slate-100">
                <p class="text-xs font-black uppercase tracking-wider text-teal-600 dark:text-teal-300">Directory scope</p>
                <p class="mt-1 text-sm font-extrabold">All non-staff member profiles currently tracked.</p>
                <div class="mt-3 grid grid-cols-2 gap-2 text-[11px] font-bold">
                    <span class="rounded-lg bg-teal-50 px-2 py-1 text-teal-700 dark:bg-teal-950/50 dark:text-teal-300">{{ $activeMembersCount }} active</span>
                    <span class="rounded-lg bg-amber-50 px-2 py-1 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300">{{ $expiredMembersCount }} inactive</span>
                </div>
            </div>
        </div>
        <!-- Card 2: Active Memberships (Blue) -->
        <div tabindex="0" class="group relative z-10 flex min-h-[110px] flex-col justify-between rounded-2xl border border-blue-500/20 bg-gradient-to-br from-blue-500 to-indigo-600 p-5 text-white shadow-lg shadow-blue-500/20 transition hover:z-30 hover:-translate-y-1 hover:shadow-xl hover:shadow-blue-500/30 focus:z-30 focus:outline-none focus:ring-2 focus:ring-blue-300/70">
            <div class="relative z-10">
                <p class="text-[10px] font-extrabold uppercase tracking-widest text-white/80">Active Memberships</p>
                <p class="text-2xl font-black tracking-tight mt-1">{{ $activeMembersCount }}</p>
            </div>
            <x-icon name="check-circle" class="absolute right-4 bottom-4 h-12 w-12 text-white/10 group-hover:scale-110 transition duration-300 pointer-events-none" />
            <div class="pointer-events-none absolute left-4 right-4 top-[calc(100%-0.5rem)] z-40 rounded-2xl border border-white/20 bg-white p-4 text-slate-800 opacity-0 shadow-2xl shadow-slate-900/20 ring-1 ring-slate-900/5 transition duration-200 group-hover:pointer-events-auto group-hover:translate-y-2 group-hover:opacity-100 group-focus:pointer-events-auto group-focus:translate-y-2 group-focus:opacity-100 dark:bg-slate-950 dark:text-slate-100">
                <p class="text-xs font-black uppercase tracking-wider text-blue-600 dark:text-blue-300">Healthy roster</p>
                <p class="mt-1 text-sm font-extrabold">{{ $activeMembershipRate }}% of tracked members can borrow normally.</p>
                <p class="mt-2 text-[11px] font-semibold leading-relaxed text-slate-500 dark:text-slate-400">Use this as the quick pulse for available borrowing access.</p>
            </div>
        </div>
        <!-- Card 3: Expired Memberships (Orange/Red) -->
        <div tabindex="0" class="group relative z-10 flex min-h-[110px] flex-col justify-between rounded-2xl border border-amber-500/20 bg-gradient-to-br from-amber-500 to-orange-600 p-5 text-white shadow-lg shadow-amber-500/20 transition hover:z-30 hover:-translate-y-1 hover:shadow-xl hover:shadow-amber-500/30 focus:z-30 focus:outline-none focus:ring-2 focus:ring-amber-300/70">
            <div class="relative z-10">
                <p class="text-[10px] font-extrabold uppercase tracking-widest text-white/80">Expired Memberships</p>
                <p class="text-2xl font-black tracking-tight mt-1">{{ $expiredMembersCount }}</p>
            </div>
            <x-icon name="alert-circle" class="absolute right-4 bottom-4 h-12 w-12 text-white/10 group-hover:scale-110 transition duration-300 pointer-events-none" />
            <div class="pointer-events-none absolute left-4 right-4 top-[calc(100%-0.5rem)] z-40 rounded-2xl border border-white/20 bg-white p-4 text-slate-800 opacity-0 shadow-2xl shadow-slate-900/20 ring-1 ring-slate-900/5 transition duration-200 group-hover:pointer-events-auto group-hover:translate-y-2 group-hover:opacity-100 group-focus:pointer-events-auto group-focus:translate-y-2 group-focus:opacity-100 dark:bg-slate-950 dark:text-slate-100">
                <p class="text-xs font-black uppercase tracking-wider text-amber-600 dark:text-amber-300">Needs attention</p>
                <p class="mt-1 text-sm font-extrabold">{{ $expiredMembershipRate }}% of tracked members are expired or inactive.</p>
                <p class="mt-2 text-[11px] font-semibold leading-relaxed text-slate-500 dark:text-slate-400">Open the inactive tab to renew, restore, or archive records.</p>
            </div>
        </div>
        <!-- Card 4: Fines Outstanding (Rose) -->
        <div tabindex="0" class="group relative z-10 flex min-h-[110px] flex-col justify-between rounded-2xl border border-rose-500/20 bg-gradient-to-br from-rose-500 to-pink-600 p-5 text-white shadow-lg shadow-rose-500/20 transition hover:z-30 hover:-translate-y-1 hover:shadow-xl hover:shadow-rose-500/30 focus:z-30 focus:outline-none focus:ring-2 focus:ring-rose-300/70">
            <div class="relative z-10">
                <p class="text-[10px] font-extrabold uppercase tracking-widest text-white/80">Fines Outstanding</p>
                <p class="text-2xl font-black tracking-tight mt-1">{{ library_money($outstandingFinesSum) }}</p>
            </div>
            <x-icon name="borrows" class="absolute right-4 bottom-4 h-12 w-12 text-white/10 group-hover:scale-110 transition duration-300 pointer-events-none" />
            <div class="pointer-events-none absolute left-4 right-4 top-[calc(100%-0.5rem)] z-40 rounded-2xl border border-white/20 bg-white p-4 text-slate-800 opacity-0 shadow-2xl shadow-slate-900/20 ring-1 ring-slate-900/5 transition duration-200 group-hover:pointer-events-auto group-hover:translate-y-2 group-hover:opacity-100 group-focus:pointer-events-auto group-focus:translate-y-2 group-focus:opacity-100 dark:bg-slate-950 dark:text-slate-100">
                <p class="text-xs font-black uppercase tracking-wider text-rose-600 dark:text-rose-300">Fine exposure</p>
                <p class="mt-1 text-sm font-extrabold">{{ $membersWithFinesCount }} member{{ $membersWithFinesCount === 1 ? '' : 's' }} currently carry a balance.</p>
                <p class="mt-2 text-[11px] font-semibold leading-relaxed text-slate-500 dark:text-slate-400">Average outstanding balance: {{ library_money($averageOutstandingFine) }}.</p>
            </div>
        </div>
    </div>

    @php
        $filters = $filters ?? ['search' => '', 'role' => 'all', 'risk' => 'all', 'expiry' => 'all'];
        $field = 'mt-1.5 block w-full rounded-xl border border-input bg-background text-foreground placeholder:text-muted-foreground/60 pl-3.5 pr-10 py-2.5 text-xs shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring';
        
        $roleClasses = [
            'member' => 'bg-slate-100 dark:bg-slate-800/80 text-slate-700 dark:text-slate-300 border border-slate-250 dark:border-slate-700/60',
            'librarian' => 'bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-900/40',
            'admin' => 'bg-purple-50 dark:bg-purple-950/40 text-purple-700 dark:text-purple-400 border border-purple-200 dark:border-purple-900/40',
        ];

        $riskClasses = [
            'low' => 'bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900/40',
            'medium' => 'bg-amber-50 dark:bg-amber-950/30 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-900/40',
            'high' => 'bg-red-50 dark:bg-red-950/40 text-red-700 dark:text-red-400 border border-red-200 dark:border-red-900/40',
        ];
    @endphp

    @if(session('status'))
        <div class="rounded-2xl border border-emerald-200 dark:border-emerald-900/40 bg-emerald-50 dark:bg-emerald-950/20 px-5 py-4 text-sm font-semibold text-emerald-800 dark:text-emerald-400 shadow-sm">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-2xl border border-red-200 dark:border-red-900/30 bg-red-50 dark:bg-red-900/20 px-5 py-4 text-sm font-semibold text-red-700 dark:text-red-400 shadow-sm">{{ $errors->first() }}</div>
    @endif

    {{-- Filters Card --}}
    <div class="rounded-3xl border border-border bg-card p-6 shadow-sm">
        <div class="mb-5">
            <h2 class="text-base font-extrabold text-foreground tracking-tight font-sans">Filters</h2>
            <p class="text-xs font-medium text-muted-foreground mt-0.5">Filter the directory by keyword, role, risk profile, or membership status.</p>
        </div>
        <form x-ref="filterForm" method="GET" action="{{ route('members.index') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,2fr),repeat(3,minmax(0,1fr)),auto] lg:items-end">
            <div>
                <label class="block text-[10px] font-extrabold text-muted-foreground uppercase tracking-wider">Search</label>
                <input name="search" value="{{ $filters['search'] }}" placeholder="Search name, email, code..." class="{{ $field }}"
                       @input.debounce.400ms="$refs.filterForm.submit()">
            </div>
            <div>
                <label class="block text-[10px] font-extrabold text-muted-foreground uppercase tracking-wider">Role</label>
                <select name="role" class="{{ $field }}" @change="$refs.filterForm.submit()">
                    <option value="all" @selected($filters['role'] === 'all')>All Roles</option>
                    <option value="member" @selected($filters['role'] === 'member')>Member</option>
                    @if(auth()->user()->isAdmin())
                        <option value="librarian" @selected($filters['role'] === 'librarian')>Librarian</option>
                    @endif
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-extrabold text-muted-foreground uppercase tracking-wider">Risk Profile</label>
                <select name="risk" class="{{ $field }}" @change="$refs.filterForm.submit()">
                    <option value="all" @selected($filters['risk'] === 'all')>All Risk Profiles</option>
                    <option value="low" @selected($filters['risk'] === 'low')>Low Risk</option>
                    <option value="medium" @selected($filters['risk'] === 'medium')>Medium Risk</option>
                    <option value="high" @selected($filters['risk'] === 'high')>High Risk</option>
                    <option value="none" @selected($filters['risk'] === 'none')>Uncalculated</option>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-extrabold text-muted-foreground uppercase tracking-wider">Membership Expiry</label>
                <select name="expiry" class="{{ $field }}" @change="$refs.filterForm.submit()">
                    <option value="all" @selected($filters['expiry'] === 'all')>Any Status</option>
                    <option value="active" @selected($filters['expiry'] === 'active')>Active Only</option>
                    <option value="expired" @selected($filters['expiry'] === 'expired')>Expired Only</option>
                    <option value="none" @selected($filters['expiry'] === 'none')>No Expiry Set</option>
                </select>
            </div>
            <div class="flex gap-2.5 mt-2 lg:mt-0">
                <button class="flex-1 lg:flex-none min-h-[44px] rounded-xl bg-foreground text-background px-5 py-2 text-xs font-bold transition hover:opacity-90 active:scale-95">Apply</button>
                <a href="{{ route('members.index') }}" class="flex-1 lg:flex-none min-h-[44px] flex items-center justify-center rounded-xl border border-border px-4 py-2 text-xs font-bold text-foreground transition hover:bg-muted active:scale-95">Reset</a>
            </div>
        </form>
    </div>

    <div class="overflow-hidden rounded-3xl border border-border bg-card shadow-sm">
        <!-- Tabs & Header combined -->
        <div class="border-b border-border bg-muted/30 px-6 pt-5 pb-0 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="pb-4">
                <h2 class="text-base font-extrabold text-foreground tracking-tight">Member Accounts</h2>
                <p class="text-xs font-medium text-muted-foreground mt-0.5 font-sans">Role modifications and account access policies can be managed below.</p>
            </div>
            
            <!-- Tabs selection buttons -->
            <div class="flex gap-2 self-end shrink-0 overflow-x-auto max-w-full">
                <button type="button" @click="activeTab = 'active'" 
                        :class="activeTab === 'active' ? 'border-primary text-primary bg-primary/5' : 'border-transparent text-muted-foreground hover:bg-muted'"
                        class="rounded-t-2xl border-t border-x border-border/80 px-4 py-2.5 text-xs font-extrabold uppercase tracking-wider transition focus:outline-none whitespace-nowrap">
                    Active Members
                </button>
                <button type="button" @click="activeTab = 'expired'" 
                        :class="activeTab === 'expired' ? 'border-primary text-primary bg-primary/5' : 'border-transparent text-muted-foreground hover:bg-muted'"
                        class="rounded-t-2xl border-t border-x border-border/80 px-4 py-2.5 text-xs font-extrabold uppercase tracking-wider transition focus:outline-none whitespace-nowrap">
                    Expired & Inactive
                </button>
                @if($canManageStaffDirectory)
                    <button type="button" @click="activeTab = 'staff'"
                            :class="activeTab === 'staff' ? 'border-primary text-primary bg-primary/5' : 'border-transparent text-muted-foreground hover:bg-muted'"
                            class="rounded-t-2xl border-t border-x border-border/80 px-4 py-2.5 text-xs font-extrabold uppercase tracking-wider transition focus:outline-none whitespace-nowrap">
                        Staff Directory
                    </button>
                @endif
            </div>
        </div>

        <!-- Tab Content 1: Active Members -->
        <div x-show="activeTab === 'active'" class="overflow-x-auto min-w-0">
            <table class="library-data-table w-full text-sm">
                <thead class="bg-muted/20 text-left text-[10px] font-extrabold uppercase tracking-wider text-muted-foreground border-b border-border select-none">
                    <tr>
                        <th class="px-6 py-4">Account Profile & Status</th>
                        <th class="px-6 py-4 text-center">Active Borrows</th>
                        <th class="px-6 py-4 text-right">Fines Outstanding</th>
                        <th class="px-6 py-4 min-w-[160px] text-center">Roster Management</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/60">
                    @forelse($members->filter(fn($m) => $m->user->role === 'member' && !$m->hasExpiredMembership() && $m->user->status !== 'archived') as $member)
                        <tr class="hover:bg-muted/30 transition align-middle">
                            {{-- Account Profile & Status --}}
                            <td class="px-6 py-5">
                                <div class="flex items-start gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-primary/20 bg-gradient-to-br from-blue-50 to-indigo-100 text-xs font-black uppercase text-primary shadow-sm mt-0.5">
                                        {{ \Illuminate\Support\Str::of($member->user->name)->explode(' ')->map(fn($p) => mb_substr($p,0,1))->take(2)->implode('') }}
                                    </span>
                                    <div class="text-left space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a href="{{ route('members.show', $member) }}" class="text-sm font-bold text-foreground hover:text-primary transition leading-none">{{ $member->user->name }}</a>
                                            <span class="font-mono text-[10px] font-bold text-muted-foreground bg-muted px-1.5 py-0.5 rounded border border-border">#{{ $member->member_code }}</span>
                                            
                                            @if($member->risk_level)
                                                <span class="inline-flex rounded px-1.5 py-0.5 text-[8px] font-extrabold uppercase tracking-wider {{ $riskClasses[$member->risk_level] }}" title="{{ $member->risk_reason }}">
                                                    {{ $member->risk_level }} Risk
                                                </span>
                                            @endif
                                        </div>
                                        
                                        <p class="text-xs text-muted-foreground font-semibold">{{ $member->user->email }}</p>
                                        
                                        <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                            <span class="inline-flex items-center rounded-full bg-emerald-500/10 px-2 py-0.5 text-[9px] font-bold text-emerald-600 dark:text-emerald-400 ring-1 ring-inset ring-emerald-500/20">Login Active</span>
                                            <span class="inline-flex items-center rounded-full bg-emerald-500/10 px-2 py-0.5 text-[9px] font-bold text-emerald-700 dark:text-emerald-400 ring-1 ring-inset ring-emerald-500/20">Active</span>
                                            @if($member->membership_expires_at)
                                                <span class="text-[10px] text-muted-foreground font-medium">Expires: {{ $member->membership_expires_at->format('M j, Y') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- Active Borrows --}}
                            <td class="px-6 py-5 text-center font-extrabold text-foreground/80">{{ $member->active_borrows_count }}</td>

                            {{-- Fine Total --}}
                            @php
                                $liveFine = $member->live_fine_total;
                                $paidFine = $member->fine_paid_total;
                            @endphp
                            <td class="px-6 py-5 text-right">
                                <div class="font-extrabold {{ $liveFine > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-foreground/95' }}">{{ library_money($liveFine) }}</div>
                                @if($paidFine > 0)
                                    <div class="mt-1 text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">{{ library_money($paidFine) }} paid</div>
                                @endif
                            </td>

                            {{-- Account Actions --}}
                            <td class="px-6 py-5 text-center">
                                 <div class="flex flex-wrap items-center justify-center gap-2">
                                     <a href="{{ route('members.ledger', $member) }}"
                                        class="rounded-xl border border-amber-200 dark:border-amber-900/30 bg-amber-50 dark:bg-amber-900/20 px-3.5 py-2 text-xs font-bold text-amber-700 dark:text-amber-400 transition hover:bg-amber-100 dark:hover:bg-amber-900/40 active:scale-95">
                                         Fine Ledger
                                     </a>
                                     <button type="button"
                                             @click="archiveUrl = @js(route('members.destroy', $member)); memberName = @js($member->user->name); archiveOpen = true"
                                             class="rounded-xl border border-red-200 dark:border-red-900/30 bg-red-50 dark:bg-red-900/20 px-3.5 py-2 text-xs font-bold text-red-700 dark:text-red-400 transition hover:bg-red-100 dark:hover:bg-red-900/40 active:scale-95">
                                         Archive Account
                                     </button>
                                 </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-muted-foreground">
                                <div class="flex flex-col items-center justify-center">
                                    <x-icon name="users" class="h-8 w-8 text-muted-foreground/60 mb-2" />
                                    <p class="text-sm font-bold font-sans">No active members found</p>
                                    <p class="text-xs text-muted-foreground/80 mt-1">Try adjusting your filters or search terms.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Tab Content 2: Expired & Inactive -->
        <div x-show="activeTab === 'expired'" class="overflow-x-auto min-w-0" x-cloak>
            <table class="library-data-table w-full text-sm">
                <thead class="bg-muted/20 text-left text-[10px] font-extrabold uppercase tracking-wider text-muted-foreground border-b border-border select-none">
                    <tr>
                        <th class="px-6 py-4">Account Profile & Status</th>
                        <th class="px-6 py-4 text-center">Active Borrows</th>
                        <th class="px-6 py-4 text-right">Fines Outstanding</th>
                        <th class="px-6 py-4 min-w-[160px] text-center">Roster Management</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/60">
                    @forelse($members->filter(fn($m) => $m->user->role === 'member' && ($m->hasExpiredMembership() || $m->user->status === 'archived')) as $member)
                        <tr class="hover:bg-muted/30 transition align-middle">
                            {{-- Account Profile & Status --}}
                            <td class="px-6 py-5">
                                <div class="flex items-start gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-primary/20 bg-gradient-to-br from-blue-50 to-indigo-100 text-xs font-black uppercase text-primary shadow-sm mt-0.5">
                                        {{ \Illuminate\Support\Str::of($member->user->name)->explode(' ')->map(fn($p) => mb_substr($p,0,1))->take(2)->implode('') }}
                                    </span>
                                    <div class="text-left space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a href="{{ route('members.show', $member) }}" class="text-sm font-bold text-foreground hover:text-primary transition leading-none">{{ $member->user->name }}</a>
                                            <span class="font-mono text-[10px] font-bold text-muted-foreground bg-muted px-1.5 py-0.5 rounded border border-border">#{{ $member->member_code }}</span>
                                            
                                            @if($member->risk_level)
                                                <span class="inline-flex rounded px-1.5 py-0.5 text-[8px] font-extrabold uppercase tracking-wider {{ $riskClasses[$member->risk_level] }}" title="{{ $member->risk_reason }}">
                                                    {{ $member->risk_level }} Risk
                                                </span>
                                            @endif
                                        </div>
                                        
                                        <p class="text-xs text-muted-foreground font-semibold">{{ $member->user->email }}</p>
                                        
                                        <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                            @if($member->user->status === 'archived')
                                                <span class="inline-flex items-center rounded-full bg-slate-500/10 px-2 py-0.5 text-[9px] font-bold text-slate-650 dark:text-slate-400 ring-1 ring-inset ring-slate-500/20">Archived</span>
                                            @else
                                                <span class="inline-flex items-center rounded-full bg-emerald-500/10 px-2 py-0.5 text-[9px] font-bold text-emerald-600 dark:text-emerald-400 ring-1 ring-inset ring-emerald-500/20">Login Active</span>
                                            @endif

                                            @if($member->hasExpiredMembership())
                                                <span class="inline-flex items-center rounded-full bg-rose-500/10 px-2 py-0.5 text-[9px] font-bold text-rose-600 dark:text-rose-400 ring-1 ring-inset ring-rose-500/20">Expired</span>
                                            @elseif($member->membership_expires_at)
                                                <span class="inline-flex items-center rounded-full bg-emerald-500/10 px-2 py-0.5 text-[9px] font-bold text-emerald-700 dark:text-emerald-400 ring-1 ring-inset ring-emerald-500/20">Active</span>
                                            @endif
                                            
                                            @if($member->membership_expires_at)
                                                <span class="text-[10px] text-muted-foreground font-medium">Expires: {{ $member->membership_expires_at->format('M j, Y') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- Active Borrows --}}
                            <td class="px-6 py-5 text-center font-extrabold text-foreground/80">{{ $member->active_borrows_count }}</td>

                            {{-- Fine Total --}}
                            @php
                                $liveFine = $member->live_fine_total;
                                $paidFine = $member->fine_paid_total;
                            @endphp
                            <td class="px-6 py-5 text-right">
                                <div class="font-extrabold {{ $liveFine > 0 ? 'text-rose-650 dark:text-rose-400' : 'text-foreground/95' }}">{{ library_money($liveFine) }}</div>
                                @if($paidFine > 0)
                                    <div class="mt-1 text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">{{ library_money($paidFine) }} paid</div>
                                @endif
                            </td>

                            {{-- Account Actions --}}
                            <td class="px-6 py-5 text-center">
                                 <div class="flex flex-wrap items-center justify-center gap-2">
                                     <a href="{{ route('members.ledger', $member) }}"
                                        class="rounded-xl border border-amber-200 dark:border-amber-900/30 bg-amber-50 dark:bg-amber-900/20 px-3.5 py-2 text-xs font-bold text-amber-700 dark:text-amber-400 transition hover:bg-amber-100 dark:hover:bg-amber-900/40 active:scale-95">
                                         Fine Ledger
                                     </a>
                                     @if($member->user->status === 'archived')
                                         <form method="POST" action="{{ route('members.restore', $member) }}" onsubmit="return confirm('Reactivate this member account?');">
                                             @csrf
                                             <button class="rounded-xl border border-emerald-200 dark:border-emerald-900/30 bg-emerald-50 dark:bg-emerald-900/20 px-3.5 py-2 text-xs font-bold text-emerald-700 dark:text-emerald-400 transition hover:bg-emerald-100 dark:hover:bg-emerald-900/40 active:scale-95">
                                                 Restore Account
                                             </button>
                                         </form>
                                     @else
                                         <button type="button"
                                                 @click="archiveUrl = @js(route('members.destroy', $member)); memberName = @js($member->user->name); archiveOpen = true"
                                                 class="rounded-xl border border-red-200 dark:border-red-900/30 bg-red-50 dark:bg-red-900/20 px-3.5 py-2 text-xs font-bold text-red-700 dark:text-red-400 transition hover:bg-red-100 dark:hover:bg-red-900/40 active:scale-95">
                                             Archive Account
                                         </button>
                                     @endif
                                 </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-muted-foreground">
                                <div class="flex flex-col items-center justify-center">
                                    <x-icon name="users" class="h-8 w-8 text-muted-foreground/60 mb-2" />
                                    <p class="text-sm font-bold font-sans">No expired or inactive members found</p>
                                    <p class="text-xs text-muted-foreground/80 mt-1">Try adjusting your filters or search terms.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($canManageStaffDirectory)
        <!-- Tab Content 3: Staff Directory -->
        <div x-show="activeTab === 'staff'" class="overflow-x-auto min-w-0" x-cloak>
            <table class="library-data-table w-full min-w-[720px] text-sm">
                <thead class="bg-muted/20 text-left text-[10px] font-extrabold uppercase tracking-wider text-muted-foreground border-b border-border select-none">
                    <tr>
                        <th class="px-4 py-3 w-[120px]">Code</th>
                        <th class="px-4 py-3">Staff Profile</th>
                        <th class="px-4 py-3 w-[150px]">Role</th>
                        @if(auth()->user()->isAdmin())
                            <th class="px-4 py-3 w-[230px]">Access</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/60">
                    @forelse($members->filter(fn($m) => in_array($m->user->role, ['librarian', 'admin'])) as $member)
                        <tr class="hover:bg-muted/30 transition align-middle">
                            {{-- Code --}}
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-lg border border-border bg-muted px-2 py-1 font-mono text-[10px] font-black text-muted-foreground">
                                    {{ $member->member_code }}
                                </span>
                            </td>
                            
                             {{-- Account Profile --}}
                             <td class="px-4 py-3">
                                 <div class="flex min-w-0 items-center gap-3">
                                     <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-primary/20 bg-primary/10 text-[11px] font-black uppercase text-primary">
                                         {{ \Illuminate\Support\Str::of($member->user->name)->explode(' ')->map(fn($p) => mb_substr($p,0,1))->take(2)->implode('') }}
                                     </span>
                                     <div class="min-w-0 text-left">
                                         <span class="block truncate text-sm font-bold leading-tight text-foreground">{{ $member->user->name }}</span>
                                         <span class="mt-0.5 block truncate text-[11px] font-medium leading-tight text-muted-foreground">{{ $member->user->email }}</span>
                                     </div>
                                 </div>
                             </td>

                            {{-- Role Badge --}}
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-lg border px-2.5 py-1 text-[10px] font-black uppercase tracking-wider {{ $roleClasses[$member->user->role] ?? 'bg-muted text-foreground border-border' }}">
                                    {{ ucfirst($member->user->role) }}
                                </span>
                            </td>

                            {{-- Risk Profile --}}
                            <td class="hidden">
                                @if($member->risk_level)
                                    <span class="inline-flex rounded-xl border px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wider {{ $riskClasses[$member->risk_level] }}" title="{{ $member->risk_reason }}">
                                        {{ $member->risk_level }}
                                    </span>
                                @else
                                    <span class="text-xs text-muted-foreground font-medium">—</span>
                                @endif
                            </td>

                            {{-- Membership Expiry --}}
                            <td class="hidden">
                                @if($member->user->role === 'member')
                                    <div class="space-y-1.5">
                                        <p class="text-xs text-foreground/85 font-semibold font-mono">{{ optional($member->membership_expires_at)->format('M j, Y') ?? '—' }}</p>
                                        <div>
                                            @if($member->hasExpiredMembership())
                                                <span class="inline-flex rounded-full border border-red-200 dark:border-red-900/30 bg-red-50 dark:bg-red-900/20 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-red-700 dark:text-red-400">
                                                    Expired
                                                </span>
                                            @elseif($member->membership_expires_at)
                                                <span class="inline-flex rounded-full border border-emerald-200 dark:border-emerald-900/40 bg-emerald-50 dark:bg-emerald-950/20 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-emerald-850 dark:text-emerald-400">
                                                    Active
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    <span class="text-xs text-muted-foreground font-medium">—</span>
                                @endif
                            </td>

                            {{-- Account Actions --}}
                            <td class="hidden">
                                 @if($member->user->role === 'member')
                                     @if($member->user->status === 'archived')
                                         <form method="POST" action="{{ route('members.restore', $member) }}" onsubmit="return confirm('Reactivate this member account?');">
                                             @csrf
                                             <button class="rounded-xl border border-emerald-200 dark:border-emerald-900/30 bg-emerald-50 dark:bg-emerald-900/20 px-3.5 py-2 text-xs font-bold text-emerald-700 dark:text-emerald-400 transition hover:bg-emerald-100 dark:hover:bg-emerald-900/40 active:scale-95">
                                                 Restore Account
                                             </button>
                                         </form>
                                     @else
                                         <button type="button"
                                                 @click="archiveUrl = @js(route('members.destroy', $member)); memberName = @js($member->user->name); archiveOpen = true"
                                                  class="rounded-xl border border-amber-200 dark:border-amber-900/30 bg-amber-50 dark:bg-amber-900/20 px-3.5 py-2 text-xs font-bold text-amber-700 dark:text-amber-400 transition hover:bg-amber-100 dark:hover:bg-amber-900/40 active:scale-95">
                                              Archive Account
                                         </button>
                                     @endif
                                 @else
                                     <span class="text-xs text-muted-foreground font-medium">Internal Staff</span>
                                 @endif
                            </td>

                            {{-- Change Role (Admins Only) --}}
                            @if(auth()->user()->isAdmin())
                                <td class="px-4 py-3">
                                    @if($member->user->role === 'admin')
                                        <span class="inline-flex rounded-lg border border-border bg-muted px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-muted-foreground">Protected</span>
                                    @else
                                        <form method="POST" action="{{ route('members.role.update', $member->user) }}" class="flex items-center gap-2">
                                            @csrf
                                            <select name="role" class="block h-9 w-full rounded-lg border border-input bg-background px-2.5 text-xs font-semibold text-foreground shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring">
                                                <option value="member" @selected($member->user->role === 'member')>Member</option>
                                                <option value="librarian" @selected($member->user->role === 'librarian')>Librarian</option>
                                            </select>
                                            <button class="h-9 shrink-0 rounded-lg bg-primary px-3 text-xs font-black text-primary-foreground transition hover:opacity-90 active:scale-95">Save</button>
                                        </form>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->isAdmin() ? 4 : 3 }}" class="px-6 py-12 text-center text-muted-foreground">
                                <div class="flex flex-col items-center justify-center">
                                    <x-icon name="users" class="h-8 w-8 text-muted-foreground/60 mb-2" />
                                    <p class="text-sm font-bold font-sans">No staff members found</p>
                                    <p class="text-xs text-muted-foreground/80 mt-1">Try adjusting your filters or search terms.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @endif
    </div>

    <div class="mt-6 flex justify-center">{{ $members->links() }}</div>

    <!-- Archive Confirmation Modal -->
<div x-show="archiveOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6"
     x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
     x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
    <div class="fixed inset-0 bg-background/85 backdrop-blur-sm" @click="archiveOpen = false"></div>
    
    <div class="relative w-full max-w-md rounded-3xl bg-card border border-border p-6 sm:p-8 shadow-2xl"
         x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
         x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
        
        <div class="mb-5 flex items-center gap-3.5">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-500/10 text-red-600 ring-1 ring-inset ring-red-500/20">
                <x-icon name="trash" class="h-5 w-5" />
            </div>
            <div>
                <h3 class="text-lg font-bold text-foreground">Archive Member Account</h3>
                <p class="text-xs text-muted-foreground mt-0.5">Please confirm this action</p>
            </div>
        </div>

        <p class="text-xs text-muted-foreground leading-relaxed mb-6">
            You are archiving the account of <span class="font-bold text-foreground" x-text="memberName"></span>. They will no longer be able to log in or borrow books. Historical borrow logs, reservations, and fine records will remain intact.
        </p>
        
        <form method="POST" :action="archiveUrl">
            @csrf
            @method('DELETE')
            <div class="space-y-4">
                <div>
                    <label class="block text-2xs font-bold text-muted-foreground uppercase tracking-wider mb-2">Confirm Your Password</label>
                    <input type="password" name="confirm_password" placeholder="Enter your staff password" required
                           class="block w-full rounded-2xl border border-input bg-background dark:bg-slate-900 px-4 py-3 text-sm font-medium text-foreground shadow-sm transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>
            </div>
            
            <div class="mt-8 flex justify-end gap-3">
                <button type="button" @click="archiveOpen = false" class="rounded-2xl border border-border bg-background px-5 py-3 text-sm font-bold text-foreground hover:bg-muted transition-colors">Cancel</button>
                <button type="submit" class="flex items-center gap-2 rounded-2xl bg-red-600 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-red-500/25 hover:bg-red-500 hover:scale-[1.02] transition-all">
                    Archive Account
                </button>
            </div>
        </form>
    </div>
</div>
</div>
@endsection
