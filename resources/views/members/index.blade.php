@extends('layouts.app')
@section('title', 'Members')

@section('content')
<div class="space-y-6 motion-fade-up">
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
        <form method="GET" action="{{ route('members.index') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,2fr),repeat(3,minmax(0,1fr)),auto] lg:items-end">
            <div>
                <label class="block text-[10px] font-extrabold text-muted-foreground uppercase tracking-wider">Search</label>
                <input name="search" value="{{ $filters['search'] }}" placeholder="Search name, email, code..." class="{{ $field }}">
            </div>
            <div>
                <label class="block text-[10px] font-extrabold text-muted-foreground uppercase tracking-wider">Role</label>
                <select name="role" class="{{ $field }}">
                    <option value="all" @selected($filters['role'] === 'all')>All Roles</option>
                    <option value="member" @selected($filters['role'] === 'member')>Member</option>
                    @if(auth()->user()->isAdmin())
                        <option value="librarian" @selected($filters['role'] === 'librarian')>Librarian</option>
                    @endif
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-extrabold text-muted-foreground uppercase tracking-wider">Risk Profile</label>
                <select name="risk" class="{{ $field }}">
                    <option value="all" @selected($filters['risk'] === 'all')>All Risk Profiles</option>
                    <option value="low" @selected($filters['risk'] === 'low')>Low Risk</option>
                    <option value="medium" @selected($filters['risk'] === 'medium')>Medium Risk</option>
                    <option value="high" @selected($filters['risk'] === 'high')>High Risk</option>
                    <option value="none" @selected($filters['risk'] === 'none')>Uncalculated</option>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-extrabold text-muted-foreground uppercase tracking-wider">Membership Expiry</label>
                <select name="expiry" class="{{ $field }}">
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

    {{-- Main Directory Card --}}
    <div class="overflow-hidden rounded-3xl border border-border bg-card shadow-sm">
        <div class="border-b border-border bg-muted/30 px-6 py-5 flex items-center justify-between">
            <div>
                <h2 class="text-base font-extrabold text-foreground tracking-tight">Member Accounts</h2>
                <p class="text-xs font-medium text-muted-foreground mt-0.5 font-sans">Role modifications and account access policies can be managed below.</p>
            </div>
            <div class="text-xs font-bold text-muted-foreground bg-muted px-3 py-1.5 rounded-full border border-border/80">
                Total Matches: {{ $members->total() }}
            </div>
        </div>

        <div class="overflow-x-auto min-w-0">
            <table class="w-full text-sm">
                <thead class="bg-muted/20 text-left text-[10px] font-extrabold uppercase tracking-wider text-muted-foreground border-b border-border select-none">
                    <tr>
                        <th class="px-6 py-4">Member Code</th>
                        <th class="px-6 py-4 min-w-[280px]">Account Profile</th>
                        <th class="px-6 py-4">Role</th>
                        <th class="px-6 py-4 text-center">Active Borrows</th>
                        <th class="px-6 py-4 text-right">Fines Outstanding</th>
                        <th class="px-6 py-4">Risk Profile</th>
                        <th class="px-6 py-4">Membership Expiry</th>
                        <th class="px-6 py-4 min-w-[160px] text-center">Roster Management</th>
                        @if(auth()->user()->isAdmin())
                            <th class="px-6 py-4 min-w-[220px]">Rerole Access</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/60">
                    @forelse($members as $member)
                        <tr class="hover:bg-muted/30 transition align-middle">
                            {{-- Code --}}
                            <td class="px-6 py-5 font-mono text-[11px] font-extrabold text-muted-foreground">{{ $member->member_code }}</td>
                            
                            {{-- Account Profile --}}
                            <td class="px-6 py-5">
                                <div class="flex items-center gap-3.5">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary text-xs font-extrabold shadow-inner border border-primary/5">
                                        {{ strtoupper(substr($member->user->name, 0, 2)) }}
                                    </div>
                                    <div class="min-w-0">
                                        @if($member->member_code === 'STAFF')
                                            <span class="font-bold text-foreground leading-snug">{{ $member->user->name }}</span>
                                        @else
                                            <a href="{{ route('members.show', $member) }}" class="font-bold text-foreground hover:text-primary hover:underline transition leading-snug">{{ $member->user->name }}</a>
                                        @endif
                                        <p class="text-xs text-muted-foreground font-medium truncate mt-0.5">{{ $member->user->email }}</p>
                                        <div class="mt-1.5">
                                            <span class="inline-flex rounded-full bg-emerald-50 dark:bg-emerald-950/20 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-emerald-800 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900/40">Login Active</span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- Role --}}
                            <td class="px-6 py-5">
                                <span class="inline-flex rounded-xl border px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wider {{ $roleClasses[$member->user->role] ?? 'bg-muted text-foreground border-border' }}">
                                    {{ $member->user->role }}
                                </span>
                            </td>

                            {{-- Active Borrows --}}
                            <td class="px-6 py-5 text-center font-extrabold text-foreground/80">{{ $member->active_borrows_count }}</td>

                            {{-- Fine Total --}}
                            <td class="px-6 py-5 text-right font-extrabold text-foreground/95">${{ number_format((float) $member->fine_total, 2) }}</td>

                            {{-- Risk Profile --}}
                            <td class="px-6 py-5">
                                @if($member->risk_level)
                                    <span class="inline-flex rounded-xl border px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wider {{ $riskClasses[$member->risk_level] }}" title="{{ $member->risk_reason }}">
                                        {{ $member->risk_level }}
                                    </span>
                                @else
                                    <span class="text-xs text-muted-foreground font-medium">—</span>
                                @endif
                            </td>

                            {{-- Membership Expiry --}}
                            <td class="px-6 py-5">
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
                            <td class="px-6 py-5 text-center">
                                @if($member->user->role === 'member')
                                    <form method="POST" action="{{ route('members.destroy', $member) }}" onsubmit="return confirm('Delete this member account? Their borrows, reservations, and reviews will be removed as well.');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="rounded-xl border border-red-200 dark:border-red-900/30 bg-red-50 dark:bg-red-900/20 px-3.5 py-2 text-xs font-bold text-red-700 dark:text-red-400 transition hover:bg-red-100 dark:hover:bg-red-900/40 active:scale-95">
                                            Delete Account
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-muted-foreground font-medium">Internal Staff</span>
                                @endif
                            </td>

                            {{-- Change Role (Admins Only) --}}
                            @if(auth()->user()->isAdmin())
                                <td class="px-6 py-5">
                                    @if($member->user->role === 'admin')
                                        <span class="text-xs text-muted-foreground font-medium">Protected Role</span>
                                    @else
                                        <form method="POST" action="{{ route('members.role.update', $member->user) }}" class="flex items-center gap-2">
                                            @csrf
                                            <select name="role" class="block w-full rounded-xl border border-input bg-background px-3 py-1.5 text-xs text-foreground shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring">
                                                <option value="member" @selected($member->user->role === 'member')>Member</option>
                                                <option value="librarian" @selected($member->user->role === 'librarian')>Librarian</option>
                                            </select>
                                            <button class="shrink-0 rounded-xl border border-border px-3.5 py-1.5 text-xs font-bold text-foreground transition hover:bg-muted active:scale-95">Save</button>
                                        </form>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->isAdmin() ? 9 : 8 }}" class="px-6 py-12 text-center text-muted-foreground">
                                <div class="flex flex-col items-center justify-center">
                                    <x-icon name="users" class="h-8 w-8 text-muted-foreground/60 mb-2" />
                                    <p class="text-sm font-bold font-sans">No matches found</p>
                                    <p class="text-xs text-muted-foreground/80 mt-1">Try adjusting your filters or search terms.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="mt-6 flex justify-center">{{ $members->links() }}</div>
@endsection
