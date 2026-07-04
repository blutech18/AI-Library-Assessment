@extends('layouts.app')
@section('title', 'Members')

@section('content')
<div class="mb-6 flex items-start gap-3">
    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
        <x-icon name="users" class="h-5 w-5" />
    </span>
    <div class="flex-1">
        <h1 class="text-2xl font-bold tracking-tight text-foreground">Members</h1>
        <p class="text-sm text-muted-foreground">Manage library accounts, filter the roster, and review role assignments.</p>
    </div>
    <div class="ml-auto">
        <a href="{{ route('members.create') }}" class="inline-flex items-center rounded-xl bg-[#2f54eb] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-600">
            Add Member Account
        </a>
    </div>
</div>

@php
    $filters = $filters ?? ['search' => '', 'role' => 'all', 'risk' => 'all', 'expiry' => 'all'];
    $field = 'mt-1.5 block w-full rounded-xl border border-input bg-background text-foreground placeholder:text-muted-foreground/60 px-3.5 py-2.5 text-sm shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring';
    $riskClasses = [
        'low' => 'bg-green-50 text-green-700 ring-1 ring-inset ring-green-600/10',
        'medium' => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/10',
        'high' => 'bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/10',
    ];
    $roleClasses = [
        'member' => 'bg-slate-100 text-slate-700 border border-slate-200',
        'librarian' => 'bg-blue-50 text-blue-700 border border-blue-200',
        'admin' => 'bg-purple-50 text-purple-700 border border-purple-200',
    ];
@endphp

@if(session('status'))
    <div class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-700">{{ session('status') }}</div>
@endif
@if($errors->any())
    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">{{ $errors->first() }}</div>
@endif

