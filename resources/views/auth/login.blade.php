@extends('layouts.app')
@section('title', 'Sign in')

@section('content')
<div class="flex min-h-[82vh] items-center justify-center">
    <div class="grid w-full max-w-4xl overflow-hidden rounded-2xl bg-card text-card-foreground shadow-xl border border-border md:grid-cols-2">

        {{-- Brand panel --}}
        <div class="relative hidden flex-col justify-between bg-sidebar p-10 text-sidebar-foreground md:flex">
            <div class="absolute -right-10 -top-10 h-40 w-40 rounded-full bg-primary/10 blur-xl"></div>
            <div class="flex items-center gap-3 z-10">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-sidebar-accent/50 ring-1 ring-sidebar-border">
                    <svg class="h-6 w-6 text-sidebar-foreground" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                </span>
                <span class="flex flex-col leading-none">
                    <span class="text-sm font-bold text-sidebar-foreground tracking-tight">Adaptive Library</span>
                    <span class="text-[9px] font-bold text-sidebar-foreground/50 tracking-widest uppercase mt-0.5">Academic Edition</span>
                </span>
            </div>

            <div class="my-10 z-10">
                <h2 class="text-2xl font-bold leading-snug font-serif">Manage your library, intelligently.</h2>
                <p class="mt-3 text-sm leading-relaxed text-sidebar-foreground/70">
                    Catalog books, track circulation, and let AI handle the busywork — from auto-cataloging to PDF catalog imports.
                </p>
                <ul class="mt-6 space-y-3.5 text-sm text-sidebar-foreground/80">
                    <li class="flex items-center gap-2.5">
                        <x-icon name="collection" class="h-4.5 w-4.5 text-sidebar-primary" />
                        <span>Books, stock & circulation in one place</span>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <x-icon name="sparkles" class="h-4.5 w-4.5 text-sidebar-primary" />
                        <span>AI auto-cataloging & recommendations</span>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <x-icon name="shield" class="h-4.5 w-4.5 text-sidebar-primary" />
                        <span>Role-based access for staff & members</span>
                    </li>
                </ul>
            </div>

            <p class="text-xs text-sidebar-foreground/50 z-10">&copy; {{ date('Y') }} Adaptive Library. All rights reserved.</p>
        </div>

        {{-- Form panel --}}
        <div class="p-8 sm:p-10" x-data="{ show: false }">
            {{-- Compact brand for mobile --}}
            <div class="mb-8 flex items-center gap-2.5 md:hidden">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary text-primary-foreground">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                </span>
                <span class="text-base font-bold text-foreground">Adaptive Library</span>
            </div>

            <h1 class="text-2xl font-bold tracking-tight text-foreground font-serif">Welcome back</h1>
            <p class="mt-1 text-sm text-muted-foreground">Sign in to continue to your dashboard.</p>

            @if ($errors->any())
                <div class="mt-5 flex items-start gap-2 rounded-xl border border-destructive/20 bg-destructive/10 px-4 py-3 text-sm font-semibold text-destructive">
                    <x-icon name="shield" class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Email address</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                           autocomplete="email" placeholder="you@example.com"
                           class="mt-1.5 block w-full rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm text-foreground placeholder:text-muted-foreground/60 shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring">
                    @error('email')<p class="mt-1 text-xs text-destructive">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Password</label>
                    <div class="relative mt-1.5">
                        <input id="password" name="password" required autocomplete="current-password" placeholder="••••••••"
                               :type="show ? 'text' : 'password'"
                               class="block w-full rounded-xl border border-input bg-background px-3.5 py-2.5 pr-10 text-sm text-foreground placeholder:text-muted-foreground/60 shadow-sm transition focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring">
                        <button type="button" @click="show = !show" tabindex="-1"
                                :aria-label="show ? 'Hide password' : 'Show password'"
                                class="absolute inset-y-0 right-0 flex items-center pr-3 text-muted-foreground hover:text-foreground">
                            <svg x-show="!show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                            </svg>
                            <svg x-show="show" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/>
                            </svg>
                        </button>
                    </div>
                    @error('password')<p class="mt-1 text-xs text-destructive">{{ $message }}</p>@enderror
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 text-sm text-muted-foreground font-semibold select-none">
                        <input type="checkbox" name="remember" class="rounded border-input text-primary focus:ring-ring"> Remember me
                    </label>
                </div>

                <button type="submit"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground shadow-sm transition hover:bg-primary/90 focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2">
                    <x-icon name="logout" class="h-4 w-4 rotate-180" />
                    Sign in
                </button>
            </form>

            <div class="mt-8 rounded-xl border border-border bg-muted p-4">
                <p class="text-xs font-bold text-foreground">Demo accounts <span class="font-normal text-muted-foreground">— password: <code class="rounded bg-background px-1 font-mono">password</code></span></p>
                <div class="mt-2.5 grid gap-1.5 text-xs text-muted-foreground font-medium">
                    <span class="font-mono">admin@library.test</span>
                    <span class="font-mono">librarian@library.test</span>
                    <span class="font-mono">alice@library.test</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
