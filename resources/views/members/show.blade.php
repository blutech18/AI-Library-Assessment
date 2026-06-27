@extends('layouts.app')
@section('title', $member->user->name)

@section('content')
<a href="{{ route('members.index') }}" class="text-sm text-slate-500 hover:underline">&larr; Back to members</a>

<div class="mt-4 grid gap-6 md:grid-cols-3">
    <div class="rounded-xl bg-white p-6 shadow">
        <h1 class="text-xl font-bold">{{ $member->user->name }}</h1>
        <p class="text-sm text-slate-500">{{ $member->user->email }}</p>
        <dl class="mt-4 space-y-2 text-sm">
            <div class="flex justify-between"><dt class="text-slate-500">Member code</dt><dd class="font-mono">{{ $member->member_code }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Active borrows</dt><dd>{{ $member->active_borrows_count }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Outstanding fine</dt><dd class="font-semibold">${{ number_format($member->fine_total, 2) }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Expires</dt><dd>{{ optional($member->membership_expires_at)->format('M j, Y') ?? '—' }}</dd></div>
        </dl>
    </div>

    <div class="rounded-xl bg-white p-6 shadow md:col-span-2">
        <h2 class="mb-3 font-semibold">Borrow History</h2>
        <table class="w-full text-sm">
            <thead class="text-left text-slate-400">
                <tr><th class="py-2">Book</th><th>Borrowed</th><th>Due</th><th>Status</th><th>Fine</th></tr>
            </thead>
            <tbody>
                @forelse($member->borrows->sortByDesc('borrowed_at') as $b)
                    <tr class="border-t">
                        <td class="py-2">{{ $b->book->title ?? '—' }}</td>
                        <td>{{ optional($b->borrowed_at)->format('M j') }}</td>
                        <td>{{ optional($b->due_date)->format('M j') }}</td>
                        <td>
                            <span class="rounded px-2 py-0.5 text-xs
                                {{ $b->status === 'returned' ? 'bg-slate-100 text-slate-600' : ($b->status === 'overdue' ? 'bg-red-100 text-red-700' : 'bg-blue-100 text-blue-700') }}">
                                {{ $b->status }}
                            </span>
                        </td>
                        <td>${{ number_format($b->fine_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-3 text-slate-500">No borrow history.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
