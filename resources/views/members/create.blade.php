@extends('layouts.app')
@section('title', 'Add Member Account')

@section('content')
<div class="mb-4">
    <a href="{{ route('members.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-muted-foreground hover:text-[#2f54eb] transition">
        &larr; Back to members
    </a>
</div>

<div class="mb-6 flex items-start gap-3">
    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
        <x-icon name="users" class="h-5 w-5" />
    </span>
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-foreground">Add Member Account</h1>
        <p class="text-sm text-muted-foreground">Create a new library member profile and a sign-in account in one step.</p>
    </div>
</div>

@php
    $field = 'mt-1.5 block w-full rounded-xl border border-input bg-background text-foreground placeholder:text-muted-foreground/60 px-3.5 py-2.5 text-sm shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring';
@endphp

@if($errors->any())
    <div class="mb-4 rounded-xl border border-red-200 dark:border-red-900/30 bg-red-50 dark:bg-red-900/20 px-4 py-3 text-sm font-semibold text-red-700 dark:text-red-400">{{ $errors->first() }}</div>
@endif

<div class="max-w-3xl rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm">
    <div class="mb-5">
        <h2 class="text-base font-bold text-foreground tracking-tight">Member Login Details</h2>
        <p class="mt-1 text-xs text-muted-foreground">The member will use this email and password to log in.</p>
    </div>

    <form method="POST" action="{{ route('members.store') }}" class="grid gap-4 md:grid-cols-2">
        @csrf
        <div class="md:col-span-2">
            <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Full name</label>
            <input name="name" value="{{ old('name') }}" required class="{{ $field }}">
        </div>
        <div>
            <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Email</label>
            <input type="email" name="email" value="{{ old('email') }}" required class="{{ $field }}">
        </div>
        <div>
            <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Membership expiry</label>
            <input type="date" name="membership_expires_at" value="{{ old('membership_expires_at') }}" class="{{ $field }}">
        </div>
        <div>
            <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Temporary password</label>
            <input type="password" name="password" required class="{{ $field }}">
        </div>
        <div>
            <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Confirm password</label>
            <input type="password" name="password_confirmation" required class="{{ $field }}">
        </div>
        <div class="md:col-span-2 flex justify-end gap-3 pt-2">
            <a href="{{ route('members.index') }}" class="rounded-xl border border-border px-4 py-2.5 text-sm font-semibold text-foreground transition hover:bg-muted">Cancel</a>
            <button class="rounded-xl bg-primary text-primary-foreground px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:opacity-90">Create Member Account</button>
        </div>
    </form>
</div>
@endsection
