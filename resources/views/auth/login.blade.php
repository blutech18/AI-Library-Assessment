@extends('layouts.app')
@section('title', 'Sign in')

@section('content')
<div class="flex min-h-[82vh] items-center justify-center">
    <div class="grid w-full max-w-4xl overflow-hidden rounded-2xl bg-white shadow-xl ring-1 ring-slate-200 md:grid-cols-2">

        {{-- Brand panel --}}
        <div class="relative hidden flex-col justify-between bg-slate-900 p-10 text-slate-100 md:flex">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/15">
                    <x-icon name="book" class="h-6 w-6 text-white" />
                </span>
                <span class="flex items-baseline gap-2 leading-none">
                    <span class="text-lg font-semibold tracking-tight">AI Library</span>
                    <span class="text-slate-500">—</span>
                    <span class="text-[11px] uppercase tracking-widest text-slate-400">Management System</span>
                </span>
            </div>

            <div class="my-10">
                <h2 class="text-2xl font-semibold leading-snug">Manage your library, intelligently.</h2>
                <p class="mt-3 text-sm leading-relaxed text-slate-400">
                    Catalog books, track circulation, and let AI handle the busywork — from auto-cataloging to PDF catalog imports.
                </p>
                <ul class="mt-6 space-y-3 text-sm text-slate-300">
                    <li class="flex items-center gap-2.5">
                        <x-icon name="collection" class="h-4 w-4 text-slate-400" /> Books, stock & circulation in one place
                    </li>
                    <li class="flex items-center gap-2.5">
                        <x-icon name="sparkles" class="h-4 w-4 text-slate-400" /> AI auto-cataloging & recommendations
                    </li>
                    <li class="flex items-center gap-2.5">
                        <x-icon name="shield" class="h-4 w-4 text-slate-400" /> Role-based access for staff & members
                    </li>
                </ul>
            </div>

            <p class="text-xs text-slate-500">&copy; {{ date('Y') }} AI Library. All rights reserved.</p>
        </div>

        {{-- Form panel --}}
        <div class="p-8 sm:p-10" x-data="{ show: false }">
            {{-- Compact brand for mobile --}}
            <div class="mb-8 flex items-center gap-2.5 md:hidden">
                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-900 text-white">
                    <x-icon name="book" class="h-5 w-5" />
                </span>
                <span class="text-base font-semibold">AI Library</span>
            </div>

            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Welcome back</h1>
            <p class="mt-1 text-sm text-slate-500">Sign in to continue to your dashboard.</p>

            @if ($errors->any())
                <div class="mt-5 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <x-icon name="shield" class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
                @csrf
                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700">Email address</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                           autocomplete="email" placeholder="you@example.com"
                           class="mt-1.5 block w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 shadow-sm transition focus:outline-none focus:ring-1 {{ $errors->has('email') ? 'border-red-400 focus:border-red-500 focus:ring-red-500' : 'border-slate-300 focus:border-slate-900 focus:ring-slate-900' }}">
                    @error('email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
                    <div class="relative mt-1.5">
                        <input id="password" name="password" required autocomplete="current-password" placeholder="••••••••"
                               :type="show ? 'text' : 'password'"
                               class="block w-full rounded-lg border bg-white px-3.5 py-2.5 pr-10 text-sm text-slate-900 placeholder:text-slate-400 shadow-sm transition focus:outline-none focus:ring-1 {{ $errors->has('password') ? 'border-red-400 focus:border-red-500 focus:ring-red-500' : 'border-slate-300 focus:border-slate-900 focus:ring-slate-900' }}">
                        <button type="button" @click="show = !show" tabindex="-1"
                                :aria-label="show ? 'Hide password' : 'Show password'"
                                class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-700">
                            <svg x-show="!show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                            </svg>
                            <svg x-show="show" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/>
                            </svg>
                        </button>
                    </div>
                    @error('password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-slate-900 focus:ring-slate-900"> Remember me
                    </label>
                </div>

                <button type="submit"
                        class="flex w-full items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:ring-offset-2">
                    <x-icon name="logout" class="h-4 w-4 rotate-180" />
                    Sign in
                </button>
            </form>

            <div class="mt-8 rounded-lg border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs font-semibold text-slate-600">Demo accounts <span class="font-normal text-slate-400">— password: <code class="rounded bg-slate-200 px-1">password</code></span></p>
                <div class="mt-2 grid gap-1 text-xs text-slate-500">
                    <span>admin@library.test</span>
                    <span>librarian@library.test</span>
                    <span>alice@library.test</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
