@extends('layouts.app')
@section('title', 'Register')

@section('content')
<div class="fixed inset-0 z-50 flex flex-col md:flex-row min-h-screen w-screen overflow-hidden bg-background">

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
                <span class="h-1 w-2 rounded-full bg-white/30"></span>
                <span class="h-1 w-6 rounded-full bg-white"></span>
                <span class="h-1 w-2 rounded-full bg-white/30"></span>
            </div>
        </div>
    </div>

    {{-- Right side form panel (50% width on desktop, 100% on mobile) --}}
    <div class="w-full md:w-1/2 min-h-full bg-card text-card-foreground flex flex-col justify-center px-6 sm:px-16 md:px-20 lg:px-32 py-12 overflow-y-auto">
        <div class="w-full max-w-md mx-auto">
            {{-- Mobile branding --}}
            <div class="flex md:hidden items-center justify-between mb-8">
                <span class="text-lg font-extrabold tracking-tight text-foreground">AdaptiveLibrary</span>
            </div>

            <h1 class="text-3xl font-bold tracking-tight text-foreground font-serif">Create an account</h1>
            <p class="mt-1 text-sm text-muted-foreground">Register as a member to start borrowing.</p>

            @if ($errors->any())
                <div class="mt-5 flex items-start gap-2 rounded-xl border border-destructive/20 bg-destructive/10 px-4 py-3 text-sm font-semibold text-destructive">
                    <x-icon name="shield" class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-4">
                @csrf
                <div>
                    <label for="name" class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Full Name</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus
                           placeholder="John Doe"
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-4 py-3 text-sm text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:border-[#004C6D] focus:ring-1 focus:ring-[#004C6D] focus:outline-none shadow-sm transition">
                    @error('name')<p class="mt-1 text-xs text-destructive">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="email" class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Email address</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required
                           autocomplete="email" placeholder="you@example.com"
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-4 py-3 text-sm text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:border-[#004C6D] focus:ring-1 focus:ring-[#004C6D] focus:outline-none shadow-sm transition">
                    @error('email')<p class="mt-1 text-xs text-destructive">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Password</label>
                    <input id="password" type="password" name="password" required placeholder="••••••••"
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-4 py-3 text-sm text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:border-[#004C6D] focus:ring-1 focus:ring-[#004C6D] focus:outline-none shadow-sm transition">
                    @error('password')<p class="mt-1 text-xs text-destructive">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-muted-foreground uppercase tracking-wider">Confirm Password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required placeholder="••••••••"
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-4 py-3 text-sm text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:border-[#004C6D] focus:ring-1 focus:ring-[#004C6D] focus:outline-none shadow-sm transition">
                </div>

                <button type="submit"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-primary px-4 py-3 text-sm font-semibold text-primary-foreground shadow-sm transition hover:bg-primary/90 focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 mt-2">
                    Create account
                </button>
            </form>

            <div class="mt-8 text-center text-sm">
                <span class="text-muted-foreground">Already have an account?</span>
                <a href="{{ route('login') }}" class="ml-1.5 font-bold text-primary hover:underline">Log in</a>
            </div>
        </div>
    </div>

</div>
@endsection
