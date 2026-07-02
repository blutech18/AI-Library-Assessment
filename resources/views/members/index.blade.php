@extends('layouts.app')
@section('title', 'Members')

@section('content')
<div class="mb-6 flex items-start gap-3">
    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
        <x-icon name="users" class="h-5 w-5" />
    </span>
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-foreground">Members</h1>
        <p class="text-sm text-muted-foreground">Manage registered library patrons, view account expirations and AI risk profiles.</p>
    </div>
</div>

<div class="overflow-hidden rounded-2xl border border-border bg-card text-card-foreground shadow-sm">
    <table class="w-full text-sm">
        <thead class="bg-muted text-left text-xs font-bold uppercase tracking-wider text-muted-foreground border-b border-border">
            <tr>
                <th class="px-5 py-3.5">Code</th>
                <th class="px-5 py-3.5">Name</th>
                <th class="px-5 py-3.5">Active Borrows</th>
                <th class="px-5 py-3.5">Fine Total</th>
                <th class="px-5 py-3.5">Risk Level</th>
                <th class="px-5 py-3.5">Expires</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border">
            @forelse($members as $member)
                <tr class="hover:bg-muted/50 transition">
                    <td class="px-5 py-4 font-mono text-xs font-bold text-muted-foreground">{{ $member->member_code }}</td>
                    <td class="px-5 py-4">
                        @if($member->member_code === 'STAFF')
                            <span class="font-bold text-foreground">{{ $member->user->name }}</span>
                            <span class="inline-flex rounded-full bg-purple-50 dark:bg-purple-950/40 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-purple-700 dark:text-purple-400 border border-purple-200 dark:border-purple-900/50 ml-2">Librarian</span>
                        @else
                            <a href="{{ route('members.show', $member) }}" class="font-bold text-foreground hover:text-[#2f54eb] hover:underline transition">{{ $member->user->name }}</a>
                        @endif
                        <div class="text-xs text-muted-foreground font-medium mt-0.5">{{ $member->user->email }}</div>
                    </td>
                    <td class="px-5 py-4 text-foreground/80 font-semibold">{{ $member->active_borrows_count }}</td>
                    <td class="px-5 py-4 font-bold text-foreground/80">${{ number_format($member->fine_total, 2) }}</td>
                    <td class="px-5 py-4">
                        @php 
                            $rc = [
                                'low' => 'bg-green-50 text-green-700 ring-1 ring-inset ring-green-600/10',
                                'medium' => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/10',
                                'high' => 'bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/10'
                            ]; 
                        @endphp
                        @if($member->risk_level)
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider {{ $rc[$member->risk_level] }}" title="{{ $member->risk_reason }}">{{ ucfirst($member->risk_level) }}</span>
                        @else
                            <span class="text-xs text-muted-foreground">—</span>
                        @endif
                    </td>
                    <td class="px-5 py-4 text-foreground/80 font-mono text-xs">{{ optional($member->membership_expires_at)->format('M j, Y') ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-5 py-6 text-center text-muted-foreground">No members yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $members->links() }}</div>
@endsection