<div class="space-y-6">
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm">
        <div class="mb-4">
            <h2 class="text-base font-bold text-foreground tracking-tight">Filters</h2>
            <p class="mt-1 text-xs text-muted-foreground">Refine the roster by account role, risk, expiry, or search.</p>
        </div>
        <form method="GET" action="{{ route('members.index') }}" class="grid gap-4 lg:grid-cols-[minmax(0,2fr),repeat(3,minmax(0,1fr)),auto] lg:items-end">
            <div>
                <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Search</label>
                <input name="search" value="{{ $filters['search'] }}" placeholder="Name, email, or member code" class="{{ $field }}">
            </div>
            <div>
                <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Role</label>
                <select name="role" class="{{ $field }}">
                    <option value="all" @selected($filters['role'] === 'all')>All roles</option>
                    <option value="member" @selected($filters['role'] === 'member')>Member</option>
                    @if(auth()->user()->isAdmin())
                        <option value="librarian" @selected($filters['role'] === 'librarian')>Librarian</option>
                    @endif
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Risk</label>
                <select name="risk" class="{{ $field }}">
                    <option value="all" @selected($filters['risk'] === 'all')>All risk levels</option>
                    <option value="low" @selected($filters['risk'] === 'low')>Low</option>
                    <option value="medium" @selected($filters['risk'] === 'medium')>Medium</option>
                    <option value="high" @selected($filters['risk'] === 'high')>High</option>
                    <option value="none" @selected($filters['risk'] === 'none')>No risk score</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Expiry</label>
                <select name="expiry" class="{{ $field }}">
                    <option value="all" @selected($filters['expiry'] === 'all')>Any expiry state</option>
                    <option value="active" @selected($filters['expiry'] === 'active')>Active membership</option>
                    <option value="expired" @selected($filters['expiry'] === 'expired')>Expired membership</option>
                    <option value="none" @selected($filters['expiry'] === 'none')>No expiry set</option>
                </select>
            </div>
            <div class="flex gap-3">
                <button class="flex-1 rounded-xl bg-foreground px-4 py-2.5 text-sm font-semibold text-background transition hover:opacity-90">Apply</button>
                <a href="{{ route('members.index') }}" class="rounded-xl border border-border px-4 py-2.5 text-sm font-semibold text-foreground transition hover:bg-muted">Reset</a>
            </div>
        </form>
    </div>

    <div class="overflow-hidden rounded-2xl border border-border bg-card text-card-foreground shadow-sm">
        <div class="border-b border-border bg-muted/70 px-5 py-4">
            <h2 class="text-base font-bold text-foreground tracking-tight">Member Accounts</h2>
            <p class="mt-1 text-xs text-muted-foreground">Every row below includes the linked login account. Admins can reassign member and librarian roles inline.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-muted text-left text-xs font-bold uppercase tracking-wider text-muted-foreground border-b border-border">
                    <tr>
                        <th class="px-5 py-3.5">Code</th>
                        <th class="px-5 py-3.5 min-w-[240px]">Account</th>
                        <th class="px-5 py-3.5">Role</th>
                        <th class="px-5 py-3.5">Active Borrows</th>
                        <th class="px-5 py-3.5">Fine Total</th>
                        <th class="px-5 py-3.5">Risk</th>
                        <th class="px-5 py-3.5">Expires</th>
                        <th class="px-5 py-3.5 min-w-[160px]">Account Actions</th>
                        @if(auth()->user()->isAdmin())
                            <th class="px-5 py-3.5 min-w-[220px]">Change Role</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($members as $member)
                        <tr class="hover:bg-muted/50 transition align-top">
                            <td class="px-5 py-4 font-mono text-xs font-bold text-muted-foreground">{{ $member->member_code }}</td>
                            <td class="px-5 py-4">
                                <div class="space-y-1">
                                    @if($member->member_code === 'STAFF')
                                        <span class="font-bold text-foreground">{{ $member->user->name }}</span>
                                    @else
                                        <a href="{{ route('members.show', $member) }}" class="font-bold text-foreground hover:text-[#2f54eb] hover:underline transition">{{ $member->user->name }}</a>
                                    @endif
                                    <div class="text-xs text-muted-foreground font-medium">{{ $member->user->email }}</div>
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-emerald-700 border border-emerald-200">Login enabled</span>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider {{ $roleClasses[$member->user->role] ?? 'bg-muted text-foreground border border-border' }}">{{ ucfirst($member->user->role) }}</span>
                            </td>
                            <td class="px-5 py-4 text-foreground/80 font-semibold">{{ $member->active_borrows_count }}</td>
                            <td class="px-5 py-4 font-bold text-foreground/80">${{ number_format((float) $member->fine_total, 2) }}</td>
                            <td class="px-5 py-4">
                                @if($member->risk_level)
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider {{ $riskClasses[$member->risk_level] }}" title="{{ $member->risk_reason }}">{{ ucfirst($member->risk_level) }}</span>
                                @else
                                    <span class="text-xs text-muted-foreground">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-foreground/80 font-mono text-xs">
                                @if($member->user->role === 'member')
                                    <div class="space-y-1">
                                        <span>{{ optional($member->membership_expires_at)->format('M j, Y') ?? '—' }}</span>
                                        @if($member->hasExpiredMembership())
                                            <span class="inline-flex rounded-full border border-red-200 bg-red-50 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-red-700">
                                                Expired
                                            </span>
                                        @elseif($member->membership_expires_at)
                                            <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-emerald-700">
                                                Active
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-muted-foreground">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                @if($member->user->role === 'member')
                                    <form method="POST" action="{{ route('members.destroy', $member) }}" onsubmit="return confirm('Delete this member account? Their borrows, reservations, and reviews will be removed as well.');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-100">Delete Member</button>
                                    </form>
                                @else
                                    <span class="text-xs text-muted-foreground">Managed elsewhere</span>
                                @endif
                            </td>
                            @if(auth()->user()->isAdmin())
                                <td class="px-5 py-4">
                                    @if($member->user->role === 'admin')
                                        <span class="text-xs text-muted-foreground">Protected</span>
                                    @else
                                        <form method="POST" action="{{ route('members.role.update', $member->user) }}" class="flex items-center gap-2">
                                            @csrf
                                            <select name="role" class="block w-full rounded-xl border border-input bg-background px-3 py-2 text-xs text-foreground shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring">
                                                <option value="member" @selected($member->user->role === 'member')>Member</option>
                                                <option value="librarian" @selected($member->user->role === 'librarian')>Librarian</option>
                                            </select>
                                            <button class="shrink-0 rounded-xl border border-border px-3 py-2 text-xs font-semibold text-foreground transition hover:bg-muted">Save</button>
                                        </form>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ auth()->user()->isAdmin() ? 9 : 8 }}" class="px-5 py-6 text-center text-muted-foreground">No member accounts match the current filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="mt-6">{{ $members->links() }}</div>
@endsection
