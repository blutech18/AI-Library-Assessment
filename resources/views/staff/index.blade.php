@extends('layouts.app')
@section('title', 'Staff Management')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold">Staff Management</h1>
    <p class="text-sm text-slate-500">Admin-only. Create and review admin and librarian accounts.</p>
</div>

@if(session('status'))
    <div class="mb-4 rounded border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('status') }}</div>
@endif
@if($errors->any())
    <div class="mb-4 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
@endif

<div class="grid gap-6 md:grid-cols-3">
    <div class="rounded-xl bg-white p-6 shadow">
        <h2 class="mb-3 font-semibold">Add Staff Account</h2>
        <form method="POST" action="{{ route('admin.staff.store') }}" class="space-y-3">
            @csrf
            @php $field = 'mt-1.5 block w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 shadow-sm transition focus:outline-none focus:ring-1'; @endphp
            <div>
                <label class="block text-sm font-medium text-slate-700">Name</label>
                <input name="name" value="{{ old('name') }}" required
                       class="{{ $field }} {{ $errors->has('name') ? 'border-red-400 focus:border-red-500 focus:ring-red-500' : 'border-slate-300 focus:border-slate-900 focus:ring-slate-900' }}">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required
                       class="{{ $field }} {{ $errors->has('email') ? 'border-red-400 focus:border-red-500 focus:ring-red-500' : 'border-slate-300 focus:border-slate-900 focus:ring-slate-900' }}">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">Role</label>
                <select name="role" class="{{ $field }} border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                    <option value="librarian">Librarian</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">Password</label>
                <input type="password" name="password" required
                       class="{{ $field }} {{ $errors->has('password') ? 'border-red-400 focus:border-red-500 focus:ring-red-500' : 'border-slate-300 focus:border-slate-900 focus:ring-slate-900' }}">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">Confirm Password</label>
                <input type="password" name="password_confirmation" required
                       class="{{ $field }} border-slate-300 focus:border-slate-900 focus:ring-slate-900">
            </div>
            <button class="w-full rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-800">Create Staff</button>
        </form>
    </div>

    <div class="rounded-xl bg-white p-6 shadow md:col-span-2">
        <h2 class="mb-3 font-semibold">Staff Accounts</h2>
        <table class="w-full text-sm">
            <thead class="text-left text-slate-400"><tr><th class="py-2">Name</th><th>Email</th><th>Role</th></tr></thead>
            <tbody>
                @foreach($staff as $u)
                    <tr class="border-t">
                        <td class="py-2">{{ $u->name }}</td>
                        <td>{{ $u->email }}</td>
                        <td>
                            <span class="rounded px-2 py-0.5 text-xs {{ $u->role === 'admin' ? 'bg-slate-900 text-white' : 'bg-emerald-100 text-emerald-700' }}">{{ ucfirst($u->role) }}</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
