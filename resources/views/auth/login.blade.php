@extends('layouts.app')
@section('title', 'Sign in')

@section('content')
<div class="absolute inset-0 flex flex-col md:flex-row h-screen w-screen m-0 p-0 bg-background">

    {{-- Left side image cover (50% width on desktop) --}}
    <div class="relative hidden md:flex md:w-1/2 min-h-full flex-col justify-between p-12 text-white bg-cover bg-center"
         style="background-image: linear-gradient(to bottom, rgba(15, 23, 42, 0.35), rgba(15, 23, 42, 0.75)), url('https://images.unsplash.com/photo-1521587760476-6c12a4b040da?auto=format&fit=crop&q=80&w=1200');">
        
        {{-- Top header inside image --}}
        <div class="flex items-center justify-between z-10 w-full">
            <span class="text-xl font-extrabold tracking-tight text-white">AdaptiveLibrary</span>
        </div>

        {{-- Bottom caption inside image --}}
        <div class="z-10 w-full mt-auto">
            <h2 class="text-3xl font-bold leading-tight font-serif text-white">Inspiring Excellence Through Learning</h2>
            <p class="mt-2 text-sm text-white/70">Access thousands of academic resources and smart cataloging tools.</p>
            <div class="mt-6 flex gap-1.5">
                <span class="h-1 w-6 rounded-full bg-white"></span>
                <span class="h-1 w-2 rounded-full bg-white/30"></span>
                <span class="h-1 w-2 rounded-full bg-white/30"></span>
            </div>
        </div>
    </div>

    {{-- Right side form panel (50% width on desktop, 100% on mobile) --}}
    <div class="w-full md:w-1/2 h-full bg-card text-card-foreground flex flex-col justify-start md:justify-center px-4 sm:px-6 md:px-10 lg:px-16 py-4 sm:py-6 md:py-10 overflow-y-auto">
        <div class="w-full max-w-md mx-auto">
            {{-- Mobile branding --}}
            <div class="flex md:hidden items-center justify-between mb-6 sm:mb-8">
                <span class="text-base sm:text-lg font-extrabold tracking-tight text-foreground">AdaptiveLibrary</span>
            </div>

            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-foreground font-serif">Sign in</h1>
            <p class="mt-1 text-sm text-muted-foreground">Welcome back! Access your dashboard.</p>

            @if ($errors->any())
                <div class="mt-5 flex items-start gap-2 rounded-xl border border-destructive/20 bg-destructive/10 px-4 py-3 text-sm font-semibold text-destructive">
                    <x-icon name="shield" class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="mt-6 sm:mt-8 space-y-4 sm:space-y-5">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Email address</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                           autocomplete="email" placeholder="you@example.com"
                           class="mt-1.5 block w-full rounded-lg sm:rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 sm:px-4 py-2.5 sm:py-3 text-sm text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:border-[#004C6D] focus:ring-1 focus:ring-[#004C6D] focus:outline-none shadow-sm transition">
                    @error('email')<p class="mt-1 text-xs text-destructive">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Password</label>
                    <div class="relative mt-1.5" x-data="{ show: false }">
                        <input id="password" name="password" required autocomplete="current-password" placeholder="••••••••"
                               :type="show ? 'text' : 'password'"
                               class="block w-full rounded-lg sm:rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 sm:px-4 py-2.5 sm:py-3 pr-9 sm:pr-11 text-sm text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:border-[#004C6D] focus:ring-1 focus:ring-[#004C6D] focus:outline-none shadow-sm transition">
                        <button type="button" @click="show = !show" tabindex="-1"
                                :aria-label="show ? 'Hide password' : 'Show password'"
                                class="absolute inset-y-0 right-0 flex items-center pr-2.5 sm:pr-3.5 text-muted-foreground hover:text-foreground">
                            <svg x-show="!show" class="h-4 w-4 sm:h-5 sm:w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                            </svg>
                            <svg x-show="show" x-cloak class="h-4 w-4 sm:h-5 sm:w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/>
                            </svg>
                        </button>
                    </div>
                    @error('password')<p class="mt-1 text-xs text-destructive">{{ $message }}</p>@enderror
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 text-xs sm:text-sm text-muted-foreground font-semibold select-none">
                        <input type="checkbox" name="remember" class="rounded border-input text-primary focus:ring-ring"> Remember me
                    </label>
                </div>

                <button type="submit"
                        class="flex w-full items-center justify-center gap-2 rounded-lg sm:rounded-xl bg-primary px-4 py-2.5 sm:py-3 text-sm font-semibold text-primary-foreground shadow-sm transition hover:bg-primary/90 focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2">
                    Sign in
                </button>

                {{-- Guest access --}}
                <div class="relative my-2 sm:my-3 flex items-center">
                    <div class="flex-1 border-t border-border"></div>
                    <span class="mx-2 sm:mx-3 text-[9px] sm:text-[10px] font-bold text-muted-foreground uppercase tracking-widest">or</span>
                    <div class="flex-1 border-t border-border"></div>
                </div>

                <a href="{{ route('books.index') }}"
                   class="flex w-full items-center justify-center gap-2 rounded-lg sm:rounded-xl border border-border bg-card px-4 py-2.5 sm:py-3 text-sm font-semibold text-muted-foreground shadow-sm transition hover:bg-accent hover:text-foreground focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2">
                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    Continue as Guest
                </a>
            </form>

            <div class="mt-4 sm:mt-6 text-center text-xs sm:text-sm">
                <span class="text-muted-foreground">Don't have an account?</span>
                <a href="{{ route('register') }}" class="ml-1 sm:ml-1.5 font-bold text-primary hover:underline">Register now</a>
            </div>
        </div>
    </div>

</div>
@endsection
