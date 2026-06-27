<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'AI Library')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>[x-cloak]{display:none !important;}</style>
    <script>
        // Same-origin API helper using the session (Sanctum stateful) + CSRF.
        window.api = async function (url, options = {}) {
            const opts = Object.assign({ headers: {}, credentials: 'same-origin' }, options);
            opts.headers = Object.assign({
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                'X-Requested-With': 'XMLHttpRequest',
            }, opts.headers);
            if (opts.body && !(opts.body instanceof FormData) && typeof opts.body === 'object') {
                opts.headers['Content-Type'] = 'application/json';
                opts.body = JSON.stringify(opts.body);
            }
            const res = await fetch('/api/v1' + url, opts);
            const data = res.status === 204 ? null : await res.json().catch(() => null);
            return { ok: res.ok, status: res.status, data };
        };
    </script>
</head>
<body class="h-full text-slate-800">
@auth
<div x-data="{ logoutOpen: false }">
    {{-- Top bar: brand, profile, logout --}}
    <div class="border-b border-slate-800 bg-slate-900 text-slate-100">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-white/10 ring-1 ring-white/15">
                    <x-icon name="book" class="h-5 w-5 text-white" />
                </span>
                <span class="flex items-baseline gap-2 whitespace-nowrap leading-none">
                    <span class="text-base font-semibold tracking-tight">AI Library</span>
                    <span class="hidden text-slate-500 sm:inline" aria-hidden="true">—</span>
                    <span class="hidden text-[11px] uppercase tracking-widest text-slate-400 sm:inline">Management System</span>
                </span>
            </a>

            <div class="flex items-center gap-4">
                <div class="hidden items-center gap-2.5 sm:flex">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-700 text-xs font-semibold uppercase text-slate-200">
                        {{ \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->map(fn($p) => mb_substr($p,0,1))->take(2)->implode('') }}
                    </span>
                    <span class="whitespace-nowrap text-sm font-medium leading-none">{{ auth()->user()->name }}</span>
                </div>
                <div class="h-6 w-px bg-slate-700" aria-hidden="true"></div>
                <button @click="logoutOpen = true" title="Logout" aria-label="Logout"
                        class="text-slate-300 transition hover:text-white">
                    <x-icon name="logout" class="h-5 w-5" />
                </button>
            </div>
        </div>
    </div>

    {{-- Second bar: page navigation --}}
    <nav class="border-b border-slate-200 bg-white shadow-sm">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
            <div class="flex h-12 items-center gap-1 overflow-x-auto">
                @php
                    $nav = [['dashboard', 'Dashboard', 'home']];
                    $nav[] = ['books.index', 'Catalog', 'collection'];
                    if (auth()->user()->isStaff()) {
                        $nav[] = ['borrows.index', 'Borrows', 'borrows'];
                        $nav[] = ['members.index', 'Members', 'users'];
                        $nav[] = ['catalog.import', 'PDF Import', 'import'];
                    }
                    if (auth()->user()->isAdmin()) {
                        $nav[] = ['admin.staff', 'Staff', 'shield'];
                    }
                    if (auth()->user()->isMember()) {
                        $nav[] = ['recommendations', 'For You', 'sparkles'];
                    }
                @endphp
                @foreach($nav as [$routeName, $label, $icon])
                    @php $active = request()->routeIs($routeName) || request()->routeIs($routeName.'.*'); @endphp
                    <a href="{{ route($routeName) }}"
                       class="flex shrink-0 items-center gap-1.5 border-b-2 px-3 py-3 text-sm font-medium transition
                              {{ $active
                                  ? 'border-slate-900 text-slate-900'
                                  : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800' }}">
                        <x-icon :name="$icon" class="h-4 w-4" />
                        <span>{{ $label }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </nav>

    {{-- Logout confirmation modal --}}
    <div x-show="logoutOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
        <div class="absolute inset-0 bg-slate-900/60" @click="logoutOpen = false"></div>
        <div class="relative w-full max-w-sm rounded-xl bg-white p-6 text-slate-800 shadow-xl"
             x-transition @keydown.escape.window="logoutOpen = false">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-600">
                    <x-icon name="logout" class="h-5 w-5" />
                </span>
                <div>
                    <h3 class="text-base font-semibold">Sign out</h3>
                    <p class="mt-1 text-sm text-slate-500">Are you sure you want to end your session?</p>
                </div>
            </div>
            <div class="mt-6 flex justify-end gap-2">
                <button @click="logoutOpen = false"
                        class="rounded-md border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Cancel
                </button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="flex items-center gap-1.5 rounded-md bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700">
                        <x-icon name="logout" class="h-4 w-4" />
                        Sign out
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endauth

<main class="mx-auto max-w-7xl px-4 py-8">
    @yield('content')
</main>
</body>
</html>
