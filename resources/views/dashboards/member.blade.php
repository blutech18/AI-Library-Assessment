@extends('layouts.app')
@section('title', 'My Dashboard')

@section('content')
<div class="mb-6 flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-bold">Welcome, {{ auth()->user()->name }}</h1>
        <p class="text-sm text-slate-500">Your borrows, fines, and reading picks.</p>
    </div>
    <span class="rounded-full bg-indigo-600 px-3 py-1 text-xs font-medium text-white">MEMBER</span>
</div>

<div class="grid grid-cols-1 gap-4 md:grid-cols-3">
    <div class="rounded-xl bg-white p-5 shadow">
        <p class="text-sm text-slate-500">Member Code</p>
        <p class="mt-1 text-xl font-bold font-mono">{{ $member->member_code ?? '—' }}</p>
    </div>
    <div class="rounded-xl bg-white p-5 shadow">
        <p class="text-sm text-slate-500">Active Borrows</p>
        <p class="mt-1 text-3xl font-bold">{{ $member->active_borrows_count ?? 0 }}</p>
    </div>
    <div class="rounded-xl bg-white p-5 shadow">
        <p class="text-sm text-slate-500">Outstanding Fine</p>
        <p class="mt-1 text-3xl font-bold {{ ($member->fine_total ?? 0) > 0 ? 'text-red-600' : '' }}">${{ number_format($member->fine_total ?? 0, 2) }}</p>
    </div>
</div>

<div class="mt-6 grid gap-6 md:grid-cols-3">
    <div class="rounded-xl bg-white p-6 shadow md:col-span-2">
        <h2 class="mb-3 text-lg font-semibold">My Current Borrows</h2>
        <table class="w-full text-sm">
            <thead class="text-left text-slate-400"><tr><th class="py-2">Book</th><th>Due</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($activeBorrows as $b)
                    <tr class="border-t">
                        <td class="py-2">{{ $b->book->title ?? '—' }}</td>
                        <td>{{ optional($b->due_date)->format('M j, Y') }}</td>
                        <td><span class="rounded px-2 py-0.5 text-xs {{ $b->status === 'overdue' ? 'bg-red-100 text-red-700' : 'bg-blue-100 text-blue-700' }}">{{ $b->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="py-3 text-slate-500">No active borrows. Browse the <a href="{{ route('books.index') }}" class="underline">catalog</a>.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="rounded-xl bg-indigo-600 p-6 text-white shadow">
        <h2 class="text-lg font-semibold">Recommended for you</h2>
        <p class="mt-1 text-sm text-indigo-100">AI picks based on your borrow history.</p>
        <a href="{{ route('recommendations') }}" class="mt-4 inline-block rounded bg-white px-4 py-2 text-sm font-medium text-indigo-700">View recommendations</a>
    </div>
</div>
@endsection
