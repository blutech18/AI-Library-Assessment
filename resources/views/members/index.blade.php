@extends('layouts.app')
@section('title', 'Members')

@section('content')
<div class="space-y-6 motion-fade-up" x-data="{ archiveOpen: false, archiveUrl: '', memberName: '' }">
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
                                 <div class="flex items-center gap-3">
                                     <!-- Circular Avatar -->
                                     <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-primary/20 bg-gradient-to-br from-blue-50 to-indigo-100 text-xs font-extrabold uppercase text-primary shadow-sm ring-2 ring-white transition dark:border-white/15 dark:from-[#234EF4] dark:to-[#4F6BFF] dark:text-white dark:ring-white/10 dark:shadow-[0_0_0_1px_rgba(255,255,255,0.08),0_8px_20px_rgba(35,78,244,0.28)]">
                                         {{ \Illuminate\Support\Str::of($member->user->name)->explode(' ')->map(fn($p) => mb_substr($p,0,1))->take(2)->implode('') }}
                                     </span>
 
                                     <div class="text-left">
                                         @if($member->member_code === 'STAFF')
                                             <span class="block text-sm font-semibold text-foreground leading-none">{{ $member->user->name }}</span>
                                         @else
                                             <a href="{{ route('members.show', $member) }}" class="block text-sm font-semibold text-foreground hover:text-primary transition leading-none">{{ $member->user->name }}</a>
                                         @endif
                                         <span class="block text-[11px] text-muted-foreground font-medium mt-1 leading-none">{{ $member->user->email }}</span>
                                         <div class="mt-1.5 flex items-center gap-1.5">
                                             @if($member->user->status === 'archived')
                                                 <span class="inline-flex items-center rounded-full bg-slate-500/10 px-1.5 py-0.5 text-[9px] font-bold text-slate-600 dark:text-slate-400 ring-1 ring-inset ring-slate-500/20">Archived</span>
                                             @else
                                                 <span class="inline-flex items-center rounded-full bg-emerald-500/10 px-1.5 py-0.5 text-[9px] font-bold text-emerald-600 dark:text-emerald-400 ring-1 ring-inset ring-emerald-500/20">Login Active</span>
                                             @endif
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
                            <td class="px-6 py-5 text-right font-extrabold {{ (float) $member->fine_total > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-foreground/95' }}">${{ number_format((float) $member->fine_total, 2) }}</td>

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
