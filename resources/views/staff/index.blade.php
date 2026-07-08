@extends('layouts.app')
@section('title', 'Staff Management')

@section('content')
<div class="mb-6 flex items-start gap-3">
    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
        <x-icon name="shield" class="h-5 w-5" />
    </span>
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-foreground dark:text-slate-100">Staff Management</h1>
        <p class="text-sm text-muted-foreground">Admin-only. Create and review admin and librarian accounts.</p>
    </div>
</div>

@if(session('status'))
    <div class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-700">{{ session('status') }}</div>
@endif
@if($errors->any())
    <div class="mb-4 rounded-xl border border-red-200 dark:border-red-900/30 bg-red-50 dark:bg-red-900/20 px-4 py-3 text-sm font-semibold text-red-700 dark:text-red-400">{{ $errors->first() }}</div>
@endif

<div class="grid gap-6 md:grid-cols-3">
    
    {{-- Add Staff Form --}}
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm transition duration-250">
        <h2 class="mb-4 text-base font-bold text-foreground dark:text-slate-200 tracking-tight">Add Staff Account</h2>
        <form method="POST" action="{{ route('admin.staff.store') }}" class="space-y-4">
            @csrf
            @php $field = 'mt-1.5 block w-full rounded-xl border border-input bg-background text-foreground placeholder:text-muted-foreground/60 px-3.5 py-2.5 text-sm text-slate-900 dark:text-slate-100 placeholder:text-muted-foreground dark:placeholder:text-muted-foreground shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring'; @endphp
            <div>
                <label class="block text-xs font-bold text-slate-550 dark:text-muted-foreground uppercase tracking-wider">Name</label>
                <input name="name" value="{{ old('name') }}" required
                       class="{{ $field }} {{ $errors->has('name') ? 'border-red-400 focus:border-red-500 focus:ring-red-500' : '' }}">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-550 dark:text-muted-foreground uppercase tracking-wider">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required
                       class="{{ $field }} {{ $errors->has('email') ? 'border-red-400 focus:border-red-500 focus:ring-red-500' : '' }}">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-550 dark:text-muted-foreground uppercase tracking-wider">Role</label>
                <select name="role" class="{{ $field }}">
                    <option value="librarian">Librarian</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-550 dark:text-muted-foreground uppercase tracking-wider">Password</label>
                <input type="password" name="password" required
                       class="{{ $field }} {{ $errors->has('password') ? 'border-red-400 focus:border-red-500 focus:ring-red-500' : '' }}">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-550 dark:text-muted-foreground uppercase tracking-wider">Confirm Password</label>
                <input type="password" name="password_confirmation" required
                       class="{{ $field }}">
            </div>
            <button class="w-full rounded-xl bg-primary text-primary-foreground px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-500/10 transition hover:opacity-90">Create Staff</button>
        </form>
    </div>

    {{-- Staff Accounts List --}}
    <div class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm md:col-span-2 transition duration-250 min-w-0">
        <h2 class="mb-4 text-base font-bold text-foreground dark:text-slate-200 tracking-tight">Staff Accounts</h2>
        <div class="overflow-x-auto">
            <table class="library-data-table w-full text-sm">
                <thead class="bg-muted text-muted-foreground text-left text-xs font-bold uppercase tracking-wider text-muted-foreground border-b border-border">
                    <tr>
                        <th class="px-4 py-3">Name</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3">Role</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border dark:divide-slate-750">
                    @foreach($staff as $u)
                        <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-700/20 transition">
                            <td class="px-4 py-4 font-bold text-foreground dark:text-slate-200">{{ $u->name }}</td>
                            <td class="px-4 py-4 text-foreground/80 dark:text-muted-foreground">{{ $u->email }}</td>
                            <td class="px-4 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider 
                                    {{ $u->role === 'admin' 
                                        ? 'bg-slate-900 dark:bg-slate-700 text-white' 
                                        : 'bg-emerald-50 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 ring-1 ring-inset ring-emerald-600/10 dark:ring-emerald-400/20' }}">
                                    {{ ucfirst($u->role) }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
