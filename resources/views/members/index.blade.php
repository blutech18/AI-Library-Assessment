@extends('layouts.app')
@section('title', 'Members')

@section('content')
<h1 class="mb-6 text-2xl font-bold">Members</h1>

<div class="overflow-hidden rounded-xl bg-white shadow">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-left text-slate-500">
            <tr>
                <th class="px-4 py-3">Code</th>
                <th class="px-4 py-3">Name</th>
                <th class="px-4 py-3">Active Borrows</th>
                <th class="px-4 py-3">Fine Total</th>
                <th class="px-4 py-3">Risk</th>
                <th class="px-4 py-3">Expires</th>
            </tr>
        </thead>
        <tbody>
            @forelse($members as $member)
                <tr class="border-t hover:bg-slate-50">
                    <td class="px-4 py-3 font-mono">{{ $member->member_code }}</td>
                    <td class="px-4 py-3">
                        <a href="{{ route('members.show', $member) }}" class="font-medium hover:underline">{{ $member->user->name }}</a>
                        <div class="text-xs text-slate-400">{{ $member->user->email }}</div>
                    </td>
                    <td class="px-4 py-3">{{ $member->active_borrows_count }}</td>
                    <td class="px-4 py-3">${{ number_format($member->fine_total, 2) }}</td>
                    <td class="px-4 py-3">
                        @php $rc = ['low'=>'bg-green-100 text-green-700','medium'=>'bg-amber-100 text-amber-700','high'=>'bg-red-100 text-red-700']; @endphp
                        @if($member->risk_level)
                            <span class="rounded-full px-2 py-0.5 text-xs {{ $rc[$member->risk_level] }}" title="{{ $member->risk_reason }}">{{ ucfirst($member->risk_level) }}</span>
                        @else
                            <span class="text-xs text-slate-400">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">{{ optional($member->membership_expires_at)->format('M j, Y') ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-4 text-slate-500">No members yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $members->links() }}</div>
@endsection
