<!DOCTYPE html>
<html lang="en" class="h-full bg-background">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Bleu Open Library</title>
    <script>
        if (localStorage.getItem('darkMode') === 'true') {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
    
    <!-- Google Fonts: AdaptiveHub typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
        
        :root {
            --radius: .75rem;
            --background: #F7F8FB;
            --foreground: #111827;
            --card: #FFFFFF;
            --card-foreground: #111827;
            --popover: #FFFFFF;
            --popover-foreground: #111827;
            --primary: #234EF4;
            --primary-foreground: #FFFFFF;
            --secondary: #EEF2FF;
            --secondary-foreground: #2755D8;
            --muted: #F0F2F5;
            --muted-foreground: #4B5563;
            --accent: #EEF2FF;
            --accent-foreground: #234EF4;
            --destructive: #EF4444;
            --destructive-foreground: #FFFFFF;
            --border: #E5E7EB;
            --input: #E5E7EB;
            --ring: #234EF4;
            --success: #22C55E;
            --success-foreground: #FFFFFF;
            --warning: #F59E0B;
            --warning-foreground: #111827;
            --info: #3291C1;
            --info-foreground: #FFFFFF;
            
            --sidebar: #FFFFFF;
            --sidebar-foreground: #4B5563;
            --sidebar-primary: #2A54FF;
            --sidebar-primary-foreground: #FFFFFF;
            --sidebar-accent: #234EF4;
            --sidebar-accent-foreground: #FFFFFF;
            --sidebar-border: #E5E7EB;
            --sidebar-ring: #4F6BFF;
        }

        .dark {
            --background:           oklch(10.5% .04 265);
            --foreground:           oklch(97%   .005 265);

            --card:                 oklch(17%  .04 265);
            --card-foreground:      oklch(97%  .005 265);

            --popover:              oklch(22%  .04 265);
            --popover-foreground:   oklch(97%  .005 265);

            --primary:              oklch(64%  .22  264);
            --primary-foreground:   oklch(99%  .003 264);

            --secondary:            oklch(25%  .04  265);
            --secondary-foreground: oklch(90%  .01  265);

            --muted:                oklch(23%  .04  265);
            --muted-foreground:     oklch(65%  .025 265);

            --accent:               oklch(25%  .055 265);
            --accent-foreground:    oklch(90%  .01  265);

            --destructive:          oklch(62%  .19  22);
            --destructive-foreground: oklch(98% .003 265);
            --border:               oklch(100% 0 0 / 0.11);
            --input:                oklch(100% 0 0 / 0.14);
            --ring:                 oklch(64%  .22  264);
            
            --success:              oklch(62%  .18  150);
            --success-foreground:   oklch(98%  .003 265);
            --warning:              oklch(78%  .16  85);
            --warning-foreground:   oklch(15%  .02  85);
            --info:                 oklch(64%  .18  240);
            --info-foreground:      oklch(99%  .003 264);

            --sidebar:              oklch(14%  .045 265);
            --sidebar-foreground:   oklch(99%  .003 264);
            --sidebar-primary:      oklch(64%  .22  264);
            --sidebar-primary-foreground: oklch(99% .003 264);
            --sidebar-accent:       oklch(100% 0 0 / 0.15);
            --sidebar-accent-foreground: oklch(100% 0 0);
            --sidebar-border:       oklch(100% 0 0 / 0.08);
            --sidebar-ring:         oklch(64%  .22  264);
        }

        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        
        /* Custom scrollbar styles */
        ::-webkit-scrollbar {
            width: 10px;
            height: 10px;
        }
        ::-webkit-scrollbar-track {
            background: transparent;
        }
        ::-webkit-scrollbar-thumb {
            background: rgba(156, 163, 175, 0.35);
            border-radius: 8px;
            border: 2.5px solid transparent;
            background-clip: padding-box;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: rgba(156, 163, 175, 0.55);
            border: 2.5px solid transparent;
            background-clip: padding-box;
        }
        .dark ::-webkit-scrollbar-thumb {
            background: rgba(156, 163, 175, 0.2);
            border: 2.5px solid transparent;
            background-clip: padding-box;
        }
        .dark ::-webkit-scrollbar-thumb:hover {
            background: rgba(156, 163, 175, 0.4);
            border: 2.5px solid transparent;
            background-clip: padding-box;
        }
        
        /* Firefox scrollbar styles */
        * {
            scrollbar-width: thin;
            scrollbar-color: rgba(156, 163, 175, 0.35) transparent;
        }
        .dark * {
            scrollbar-color: rgba(156, 163, 175, 0.2) transparent;
        }

        .library-card { border: 1px solid var(--border); border-radius: 12px; background: var(--card); box-shadow: 0 3px 10px rgba(0,0,0,.06); }
        .dark .library-card { box-shadow: 0 0 0 1px rgba(255,255,255,0.05), 0 4px 14px rgba(0,0,0,0.5); }
        .library-chip { display: inline-flex; align-items: center; gap: .25rem; border-radius: 999px; padding: .375rem .625rem; font-size: 12px; font-weight: 700; line-height: 1; }
        .library-action { display: inline-flex; min-height: 44px; align-items: center; justify-content: center; gap: .5rem; border-radius: 12px; background: var(--primary); color: var(--primary-foreground); padding: .625rem 1rem; font-size: 13px; font-weight: 700; transition: .18s ease; }
        .library-action:hover { background: #2755D8; }
        .font-serif { font-family: 'Plus Jakarta Sans', sans-serif !important; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .library-table-wrap { width: 100%; overflow-x: auto; overscroll-behavior-x: contain; }
        .library-data-table { width: 100%; border-collapse: collapse; table-layout: auto; }
        .library-data-table th,
        .library-data-table td { vertical-align: middle; }
        .library-data-table th { white-space: nowrap; }
        .library-data-table td { overflow-wrap: anywhere; }
        .library-data-table td :is(a, span, p, div) { min-width: 0; }
        .library-data-table td [class*="inline-flex"] { vertical-align: middle; }
        .library-data-table .table-actions,
        .library-data-table td.table-actions { white-space: nowrap; text-align: right; }
        .library-data-table thead,
        .library-data-table tbody,
        .library-data-table tr,
        .library-data-table th,
        .library-data-table td { border-color: transparent !important; }
        .library-data-table > :not([hidden]) ~ :not([hidden]),
        .library-data-table tbody > :not([hidden]) ~ :not([hidden]) {
            --tw-divide-opacity: 0 !important;
            border-color: transparent !important;
        }

        .dark .dark\:blueprint-bg {
            background-image:
                url("data:image/svg+xml,%3Csvg width='40' height='40' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M40 0v40H0' fill='none' stroke='rgba(255,255,255,0.07)' stroke-width='1'/%3E%3C/svg%3E"),
                linear-gradient(145deg, hsl(228,100%,59%) 0%, hsl(228,80%,42%) 45%, hsl(228,72%,22%) 100%) !important;
            background-size: 40px 40px, 100% 100% !important;
            background-color: transparent !important;
            border-color: rgba(255, 255, 255, 0.1) !important;
            color: white !important;
        }
        .dark .dark\:blueprint-bg .text-muted-foreground {
            color: rgba(255, 255, 255, 0.7) !important;
        }
        .dark .dark\:blueprint-bg .text-foreground {
            color: #ffffff !important;
        }
        .dark .dark\:blueprint-bg .text-sidebar-foreground\/75 {
            color: rgba(255, 255, 255, 0.9) !important;
        }

        select {
            appearance: none;
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3E%3Cpath stroke='%2394a3b8' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m6 8 4 4 4-4'/%3E%3C/svg%3E");
            background-position: right 0.75rem center;
            background-repeat: no-repeat;
            background-size: 1.25rem 1.25rem;
            padding-right: 2.5rem !important;
        }

        /* AdaptiveHub Motion Utilities */
        .motion-tap-scale:active, .library-action:active { transform: scale(0.95); transition: transform 150ms cubic-bezier(0.215, 0.61, 0.355, 1); }
        .motion-tap-scale-nav:active { transform: scale(0.90); transition: transform 150ms cubic-bezier(0.215, 0.61, 0.355, 1); }
        .motion-page-push { animation: pagePush 220ms cubic-bezier(0.25, 0.46, 0.45, 0.94) forwards; }
        .motion-fade-up { animation: fadeUp 220ms ease-out forwards; }
        .motion-fade-up-stagger { opacity: 0; animation: fadeUp 220ms ease-out forwards; }

        @keyframes pagePush {
            0% { opacity: 0; transform: translateX(20px); }
            100% { opacity: 1; transform: translateX(0); }
        }

        @keyframes heartPop {
            0%   { transform: scale(1); }
            50%  { transform: scale(1.35); }
            100% { transform: scale(1); }
        }
    </style>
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

        // Dark mode tailwind config helper. Keep this safe if the CDN times out.
        window.tailwind = window.tailwind || {};
        window.tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        border: "var(--border)",
                        input: "var(--input)",
                        ring: "var(--ring)",
                        background: "var(--background)",
                        foreground: "var(--foreground)",
                        primary: {
                            DEFAULT: "var(--primary)",
                            foreground: "var(--primary-foreground)",
                        },
                        secondary: {
                            DEFAULT: "var(--secondary)",
                            foreground: "var(--secondary-foreground)",
                        },
                        destructive: {
                            DEFAULT: "var(--destructive)",
                            foreground: "var(--destructive-foreground)",
                        },
                        muted: {
                            DEFAULT: "var(--muted)",
                            foreground: "var(--muted-foreground)",
                        },
                        accent: {
                            DEFAULT: "var(--accent)",
                            foreground: "var(--accent-foreground)",
                        },
                        popover: {
                            DEFAULT: "var(--popover)",
                            foreground: "var(--popover-foreground)",
                        },
                        card: {
                            DEFAULT: "var(--card)",
                            foreground: "var(--card-foreground)",
                        },
                        sidebar: {
                            DEFAULT: "var(--sidebar)",
                            foreground: "var(--sidebar-foreground)",
                            primary: "var(--sidebar-primary)",
                            'primary-foreground': "var(--sidebar-primary-foreground)",
                            accent: "var(--sidebar-accent)",
                            'accent-foreground': "var(--sidebar-accent-foreground)",
                            border: "var(--sidebar-border)",
                            ring: "var(--sidebar-ring)",
                        },
                    },
                    borderRadius: {
                        lg: "var(--radius)",
                        md: "calc(var(--radius) - 2px)",
                        sm: "calc(var(--radius) - 4px)",
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                        serif: ['Plus Jakarta Sans', 'sans-serif'],
                    },
                    transitionDuration: {
                        'instant': '100ms',
                        'press': '150ms',
                        'quick': '200ms',
                        'standard': '250ms',
                        'emphasis': '400ms',
                        'progress': '700ms',
                    },
                    transitionTimingFunction: {
                        'academic': 'cubic-bezier(0.25, 0.46, 0.45, 0.94)',
                        'ease-out-cubic': 'cubic-bezier(0.215, 0.61, 0.355, 1)',
                        'ease-out-back': 'cubic-bezier(0.175, 0.885, 0.32, 1.275)',
                    },
                    animation: {
                        'fade-up': 'fadeUp 220ms ease-out forwards',
                        'pulse-ambient': 'pulseAmbient 1600ms ease-in-out infinite',
                        'shimmer': 'shimmer 1500ms ease infinite',
                    },
                    keyframes: {
                        fadeUp: {
                            '0%': { opacity: '0', transform: 'translateY(12px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' },
                        },
                        pulseAmbient: {
                            '0%, 100%': { opacity: '1', transform: 'scale(1)' },
                            '50%': { opacity: '0.8', transform: 'scale(0.98)' },
                        },
                        shimmer: {
                            '0%': { backgroundPosition: '-1000px 0' },
                            '100%': { backgroundPosition: '1000px 0' },
                        }
                    }
                }
            }
        };
    </script>
</head>
<body class="h-full text-foreground antialiased bg-background transition-colors duration-250">

@php
    // Determine if this is an auth-only page (login, register) that should use the simple centered layout
    $isAuthPage = request()->routeIs('login') || request()->routeIs('register');
    $isGuest    = !auth()->check();
    $user       = auth()->user();
    if (!$isGuest) {
        $userIdCode  = $user->isMember() && $user->member
            ? $user->member->member_code
            : 'ST-' . str_pad($user->id, 5, '0', STR_PAD_LEFT);
        $userRoleName = strtoupper($user->role);
        $chatUnreadCount = \App\Models\ChatThread::query()
            ->whereHas('messages', fn ($query) => $query
                ->whereNull('read_at')
                ->where('sender_id', '!=', $user->id))
            ->when(! $user->isStaff(), fn ($query) => $query->where('member_id', $user->member?->id))
            ->count();

        if ($user->isMember() && $user->member && request()->routeIs('member.dashboard')) {
            $member = $user->member;
            $outstandingFine = $member->live_fine_total;
            $activeBorrows = $member->activeBorrows()
                ->with('book')
                ->latest('borrowed_at')
                ->get();
            $activeBorrowsCount = $activeBorrows->count();

            $memberHeaderAlerts = [];

            // 1. Currently Borrowed Book
            $currentBorrow = $activeBorrows->first();
            $memberHeaderAlerts[] = [
                'type' => 'borrowed',
                'eyebrow' => 'Currently Borrowed Book',
                'value' => $currentBorrow?->book?->title ?? 'None',
                'details' => $activeBorrowsCount > 0 
                    ? [
                        $activeBorrowsCount === 1 ? '1 currently borrowed book' : $activeBorrowsCount . ' currently borrowed books',
                        'Tap to open history',
                      ]
                    : [
                        'No active borrows',
                        'Tap to open history',
                      ],
                'title' => $activeBorrowsCount > 0 
                    ? ($currentBorrow?->book?->title ?? 'Borrowed item')
                    : 'No active borrows',
                'class' => 'border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200',
                'icon' => 'book',
                'icon_class' => 'border-slate-200 bg-slate-100 text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300',
            ];

            // 2. Total Fine
            $memberHeaderAlerts[] = [
                'type' => 'fine',
                'eyebrow' => 'Total Fine',
                'value' => '₱' . number_format($outstandingFine, 2),
                'details' => $outstandingFine > 0
                    ? [
                        'Outstanding fines',
                        'Unpaid balance',
                      ]
                    : [
                        'No outstanding fines',
                        'Account clear',
                      ],
                'title' => $outstandingFine > 0 ? 'Unpaid fines' : 'No outstanding fines',
                'class' => $outstandingFine > 0
                    ? 'border-amber-400 bg-amber-200/95 text-amber-950 shadow-sm shadow-amber-500/10'
                    : 'border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200',
                'icon' => 'currency',
                'icon_class' => $outstandingFine > 0
                    ? 'border-amber-300 bg-amber-100 text-amber-700 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-300'
                    : 'border-slate-200 bg-slate-100 text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300',
            ];

            // 3. Account Risk Level
            $riskLevel = $member->risk_level ?: 'low';
            $riskValue = match($riskLevel) {
                'high' => 'High Risk',
                'medium' => 'Medium Risk',
                default => 'Low Risk',
            };
            
            $riskClass = 'border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
            $riskIconClass = 'border-slate-200 bg-slate-100 text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300';
            $riskDetails = ['Low risk status', 'Account in good standing'];
            $riskTitle = 'Your borrowing privileges are active';

            if ($riskLevel === 'high') {
                $riskClass = 'border-rose-300 bg-rose-50 text-rose-700 dark:border-rose-900/40 dark:bg-rose-950/30 dark:text-rose-300';
                $riskIconClass = 'border-rose-200 bg-rose-50 text-rose-600 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300';
                $riskDetails = ['High risk status', 'Borrowing limited'];
                $riskTitle = 'Limited borrowing privileges due to your risk status';
            } elseif ($riskLevel === 'medium') {
                $riskClass = 'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-900/40 dark:bg-amber-950/30 dark:text-amber-300';
                $riskIconClass = 'border-amber-300 bg-amber-100 text-amber-700 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-300';
                $riskDetails = ['Medium risk status', 'Borrowing monitored'];
                $riskTitle = 'Monitored borrowing privileges';
            }

            $memberHeaderAlerts[] = [
                'type' => 'risk',
                'eyebrow' => 'Account Risk Level',
                'value' => $riskValue,
                'details' => $riskDetails,
                'title' => $riskTitle,
                'class' => $riskClass,
                'icon' => 'warning',
                'icon_class' => $riskIconClass,
            ];
        }
    }
@endphp

@if($isAuthPage)

{{-- Simple centered layout for login/register --}}
<div class="min-h-screen bg-background text-foreground transition-colors duration-250">
    @yield('content')
</div>

@else
{{-- Full sidebar layout for catalog/book pages (works for both guests and authenticated users) --}}
<div x-data="{
    sidebarCollapsed: false,
    mobileSidebarOpen: false,
    logoutOpen: false,
    notificationsOpen: false,
    roleMenuOpen: false,
    darkMode: localStorage.getItem('darkMode') === 'true',
    unreadCount: {{ auth()->check() ? auth()->user()->unreadNotifications->count() : 0 }},
    init() {
        if (this.darkMode) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    },
    toggleDarkMode() {
        this.darkMode = !this.darkMode;
        localStorage.setItem('darkMode', this.darkMode);
        if (this.darkMode) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    },
    async markAllRead() {
        const res = await fetch('{{ route('notifications.read') }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                'Accept': 'application/json'
            }
        });
        if (res.ok) {
            this.unreadCount = 0;
            document.getElementById('notif-badge')?.remove();
            const list = document.getElementById('notif-list');
            if (list) {
                list.innerHTML = '<p class=\'text-xs text-muted-foreground py-3 text-center dark:text-muted-foreground\'>No notifications</p>';
            }
        }
    }
}" class="flex h-screen overflow-hidden bg-background text-foreground transition-colors duration-250">
    
    <!-- Sidebar for Mobile (Overlay) -->
    <div x-show="mobileSidebarOpen" x-cloak class="fixed inset-0 z-40 flex md:hidden" role="dialog" aria-modal="true">
        <div x-show="mobileSidebarOpen" x-transition:enter="transition-opacity ease-linear duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition-opacity ease-linear duration-300" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 bg-slate-900/80" @click="mobileSidebarOpen = false"></div>

        <div x-show="mobileSidebarOpen" x-transition:enter="transition ease-in-out duration-300 transform" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0" x-transition:leave="transition ease-in-out duration-300 transform" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full" class="relative flex w-full max-w-xs flex-1 flex-col bg-sidebar dark:blueprint-bg text-sidebar-foreground pt-5 pb-4 transition-colors duration-250">
            <!-- Close button -->
            <div class="absolute top-0 right-0 -mr-12 pt-2">
                <button type="button" @click="mobileSidebarOpen = false" class="ml-1 flex h-10 w-10 items-center justify-center rounded-full focus:outline-none focus:ring-2 focus:ring-inset focus:ring-white">
                    <x-icon name="close" class="h-6 w-6 text-white" />
                </button>
            </div>

            <!-- Logo -->
            <div class="flex flex-shrink-0 items-center gap-3 px-6 border-b border-sidebar-border pb-4">
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-primary text-white shadow-sm">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                </span>
                <div class="flex flex-col">
                    <span class="text-sm font-bold text-foreground tracking-tight">Bleu Open Library</span>
                    <span class="text-[9px] font-bold text-muted-foreground tracking-widest uppercase">Open Access Edition</span>
                </div>
            </div>

            <!-- Navigation Links -->
            <div class="mt-6 h-0 flex-1 overflow-y-auto px-4">
                <nav class="space-y-4">
                    <!-- OVERVIEW -->
                    <div>
                        <p class="px-4 text-[9px] font-bold text-muted-foreground uppercase tracking-widest mb-1.5">Overview</p>
                        <div class="space-y-1">
                            @auth
                            <a href="{{ route('dashboard') }}" class="group flex items-center gap-3 rounded-xl px-4 py-2 text-sm font-medium transition duration-200 {{ request()->routeIs('dashboard') || request()->routeIs('*.dashboard') ? 'bg-sidebar-accent text-sidebar-accent-foreground' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                <x-icon name="grid" class="h-4.5 w-4.5 shrink-0" />
                                <span>Dashboard</span>
                            </a>
                            @endauth
                            @unless(auth()->check() && auth()->user()->isMember())
                                <a href="{{ route('books.index') }}" class="group flex items-center gap-3 rounded-xl px-4 py-2 text-sm font-medium transition duration-200 {{ request()->routeIs('books.index') || request()->routeIs('books.show') ? 'bg-sidebar-accent text-sidebar-accent-foreground' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                    <x-icon name="collection" class="h-4.5 w-4.5 shrink-0" />
                                    <span>Catalog</span>
                                </a>
                            @endunless
                        </div>
                    </div>

                    <!-- LIBRARY / OPERATIONS / INTELLIGENCE: only for authenticated users -->
                    @auth
                    @if(auth()->user()->isStaff())
                    <!-- LIBRARY: section with description -->
                    <div>
                        <div class="group relative px-4 mb-1.5">
                            <p class="text-[9px] font-bold text-muted-foreground uppercase tracking-widest mb-1">Library</p>
                            <div x-show="!sidebarCollapsed" class="absolute left-4 right-4 bottom-full mb-1 px-2 py-1.5 bg-sidebar-accent/90 rounded text-[8px] text-sidebar-accent-foreground whitespace-normal hidden group-hover:block z-50">
                                Manage collection, stock, and members
                            </div>
                        </div>
                        <div class="space-y-1">
                            <div x-data="{ open: true }" class="space-y-1">
                                <button type="button" @click="open = !open" class="group flex w-full items-center gap-3 rounded-xl px-4 py-2 text-sm font-medium transition duration-200 {{ request()->routeIs('stock.global') || request()->routeIs('stock.index') ? 'bg-sidebar-primary text-sidebar-primary-foreground shadow-sm' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                    <x-icon name="box" class="h-4.5 w-4.5 shrink-0" />
                                    <span class="flex-1 text-left">Inventory Management</span>
                                    <x-icon name="chevron-down" class="h-3.5 w-3.5 shrink-0 transition-transform duration-200" x-bind:class="open ? 'rotate-180' : ''" />
                                </button>
                                <div x-show="open" x-collapse>
                                    <div class="ml-6 mt-1 space-y-1 border-l border-sidebar-border pl-3">
                                        <a href="{{ route('stock.global', ['tab' => 'books']) }}" class="group flex items-center gap-2.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition duration-200 {{ request()->routeIs('stock.global') && request('tab', 'books') === 'books' ? 'bg-sidebar-primary/10 text-sidebar-primary dark:bg-sidebar-primary dark:text-sidebar-primary-foreground' : 'text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                            <span class="h-1.5 w-1.5 rounded-full bg-current opacity-60"></span>
                                            <span>Books Summary</span>
                                        </a>
                                        <a href="{{ route('stock.global', ['tab' => 'overdue']) }}" class="group flex items-center gap-2.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition duration-200 {{ request()->routeIs('stock.global') && request('tab') === 'overdue' ? 'bg-sidebar-primary/10 text-sidebar-primary dark:bg-sidebar-primary dark:text-sidebar-primary-foreground' : 'text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                            <span class="h-1.5 w-1.5 rounded-full bg-current opacity-60"></span>
                                            <span>Overdues Summary</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <a href="{{ route('members.index') }}" class="group flex items-center gap-3 rounded-xl px-4 py-2 text-sm font-medium transition duration-200 {{ request()->routeIs('members.index') || request()->routeIs('members.show') ? 'bg-sidebar-accent text-sidebar-accent-foreground' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                <x-icon name="users" class="h-4.5 w-4.5 shrink-0" />
                                <span>Members</span>
                            </a>
                            <a href="{{ route('visits.index') }}" class="group flex items-center gap-3 rounded-xl px-4 py-2 text-sm font-medium transition duration-200 {{ request()->routeIs('visits.*') ? 'bg-sidebar-accent text-sidebar-accent-foreground' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                <x-icon name="door-open" class="h-4.5 w-4.5 shrink-0" />
                                <span>Library Visits</span>
                            </a>
                        </div>
                    </div>
                    @endif

                    <div>
                        <div class="group relative px-4 mb-1.5">
                            <p class="text-[9px] font-bold text-muted-foreground uppercase tracking-widest mb-1">Operations</p>
                            <div x-show="!sidebarCollapsed" class="absolute left-4 right-4 bottom-full mb-1 px-2 py-1.5 bg-sidebar-accent/90 rounded text-[8px] text-sidebar-accent-foreground whitespace-normal hidden group-hover:block z-50">
                                Borrowing, returns, and reservations
                            </div>
                        </div>
                        <div class="space-y-1">
                            @if(auth()->user()->isStaff())
                                <div x-data="{ open: true }" class="space-y-1">
                                    <button type="button" @click="open = !open" class="group flex w-full items-center gap-3 rounded-xl px-4 py-2 text-sm font-medium transition duration-200 {{ request()->routeIs('borrows.*') || request()->routeIs('appeals.*') || request()->routeIs('borrow-issues.*') || request()->routeIs('reservations.index') ? 'bg-sidebar-primary text-sidebar-primary-foreground' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                        <x-icon name="borrows" class="h-4.5 w-4.5 shrink-0" />
                                        <span class="flex-1 text-left">Transaction Management</span>
                                        <x-icon name="chevron-down" class="h-3.5 w-3.5 shrink-0 transition-transform duration-200" x-bind:class="open ? 'rotate-180' : ''" />
                                    </button>
                                    <div x-show="open" x-collapse>
                                        @php $pendingIssueReports = \App\Models\BorrowIssueReport::pending()->count(); @endphp
                                        <div class="ml-6 mt-1 space-y-1 border-l border-sidebar-border pl-3">
                                            <a href="{{ route('appeals.index') }}" class="group flex items-center gap-2.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition duration-200 {{ request()->routeIs('appeals.index') ? 'bg-sidebar-primary/10 text-sidebar-primary dark:bg-sidebar-primary dark:text-sidebar-primary-foreground' : 'text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                                <span class="h-1.5 w-1.5 rounded-full bg-current opacity-60"></span>
                                                <span>Overdue Appeals</span>
                                            </a>
                                            <a href="{{ route('borrows.borrow') }}" class="group flex items-center gap-2.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition duration-200 {{ request()->routeIs('borrows.index') || request()->routeIs('borrows.borrow') ? 'bg-sidebar-primary/10 text-sidebar-primary dark:bg-sidebar-primary dark:text-sidebar-primary-foreground' : 'text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                                <span class="h-1.5 w-1.5 rounded-full bg-current opacity-60"></span>
                                                <span>Borrow Request</span>
                                            </a>
                                            <a href="{{ route('borrows.return') }}" class="group flex items-center gap-2.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition duration-200 {{ request()->routeIs('borrows.return') ? 'bg-sidebar-primary/10 text-sidebar-primary dark:bg-sidebar-primary dark:text-sidebar-primary-foreground' : 'text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                                <span class="h-1.5 w-1.5 rounded-full bg-current opacity-60"></span>
                                                <span>Return Queue</span>
                                            </a>
                                            <a href="{{ route('reservations.index') }}" class="group flex items-center gap-2.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition duration-200 {{ request()->routeIs('reservations.index') ? 'bg-sidebar-primary/10 text-sidebar-primary dark:bg-sidebar-primary dark:text-sidebar-primary-foreground' : 'text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                                <span class="h-1.5 w-1.5 rounded-full bg-current opacity-60"></span>
                                                <span>Reservation Request</span>
                                            </a>
                                            @if(auth()->user()->isAdmin())
                                                <a href="{{ route('borrows.setup') }}" class="group flex items-center gap-2.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition duration-200 {{ request()->routeIs('borrows.setup') ? 'bg-sidebar-primary/10 text-sidebar-primary dark:bg-sidebar-primary dark:text-sidebar-primary-foreground' : 'text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-current opacity-60"></span>
                                                    <span>Transaction Setup</span>
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @else
                                <a href="{{ route('member.history') }}" class="group flex items-center gap-3 rounded-xl px-4 py-2 text-sm font-medium transition duration-200 {{ request()->routeIs('member.history') ? 'bg-sidebar-accent text-sidebar-accent-foreground' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                    <x-icon name="borrows" class="h-4.5 w-4.5 shrink-0" />
                                    <span>Fine Ledger</span>
                                </a>
                            @endif
                            <a href="{{ route('reservations.index') }}" class="group flex items-center gap-3 rounded-xl px-4 py-2 text-sm font-medium transition duration-200 {{ request()->routeIs('reservations.index') ? 'bg-sidebar-accent text-sidebar-accent-foreground' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                <x-icon name="document" class="h-4.5 w-4.5 shrink-0" />
                                <span>Reservation Request</span>
                            </a>
                            @if(auth()->user()->isMember())
                                <a href="{{ route('chat.index') }}" class="group flex items-center gap-3 rounded-xl px-4 py-2 text-sm font-medium transition duration-200 {{ request()->routeIs('chat.index') || request()->routeIs('chat.show') ? 'bg-sidebar-accent text-sidebar-accent-foreground' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                    <x-icon name="chat" class="h-4.5 w-4.5 shrink-0" />
                                    <span>Library Chat</span>
                                </a>
                            @endif
                            <a href="{{ route('calendar.index') }}" class="group flex items-center gap-3 rounded-xl px-4 py-2 text-sm font-medium transition duration-200 {{ request()->routeIs('calendar.index') ? 'bg-sidebar-accent text-sidebar-accent-foreground' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                <x-icon name="calendar" class="h-4.5 w-4.5 shrink-0" />
                                <span>Calendar</span>
                            </a>
                            @if(auth()->user()->isMember())
                                <a href="{{ route('reviews.index') }}" class="group flex items-center gap-3 rounded-xl px-4 py-2 text-sm font-medium transition duration-200 {{ request()->routeIs('reviews.index') ? 'bg-sidebar-accent text-sidebar-accent-foreground' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                    <x-icon name="star" class="h-4.5 w-4.5 shrink-0" />
                                    <span>Reviews</span>
                                </a>
                            @endif
                            @if(auth()->user()->isStaff())
                                <div x-data="{ open: true }" class="space-y-1">
                                    <button type="button" @click="open = !open" class="group flex w-full items-center gap-3 rounded-xl px-4 py-2 text-sm font-medium transition duration-200 {{ request()->routeIs('borrows.lost') || request()->routeIs('reports.index') || request()->routeIs('borrow-issues.index') || request()->routeIs('reviews.index') ? 'bg-sidebar-primary text-sidebar-primary-foreground' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                        <x-icon name="alert-triangle" class="h-4.5 w-4.5 shrink-0" />
                                        <span class="flex-1 text-left">Borrow Review</span>
                                        <span class="ml-auto flex h-5 w-5 shrink-0 items-center justify-center transition-transform duration-200" x-bind:class="open ? 'rotate-180' : ''">
                                            <x-icon name="chevron-down" class="h-3.5 w-3.5" />
                                        </span>
                                    </button>
                                    <div x-show="open" x-collapse class="ml-6 mt-1 space-y-1 border-l border-sidebar-border pl-3">
                                        <a href="{{ route('borrows.lost') }}" class="group flex items-center gap-2.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition duration-200 {{ request()->routeIs('borrows.lost') ? 'bg-sidebar-primary/10 text-sidebar-primary dark:bg-sidebar-primary dark:text-sidebar-primary-foreground' : 'text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                            <span class="h-1.5 w-1.5 rounded-full bg-current opacity-60"></span>
                                            <span>Lost Books</span>
                                        </a>
                                        <a href="{{ route('reports.index') }}" class="group flex items-center gap-2.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition duration-200 {{ request()->routeIs('reports.index') ? 'bg-sidebar-primary/10 text-sidebar-primary dark:bg-sidebar-primary dark:text-sidebar-primary-foreground' : 'text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                            <span class="h-1.5 w-1.5 rounded-full bg-current opacity-60"></span>
                                            <span>Book Reports</span>
                                        </a>
                                        <a href="{{ route('borrow-issues.index') }}" class="group flex items-center gap-2.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition duration-200 {{ request()->routeIs('borrow-issues.index') ? 'bg-sidebar-primary/10 text-sidebar-primary dark:bg-sidebar-primary dark:text-sidebar-primary-foreground' : 'text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                            <span class="h-1.5 w-1.5 rounded-full bg-current opacity-60"></span>
                                            <span class="flex-1">Borrow Issues</span>
                                            @if($pendingIssueReports > 0)
                                                <span class="rounded-full bg-amber-500/15 px-2 py-0.5 text-[10px] font-bold text-amber-700 dark:text-amber-300">
                                                    {{ $pendingIssueReports }}
                                                </span>
                                            @endif
                                        </a>
                                        <a href="{{ route('reviews.index') }}" class="group flex items-center gap-2.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition duration-200 {{ request()->routeIs('reviews.index') ? 'bg-sidebar-primary/10 text-sidebar-primary dark:bg-sidebar-primary dark:text-sidebar-primary-foreground' : 'text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                            <span class="h-1.5 w-1.5 rounded-full bg-current opacity-60"></span>
                                            <span>Reviews</span>
                                        </a>
                                    </div>
                                </div>
                                <a href="{{ route('chat.index') }}" class="group flex items-center gap-3 rounded-xl px-4 py-2 text-sm font-medium transition duration-200 {{ request()->routeIs('chat.index') || request()->routeIs('chat.show') ? 'bg-sidebar-accent text-sidebar-accent-foreground' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                    <span class="relative">
                                        <x-icon name="chat" class="h-4.5 w-4.5 shrink-0" />
                                        @if(($chatUnreadCount ?? 0) > 0)
                                            <span class="absolute -right-2 -top-2 h-2.5 w-2.5 rounded-full bg-red-500 ring-2 ring-sidebar"></span>
                                        @endif
                                    </span>
                                    <span>Member Chats</span>
                                </a>
                            @endif
                        </div>
                    </div>

                    <div>
                        <div class="group relative px-4 mb-1.5">
                            <p class="text-[9px] font-bold text-muted-foreground uppercase tracking-widest mb-1">Intelligence</p>
                            <div x-show="!sidebarCollapsed" class="absolute left-4 right-4 bottom-full mb-1 px-2 py-1.5 bg-sidebar-accent/90 rounded text-[8px] text-sidebar-accent-foreground whitespace-normal hidden group-hover:block z-50">
                                AI cataloging and analytics
                            </div>
                        </div>
                        <div class="space-y-1">
                            @if(auth()->user()->isStaff())
                                <a href="{{ route('manage.analytics') }}" class="group flex items-center gap-3 rounded-xl px-4 py-2 text-sm font-medium transition duration-200 {{ request()->routeIs('manage.analytics') ? 'bg-sidebar-accent text-sidebar-accent-foreground' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                    <x-icon name="sparkles" class="h-4.5 w-4.5 shrink-0" />
                                    <span>AI Cataloger</span>
                                </a>
                                <a href="{{ route('catalog.import') }}" class="group flex items-center gap-3 rounded-xl px-4 py-2 text-sm font-medium transition duration-200 {{ request()->routeIs('catalog.import') ? 'bg-sidebar-accent text-sidebar-accent-foreground' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                    <x-icon name="import" class="h-4.5 w-4.5 shrink-0" />
                                    <span>PDF Import</span>
                                </a>
                            @endif
                            @if(auth()->user()->isMember())
                                <a href="{{ route('recommendations') }}" class="group flex items-center gap-3 rounded-xl px-4 py-2 text-sm font-medium transition duration-200 {{ request()->routeIs('recommendations') ? 'bg-sidebar-accent text-sidebar-accent-foreground' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                    <x-icon name="compass" class="h-4.5 w-4.5 shrink-0" />
                                    <span>Recommendations</span>
                                </a>
                            @endif
                        </div>
                    </div>
                    @else
                    {{-- Guest sidebar CTA --}}
                    <div class="mt-4 rounded-xl border border-border bg-card p-3 text-center">
                        <svg class="mx-auto h-8 w-8 text-muted-foreground/40 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <p class="text-[10px] font-bold text-muted-foreground mb-2">Sign in to access your full library</p>
                        <a href="{{ route('login') }}" class="block w-full rounded-lg bg-primary px-3 py-2 text-xs font-bold text-primary-foreground hover:bg-primary/90 transition text-center">Sign In</a>
                        <a href="{{ route('register') }}" class="mt-1.5 block w-full rounded-lg border border-border px-3 py-2 text-xs font-bold text-foreground hover:bg-accent transition text-center">Register</a>
                    </div>
                    @endauth


                </nav>
            </div>
        </div>
    </div>

    <!-- Desktop Sidebar -->
    <div :class="sidebarCollapsed ? 'w-16' : 'w-64'" class="hidden md:flex md:flex-shrink-0 transition-all duration-300">
        <div class="flex flex-col flex-1 border-r border-sidebar-border bg-sidebar dark:blueprint-bg text-sidebar-foreground transition-colors duration-250 overflow-hidden">
            
            <!-- Logo Section -->
            <div class="flex h-16 flex-shrink-0 items-center overflow-hidden px-2 transition-all duration-300" :class="sidebarCollapsed ? 'justify-center' : 'gap-3'">
                <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : 'gap-3'">
                    <div class="w-10 h-10 shrink-0 flex items-center justify-center rounded-xl bg-primary text-white shadow-sm">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                    </div>
                    <div x-show="!sidebarCollapsed" class="flex flex-col">
                        <span class="text-sm font-bold text-foreground tracking-tight leading-none">Bleu Open Library</span>
                        <span class="text-[9px] font-bold text-muted-foreground tracking-widest uppercase mt-0.5 leading-none">Open Access Edition</span>
                    </div>
                </div>
            </div>

            <!-- Navigation Section -->
            <div class="flex flex-1 flex-col overflow-y-auto no-scrollbar py-6 transition-all duration-300 px-2">
                <nav class="flex-1 space-y-4">
                    <!-- OVERVIEW -->
                    <div>
                        <p x-show="!sidebarCollapsed" class="px-3 text-[9px] font-bold text-muted-foreground uppercase tracking-widest mb-1.5">Overview</p>
                        <div class="space-y-1">
                            @auth
                            <a href="{{ route('dashboard') }}" :title="sidebarCollapsed ? 'Dashboard' : ''"
                               class="group flex items-center rounded-xl text-sm font-medium transition duration-200 px-1 py-1 {{ request()->routeIs('dashboard') || request()->routeIs('*.dashboard') ? 'bg-sidebar-accent text-sidebar-accent-foreground shadow-sm' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}"
                               :class="sidebarCollapsed ? 'justify-center' : 'gap-2'">
                                <div class="w-10 h-10 shrink-0 flex items-center justify-center">
                                    <x-icon name="grid" class="h-4.5 w-4.5" />
                                </div>
                                <span x-show="!sidebarCollapsed" class="pr-3">Dashboard</span>
                            </a>
                            @endauth
                            @unless(auth()->check() && auth()->user()->isMember())
                                <a href="{{ route('books.index') }}" :title="sidebarCollapsed ? 'Catalog' : ''"
                                   class="group flex items-center rounded-xl text-sm font-medium transition duration-200 px-1 py-1 {{ request()->routeIs('books.index') || request()->routeIs('books.show') ? 'bg-sidebar-accent text-sidebar-accent-foreground shadow-sm' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}"
                                   :class="sidebarCollapsed ? 'justify-center' : 'gap-2'">
                                    <div class="w-10 h-10 shrink-0 flex items-center justify-center">
                                        <x-icon name="collection" class="h-4.5 w-4.5" />
                                    </div>
                                    <span x-show="!sidebarCollapsed" class="pr-3">Catalog</span>
                                </a>
                            @endunless
                            <a href="{{ route('calendar.index') }}" :title="sidebarCollapsed ? 'Calendar' : ''"
                               class="group flex items-center rounded-xl text-sm font-medium transition duration-200 px-1 py-1 {{ request()->routeIs('calendar.index') ? 'bg-sidebar-accent text-sidebar-accent-foreground shadow-sm' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}"
                               :class="sidebarCollapsed ? 'justify-center' : 'gap-2'">
                                <div class="w-10 h-10 shrink-0 flex items-center justify-center">
                                    <x-icon name="door-open" class="h-4.5 w-4.5" />
                                </div>
                                <span x-show="!sidebarCollapsed" class="pr-3">Calendar</span>
                            </a>
                        </div>
                    </div>

                    <!-- LIBRARY / OPERATIONS / INTELLIGENCE: auth users only -->
                    @auth
                    @if(auth()->user()->isStaff())
                    <div>
                        <p x-show="!sidebarCollapsed" class="px-3 text-[9px] font-bold text-muted-foreground uppercase tracking-widest mb-1.5">Library</p>
                        <div class="space-y-1">
                            <div x-data="{ open: true }" class="space-y-1">
                                <button type="button" @click="sidebarCollapsed ? (sidebarCollapsed = false, open = true) : (open = !open)" :title="sidebarCollapsed ? 'Inventory Management' : ''"
                                        class="group flex w-full items-center rounded-xl text-sm font-medium transition duration-200 px-1 py-1 {{ request()->routeIs('stock.global') || request()->routeIs('stock.index') ? 'bg-sidebar-accent text-sidebar-accent-foreground shadow-sm' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}"
                                        :class="sidebarCollapsed ? 'justify-center' : 'gap-2'">
                                    <div class="w-10 h-10 shrink-0 flex items-center justify-center">
                                        <x-icon name="box" class="h-4.5 w-4.5" />
                                    </div>
                                    <span x-show="!sidebarCollapsed" class="flex-1 text-left">Inventory Management</span>
                                    <x-icon x-show="!sidebarCollapsed" name="chevron-down" class="h-3.5 w-3.5 shrink-0 mr-3 transition-transform duration-200" x-bind:class="open ? 'rotate-180' : ''" />
                                </button>
                                <div x-show="open && !sidebarCollapsed" x-collapse>
                                    <div class="ml-6 mt-1 space-y-1 border-l border-sidebar-border pl-3">
                                        <a href="{{ route('stock.global', ['tab' => 'books']) }}" class="group flex items-center gap-2.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition duration-200 {{ request()->routeIs('stock.global') && request('tab', 'books') === 'books' ? 'bg-sidebar-primary/10 text-sidebar-primary dark:bg-sidebar-primary dark:text-sidebar-primary-foreground' : 'text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                            <span class="h-1.5 w-1.5 rounded-full bg-current opacity-60"></span>
                                            <span>Books Summary</span>
                                        </a>
                                        <a href="{{ route('stock.global', ['tab' => 'overdue']) }}" class="group flex items-center gap-2.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition duration-200 {{ request()->routeIs('stock.global') && request('tab') === 'overdue' ? 'bg-sidebar-primary/10 text-sidebar-primary dark:bg-sidebar-primary dark:text-sidebar-primary-foreground' : 'text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                            <span class="h-1.5 w-1.5 rounded-full bg-current opacity-60"></span>
                                            <span>Overdues Summary</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <a href="{{ route('members.index') }}" :title="sidebarCollapsed ? 'Members' : ''"
                               class="group flex items-center rounded-xl text-sm font-medium transition duration-200 px-1 py-1 {{ request()->routeIs('members.index') || request()->routeIs('members.show') ? 'bg-sidebar-accent text-sidebar-accent-foreground shadow-sm' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}"
                               :class="sidebarCollapsed ? 'justify-center' : 'gap-2'">
                                <div class="w-10 h-10 shrink-0 flex items-center justify-center">
                                    <x-icon name="users" class="h-4.5 w-4.5" />
                                </div>
                                <span x-show="!sidebarCollapsed" class="pr-3">Members</span>
                            </a>
                            <a href="{{ route('visits.index') }}" :title="sidebarCollapsed ? 'Library Visits' : ''"
                               class="group flex items-center rounded-xl text-sm font-medium transition duration-200 px-1 py-1 {{ request()->routeIs('visits.*') ? 'bg-sidebar-accent text-sidebar-accent-foreground shadow-sm' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}"
                               :class="sidebarCollapsed ? 'justify-center' : 'gap-2'">
                                <div class="w-10 h-10 shrink-0 flex items-center justify-center">
                                    <x-icon name="calendar" class="h-4.5 w-4.5" />
                                </div>
                                <span x-show="!sidebarCollapsed" class="pr-3">Library Visits</span>
                            </a>
                        </div>
                    </div>
                    @endif

                    <div>
                        <p x-show="!sidebarCollapsed" class="px-3 text-[9px] font-bold text-muted-foreground uppercase tracking-widest mb-1.5">Operations</p>
                        <div class="space-y-1">
                            @if(auth()->user()->isStaff())
                                <div x-data="{ open: true }" class="space-y-1">
                                    <button type="button" @click="sidebarCollapsed ? (sidebarCollapsed = false, open = true) : (open = !open)" :title="sidebarCollapsed ? 'Transaction Management' : ''"
                                            class="group flex w-full items-center rounded-xl text-sm font-medium transition duration-200 px-1 py-1 {{ request()->routeIs('borrows.*') || request()->routeIs('appeals.*') || request()->routeIs('borrow-issues.*') || request()->routeIs('reservations.index') ? 'bg-sidebar-accent text-sidebar-accent-foreground shadow-sm' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}"
                                            :class="sidebarCollapsed ? 'justify-center' : 'gap-2'">
                                        <div class="w-10 h-10 shrink-0 flex items-center justify-center">
                                            <x-icon name="borrows" class="h-4.5 w-4.5" />
                                        </div>
                                        <span x-show="!sidebarCollapsed" class="flex-1 pr-1 text-left">Transaction Management</span>
                                        <x-icon x-show="!sidebarCollapsed" name="chevron-down" class="mr-3 h-3.5 w-3.5 shrink-0 transition-transform duration-200" x-bind:class="open ? 'rotate-180' : ''" />
                                    </button>
                                    <div x-show="!sidebarCollapsed && open" x-collapse>
                                        <div class="ml-6 mt-1 space-y-1 border-l border-sidebar-border pl-3">
                                            @php $pendingIssueReports = \App\Models\BorrowIssueReport::pending()->count(); @endphp
                                            <a href="{{ route('appeals.index') }}"
                                               class="group flex items-center gap-2.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition duration-200 {{ request()->routeIs('appeals.index') ? 'bg-sidebar-primary/10 text-sidebar-primary dark:bg-sidebar-primary dark:text-sidebar-primary-foreground' : 'text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                                <span class="h-1.5 w-1.5 rounded-full bg-current opacity-60"></span>
                                                <span>Overdue Appeals</span>
                                            </a>
                                            <a href="{{ route('borrows.borrow') }}"
                                               class="group flex items-center gap-2.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition duration-200 {{ request()->routeIs('borrows.index') || request()->routeIs('borrows.borrow') ? 'bg-sidebar-primary/10 text-sidebar-primary dark:bg-sidebar-primary dark:text-sidebar-primary-foreground' : 'text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                                <span class="h-1.5 w-1.5 rounded-full bg-current opacity-60"></span>
                                                <span>Borrow Request</span>
                                            </a>
                                            <a href="{{ route('borrows.return') }}"
                                               class="group flex items-center gap-2.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition duration-200 {{ request()->routeIs('borrows.return') ? 'bg-sidebar-primary/10 text-sidebar-primary dark:bg-sidebar-primary dark:text-sidebar-primary-foreground' : 'text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                                <span class="h-1.5 w-1.5 rounded-full bg-current opacity-60"></span>
                                                <span>Return Queue</span>
                                            </a>
                                            <a href="{{ route('reservations.index') }}"
                                               class="group flex items-center gap-2.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition duration-200 {{ request()->routeIs('reservations.index') ? 'bg-sidebar-primary/10 text-sidebar-primary dark:bg-sidebar-primary dark:text-sidebar-primary-foreground' : 'text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                                <span class="h-1.5 w-1.5 rounded-full bg-current opacity-60"></span>
                                                <span>Reservation Request</span>
                                            </a>
                                            @if(auth()->user()->isAdmin())
                                                <a href="{{ route('borrows.setup') }}"
                                                   class="group flex items-center gap-2.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition duration-200 {{ request()->routeIs('borrows.setup') ? 'bg-sidebar-primary/10 text-sidebar-primary dark:bg-sidebar-primary dark:text-sidebar-primary-foreground' : 'text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-current opacity-60"></span>
                                                    <span>Transaction Setup</span>
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @else
                                <a href="{{ route('member.history') }}" :title="sidebarCollapsed ? 'Fine Ledger' : ''"
                                   class="group flex items-center rounded-xl text-sm font-medium transition duration-200 px-1 py-1 {{ request()->routeIs('member.history') ? 'bg-sidebar-accent text-sidebar-accent-foreground shadow-sm' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}"
                                   :class="sidebarCollapsed ? 'justify-center' : 'gap-2'">
                                    <div class="w-10 h-10 shrink-0 flex items-center justify-center">
                                        <x-icon name="borrows" class="h-4.5 w-4.5" />
                                    </div>
                                    <span x-show="!sidebarCollapsed" class="pr-3">Fine Ledger</span>
                                </a>
                                <a href="{{ route('reservations.index') }}" :title="sidebarCollapsed ? 'Reservation Request' : ''"
                                   class="group flex items-center rounded-xl text-sm font-medium transition duration-200 px-1 py-1 {{ request()->routeIs('reservations.index') ? 'bg-sidebar-accent text-sidebar-accent-foreground shadow-sm' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}"
                                   :class="sidebarCollapsed ? 'justify-center' : 'gap-2'">
                                    <div class="w-10 h-10 shrink-0 flex items-center justify-center">
                                        <x-icon name="document" class="h-4.5 w-4.5" />
                                    </div>
                                    <span x-show="!sidebarCollapsed" class="pr-3">Reservation Request</span>
                                </a>
                                <a href="{{ route('chat.index') }}" :title="sidebarCollapsed ? 'Library Chat' : ''"
                                   class="group flex items-center rounded-xl text-sm font-medium transition duration-200 px-1 py-1 {{ request()->routeIs('chat.index') || request()->routeIs('chat.show') ? 'bg-sidebar-accent text-sidebar-accent-foreground shadow-sm' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}"
                                   :class="sidebarCollapsed ? 'justify-center' : 'gap-2'">
                                    <div class="w-10 h-10 shrink-0 flex items-center justify-center">
                                        <x-icon name="chat" class="h-4.5 w-4.5" />
                                    </div>
                                    <span x-show="!sidebarCollapsed" class="pr-3">Library Chat</span>
                                </a>
                            @endif
                            @if(auth()->user()->isMember())
                                <a href="{{ route('reviews.index') }}" :title="sidebarCollapsed ? 'Reviews' : ''"
                                   class="group flex items-center rounded-xl text-sm font-medium transition duration-200 px-1 py-1 {{ request()->routeIs('reviews.index') ? 'bg-sidebar-accent text-sidebar-accent-foreground shadow-sm' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}"
                                   :class="sidebarCollapsed ? 'justify-center' : 'gap-2'">
                                    <div class="w-10 h-10 shrink-0 flex items-center justify-center">
                                        <x-icon name="star" class="h-4.5 w-4.5" />
                                    </div>
                                    <span x-show="!sidebarCollapsed" class="pr-3">Reviews</span>
                                </a>
                            @endif
                            @if(auth()->user()->isStaff())
                                <div x-data="{ open: true }" class="space-y-1">
                                    <button type="button" @click="sidebarCollapsed ? (sidebarCollapsed = false, open = true) : (open = !open)" :title="sidebarCollapsed ? 'Borrow Review' : ''"
                                       class="group flex w-full items-center rounded-xl text-sm font-medium transition duration-200 px-1 py-1 {{ request()->routeIs('borrows.lost') || request()->routeIs('reports.index') || request()->routeIs('borrow-issues.index') || request()->routeIs('reviews.index') ? 'bg-sidebar-accent text-sidebar-accent-foreground shadow-sm' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}"
                                       :class="sidebarCollapsed ? 'justify-center' : 'gap-2'">
                                        <div class="w-10 h-10 shrink-0 flex items-center justify-center">
                                            <x-icon name="alert-triangle" class="h-4.5 w-4.5" />
                                        </div>
                                        <span x-show="!sidebarCollapsed" class="flex-1 pr-1 text-left">Borrow Review</span>
                                        <x-icon x-show="!sidebarCollapsed" name="chevron-down" class="mr-3 h-3.5 w-3.5 shrink-0 transition-transform duration-200" x-bind:class="open ? 'rotate-180' : ''" />
                                    </button>
                                    <div x-show="!sidebarCollapsed && open" x-collapse class="ml-6 mt-1 space-y-1 border-l border-sidebar-border pl-3" x-cloak>
                                        <a href="{{ route('borrows.lost') }}"
                                           class="group flex items-center gap-2.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition duration-200 {{ request()->routeIs('borrows.lost') ? 'bg-sidebar-primary/10 text-sidebar-primary dark:bg-sidebar-primary dark:text-sidebar-primary-foreground' : 'text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                            <span class="h-1.5 w-1.5 rounded-full bg-current opacity-60"></span>
                                            <span x-show="!sidebarCollapsed">Lost Books</span>
                                        </a>
                                        <a href="{{ route('reports.index') }}"
                                           class="group flex items-center gap-2.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition duration-200 {{ request()->routeIs('reports.index') ? 'bg-sidebar-primary/10 text-sidebar-primary dark:bg-sidebar-primary dark:text-sidebar-primary-foreground' : 'text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                            <span class="h-1.5 w-1.5 rounded-full bg-current opacity-60"></span>
                                            <span x-show="!sidebarCollapsed">Book Reports</span>
                                        </a>
                                        <a href="{{ route('borrow-issues.index') }}"
                                           class="group flex items-center gap-2.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition duration-200 {{ request()->routeIs('borrow-issues.index') ? 'bg-sidebar-primary/10 text-sidebar-primary dark:bg-sidebar-primary dark:text-sidebar-primary-foreground' : 'text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                            <span class="h-1.5 w-1.5 rounded-full bg-current opacity-60"></span>
                                            <span class="flex-1" x-show="!sidebarCollapsed">Borrow Issues</span>
                                            @if($pendingIssueReports > 0)
                                                <span class="rounded-full bg-amber-500/15 px-2 py-0.5 text-[10px] font-bold text-amber-700 dark:text-amber-300" x-show="!sidebarCollapsed">
                                                    {{ $pendingIssueReports }}
                                                </span>
                                            @endif
                                        </a>
                                        <a href="{{ route('reviews.index') }}"
                                           class="group flex items-center gap-2.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition duration-200 {{ request()->routeIs('reviews.index') ? 'bg-sidebar-primary/10 text-sidebar-primary dark:bg-sidebar-primary dark:text-sidebar-primary-foreground' : 'text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}">
                                            <span class="h-1.5 w-1.5 rounded-full bg-current opacity-60"></span>
                                            <span x-show="!sidebarCollapsed">Reviews</span>
                                        </a>
                                    </div>
                                </div>
                                <a href="{{ route('chat.index') }}" :title="sidebarCollapsed ? 'Member Chats' : ''"
                                   class="group flex items-center rounded-xl text-sm font-medium transition duration-200 px-1 py-1 {{ request()->routeIs('chat.index') || request()->routeIs('chat.show') ? 'bg-sidebar-accent text-sidebar-accent-foreground shadow-sm' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}"
                                   :class="sidebarCollapsed ? 'justify-center' : 'gap-2'">
                                    <div class="relative w-10 h-10 shrink-0 flex items-center justify-center">
                                        <x-icon name="chat" class="h-4.5 w-4.5" />
                                        @if(($chatUnreadCount ?? 0) > 0)
                                            <span class="absolute right-2 top-2 h-2.5 w-2.5 rounded-full bg-red-500 ring-2 ring-sidebar"></span>
                                        @endif
                                    </div>
                                    <span x-show="!sidebarCollapsed" class="pr-3">Member Chats</span>
                                </a>
                            @endif
                        </div>
                    </div>

                    <div>
                        <p x-show="!sidebarCollapsed" class="px-3 text-[9px] font-bold text-muted-foreground uppercase tracking-widest mb-1.5">Intelligence</p>
                        <div class="space-y-1">
                            @if(auth()->user()->isStaff())
                                <a href="{{ route('manage.analytics') }}" :title="sidebarCollapsed ? 'AI Cataloger' : ''"
                                   class="group flex items-center rounded-xl text-sm font-medium transition duration-200 px-1 py-1 {{ request()->routeIs('manage.analytics') ? 'bg-sidebar-accent text-sidebar-accent-foreground shadow-sm' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}"
                                   :class="sidebarCollapsed ? 'justify-center' : 'gap-2'">
                                    <div class="w-10 h-10 shrink-0 flex items-center justify-center">
                                        <x-icon name="sparkles" class="h-4.5 w-4.5" />
                                    </div>
                                    <span x-show="!sidebarCollapsed" class="pr-3">AI Cataloger</span>
                                </a>
                                <a href="{{ route('catalog.import') }}" :title="sidebarCollapsed ? 'PDF Import' : ''"
                                   class="group flex items-center rounded-xl text-sm font-medium transition duration-200 px-1 py-1 {{ request()->routeIs('catalog.import') ? 'bg-sidebar-accent text-sidebar-accent-foreground shadow-sm' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}"
                                   :class="sidebarCollapsed ? 'justify-center' : 'gap-2'">
                                    <div class="w-10 h-10 shrink-0 flex items-center justify-center">
                                        <x-icon name="import" class="h-4.5 w-4.5" />
                                    </div>
                                    <span x-show="!sidebarCollapsed" class="pr-3">PDF Import</span>
                                </a>
                            @endif
                            @if(auth()->user()->isMember())
                                <a href="{{ route('recommendations') }}" :title="sidebarCollapsed ? 'Recommendations' : ''"
                                   class="group flex items-center rounded-xl text-sm font-medium transition duration-200 px-1 py-1 {{ request()->routeIs('recommendations') ? 'bg-sidebar-accent text-sidebar-accent-foreground shadow-sm' : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}"
                                   :class="sidebarCollapsed ? 'justify-center' : 'gap-2'">
                                    <div class="w-10 h-10 shrink-0 flex items-center justify-center">
                                        <x-icon name="compass" class="h-4.5 w-4.5" />
                                    </div>
                                    <span x-show="!sidebarCollapsed" class="pr-3">Recommendations</span>
                                </a>
                            @endif
                        </div>
                    </div>
                    @else
                    {{-- Guest desktop sidebar CTA --}}
                    <div x-show="!sidebarCollapsed" class="mt-4 rounded-xl border border-border bg-card p-3 text-center">
                        <svg class="mx-auto h-8 w-8 text-muted-foreground/40 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <p class="text-[10px] font-bold text-muted-foreground mb-2">Sign in to access your full library</p>
                        <a href="{{ route('login') }}" class="block w-full rounded-lg bg-primary px-3 py-2 text-xs font-bold text-primary-foreground hover:bg-primary/90 transition text-center">Sign In</a>
                        <a href="{{ route('register') }}" class="mt-1.5 block w-full rounded-lg border border-border px-3 py-2 text-xs font-bold text-foreground hover:bg-accent transition text-center">Register</a>
                    </div>
                    @endauth
                </nav>
            </div>

        </div>
    </div>

    <!-- Main Content Area -->
    <div class="flex flex-col flex-1 min-w-0 overflow-hidden">
        
        <!-- Top Header Bar -->
        <header class="flex h-16 flex-shrink-0 items-center justify-between border-b border-border bg-card text-card-foreground px-4 sm:px-6 transition-colors duration-250">
            
            <!-- Mobile Menu Toggle & Desktop Collapse Icon -->
            <div class="flex items-center gap-2 sm:gap-4 shrink-0">
                <button type="button" @click="mobileSidebarOpen = true" class="text-muted-foreground hover:text-foreground md:hidden focus:outline-none">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <button type="button" @click="sidebarCollapsed = !sidebarCollapsed" class="hidden md:flex text-muted-foreground hover:text-foreground transition focus:outline-none p-1.5 hover:bg-accent rounded-xl animate-fade-in" title="Toggle Sidebar">
                    <template x-if="!sidebarCollapsed">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 4v16" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 12H10M10 12l4-4m-4 4l4 4" />
                        </svg>
                    </template>
                    <template x-if="sidebarCollapsed">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 4v16" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 12h8m0 0l-4-4m4 4l-4 4" />
                        </svg>
                    </template>
                </button>
            </div>

            @unless(auth()->check() && auth()->user()->isMember())
                <!-- Long Search Bar close to collapsible icon -->
                <div class="flex-1 max-w-[120px] sm:max-w-xs ml-2 sm:ml-6 mr-auto">
                    <form method="GET" action="{{ route('books.index') }}" class="relative w-full">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 dark:text-slate-500">
                            <x-icon name="search" class="h-4 w-4" />
                        </span>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search books, members, ISBN..."
                               class="w-full rounded-xl border border-border bg-muted text-foreground py-2 pl-10 pr-4 text-xs placeholder:text-muted-foreground/60 transition-all duration-300 focus:bg-background focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary">
                    </form>
                </div>
            @endunless

            @if(!empty($memberHeaderAlerts))
                <div class="hidden md:flex flex-1 min-w-0 items-center px-1 sm:px-2">
                    <div class="flex w-full min-w-0 items-center gap-3 overflow-x-auto whitespace-nowrap">
                        @foreach($memberHeaderAlerts as $index => $alert)
                            <div
                                x-data="{
                                    open: false,
                                    top: 0,
                                    left: 0,
                                    width: 0,
                                    showTooltip() {
                                        const rect = this.$refs.trigger.getBoundingClientRect();
                                        this.top = rect.bottom + 10;
                                        this.left = rect.left + (rect.width / 2);
                                        this.width = Math.max(rect.width, 260);
                                        this.open = true;
                                    },
                                    hideTooltip() {
                                        this.open = false;
                                    }
                                }"
                                class="relative shrink-0"
                            >
                                <a
                                    href="{{ route('member.history') }}"
                                    x-ref="trigger"
                                    @mouseenter="showTooltip()"
                                    @mouseleave="hideTooltip()"
                                    @focus="showTooltip()"
                                    @blur="hideTooltip()"
                                    class="group inline-flex h-11 flex-1 basis-0 min-w-[190px] sm:min-w-[230px] items-center gap-3 rounded-2xl border px-3 py-2 text-left transition {{ $alert['class'] }}"
                                    title="{{ $alert['title'] }}"
                                    @php
                                         $iconBgClass = $alert['icon_class'] ?? match($alert['icon']) {
                                             'book' => 'border-slate-200 bg-slate-100 text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300',
                                             'currency' => 'border-amber-300 bg-amber-100 text-amber-700 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-300',
                                             default => 'border-rose-200 bg-rose-50 text-rose-600 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300',
                                         };
                                     @endphp
                                     <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl border {{ $iconBgClass }}">
                                         @if($alert['icon'] === 'book')
                                             <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                 <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m0-12H7.5A2.25 2.25 0 0 0 5.25 8.25v7.5A2.25 2.25 0 0 0 7.5 18h4.5m0-12h4.5A2.25 2.25 0 0 1 18.75 8.25v7.5A2.25 2.25 0 0 1 16.5 18H12m0-12v12" />
                                             </svg>
                                         @elseif($alert['icon'] === 'currency')
                                             <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                 <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m4-10.5c0-1.38-1.79-2.5-4-2.5s-4 1.12-4 2.5 1.79 2.5 4 2.5 4 1.12 4 2.5-1.79 2.5-4 2.5-4-1.12-4-2.5" />
                                             </svg>
                                         @else
                                             <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                                 <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.6h3.4a1 1 0 01.9.55l7 13.75a1 1 0 01-.9 1.45H3.3a1 1 0 01-.9-1.45l7-13.75a1 1 0 01.9-.55z" />
                                             </svg>
                                         @endif
                                     </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-[9px] font-bold uppercase tracking-[0.14em] opacity-70">{{ $alert['eyebrow'] }}</span>
                                        <span class="mt-0.5 block truncate text-[12px] font-extrabold leading-tight sm:text-[13px]">{{ $alert['value'] }}</span>
                                    </span>
                                </a>

                                <template x-teleport="body">
                                    <div
                                        x-show="open"
                                        x-cloak
                                        @mouseenter="open = true"
                                        @mouseleave="hideTooltip()"
                                        x-transition:enter="transition ease-out duration-100"
                                        x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                        x-transition:leave="transition ease-in duration-75"
                                        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                        x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                        class="rounded-2xl border border-border bg-popover p-3 shadow-2xl text-popover-foreground"
                                        :style="`position: fixed; top: ${top}px; left: ${left}px; transform: translateX(-50%); z-index: 9999; width: ${width}px;`"
                                    >
                                        <div class="space-y-1.5">
                                            @foreach($alert['details'] as $detail)
                                                <div class="text-xs font-semibold leading-snug text-foreground">
                                                    {{ $detail }}
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </template>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Right Actions Bar -->
            <div class="flex items-center justify-end gap-3 sm:gap-5 shrink-0">
                
                <!-- Role / Notify / Theme Actions -->
                <div class="flex items-center gap-2 sm:gap-3.5 text-muted-foreground dark:text-muted-foreground">
                    
                    


                    <!-- Notification Bell with Dropdown Feature -->
                    @if(auth()->check() && auth()->user()->isStaff())
                        <a href="{{ route('chat.index') }}"
                           class="relative inline-flex h-8 w-8 items-center justify-center rounded-xl transition {{ request()->routeIs('chat.*') ? 'bg-accent text-accent-foreground' : 'hover:bg-accent hover:text-accent-foreground' }}"
                           title="Member Chats">
                            @if(($chatUnreadCount ?? 0) > 0)
                                <span class="absolute inset-0 animate-ping rounded-xl bg-red-500 opacity-20"></span>
                            @endif
                            <x-icon name="chat" class="h-5 w-5" />
                            @if(($chatUnreadCount ?? 0) > 0)
                                <span class="absolute -top-0.5 -right-0.5 flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-red-500 px-0.5 text-[9px] font-bold leading-none text-white ring-1 ring-background">
                                    {{ $chatUnreadCount > 9 ? '9+' : $chatUnreadCount }}
                                </span>
                            @else
                                <span class="absolute right-1 top-1 h-2 w-2 rounded-full bg-emerald-400 ring-1 ring-background"></span>
                            @endif
                        </a>
                    @endif

                    <div class="relative">
                        @php
                            $unreadCountServer = auth()->check() ? auth()->user()->unreadNotifications->count() : 0;
                        @endphp
                        <button @click="notificationsOpen = !notificationsOpen" class="relative rounded-xl p-1.5 hover:bg-accent hover:text-accent-foreground transition" title="Notifications">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            {{-- Red count badge — shows when there are unread notifications --}}
                            <span x-show="unreadCount > 0"
                                  x-text="unreadCount > 9 ? '9+' : unreadCount"
                                  class="absolute -top-0.5 -right-0.5 flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-red-500 px-0.5 text-[9px] font-bold leading-none text-white ring-1 ring-background"
                                  :class="{{ $unreadCountServer }} > 0 ? 'flex' : 'hidden'"
                            ></span>
                        </button>
                        
                        <!-- Notification Panel Dropdown -->
                        <div x-show="notificationsOpen" @click.away="notificationsOpen = false" x-cloak
                             x-transition:enter="transition ease-out duration-100"
                             x-transition:enter-start="transform opacity-0 scale-95"
                             x-transition:enter-end="transform opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-75"
                             x-transition:leave-start="transform opacity-100 scale-100"
                             x-transition:leave-end="transform opacity-0 scale-95"
                             class="absolute right-0 mt-2.5 w-80 z-50 origin-top-right rounded-2xl bg-popover p-4 shadow-xl border border-border text-popover-foreground">
                            <div class="flex items-center justify-between border-b border-border pb-2">
                                <h3 class="text-xs font-bold text-foreground uppercase tracking-wider">Notifications</h3>
                                <button @click="markAllRead" x-show="unreadCount > 0" class="text-[10px] font-bold text-primary hover:underline">
                                    Mark all read
                                </button>
                            </div>
                            <div id="notif-list" class="mt-2.5 max-h-60 overflow-y-auto space-y-2">
                                @if(auth()->check())
                                    @php
                                        $unreadNotifications = auth()->user()->unreadNotifications->take(5);
                                    @endphp
                                    @forelse($unreadNotifications as $n)
                                        @php
                                            $currentUser = auth()->user();
                                            $nType = $n->data['type'] ?? 'generic';
                                            // Use the url stored directly in the notification data, with sensible fallbacks
                                            $nUrl = $n->data['url'] ?? match($nType) {
                                                'reservation_fulfilled', 'reservation_pending',
                                                'reservation_approved', 'reservation_denied',
                                                'reservation_cancelled' => route('reservations.index'),
                                                'overdue_reminder'      => $currentUser && $currentUser->isMember() ? route('member.history') : route('borrows.index'),
                                                'review_submitted'      => route('reviews.index'),
                                                'book_reported'         => route('reports.index'),
                                                'ai_cataloger'          => route('manage.analytics'),
                                                'stock_received'        => route('stock.global'),
                                                'chat_message'          => $n->data['url'] ?? route('chat.index'),
                                                'borrow_issued',
                                                'borrow_returned'       => $currentUser && $currentUser->isMember() ? route('member.history') : route('books.index'),
                                                default                 => route('dashboard'),
                                            };
                                            $iconDetails = match(true) {
                                                str_contains($nType, 'reservation') => [
                                                    'name' => 'document',
                                                    'bg' => 'bg-indigo-50 dark:bg-indigo-950/40 border-indigo-200 dark:border-indigo-900/30',
                                                    'text' => 'text-indigo-600 dark:text-indigo-450'
                                                ],
                                                str_contains($nType, 'overdue') => [
                                                    'name' => 'calendar',
                                                    'bg' => 'bg-amber-50 dark:bg-amber-950/40 border-amber-200 dark:border-amber-900/30',
                                                    'text' => 'text-amber-600 dark:text-amber-450'
                                                ],
                                                str_contains($nType, 'borrow') => [
                                                    'name' => 'borrows',
                                                    'bg' => 'bg-blue-50 dark:bg-blue-950/40 border-blue-200 dark:border-blue-900/30',
                                                    'text' => 'text-blue-600 dark:text-blue-450'
                                                ],
                                                str_contains($nType, 'review') => [
                                                    'name' => 'star',
                                                    'bg' => 'bg-fuchsia-50 dark:bg-fuchsia-950/40 border-fuchsia-200 dark:border-fuchsia-900/30',
                                                    'text' => 'text-fuchsia-600 dark:text-fuchsia-450'
                                                ],
                                                str_contains($nType, 'ai') => [
                                                    'name' => 'sparkles',
                                                    'bg' => 'bg-purple-50 dark:bg-purple-950/40 border-purple-200 dark:border-purple-900/30',
                                                    'text' => 'text-purple-600 dark:text-purple-450'
                                                ],
                                                str_contains($nType, 'stock') => [
                                                    'name' => 'box',
                                                    'bg' => 'bg-teal-50 dark:bg-teal-950/40 border-teal-200 dark:border-teal-900/30',
                                                    'text' => 'text-teal-600 dark:text-teal-450'
                                                ],
                                                str_contains($nType, 'chat') => [
                                                    'name' => 'chat',
                                                    'bg' => 'bg-sky-50 dark:bg-sky-950/40 border-sky-200 dark:border-sky-900/30',
                                                    'text' => 'text-sky-600 dark:text-sky-450'
                                                ],
                                                str_contains($nType, 'csv') => [
                                                    'name' => 'import',
                                                    'bg' => 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-900/30',
                                                    'text' => 'text-emerald-600 dark:text-emerald-450'
                                                ],
                                                str_contains($nType, 'pdf') => [
                                                    'name' => 'import',
                                                    'bg' => 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-900/30',
                                                    'text' => 'text-emerald-600 dark:text-emerald-450'
                                                ],
                                                default => [
                                                    'name' => 'book',
                                                    'bg' => 'bg-slate-50 dark:bg-slate-900/40 border-slate-200 dark:border-slate-800/30',
                                                    'text' => 'text-slate-650 dark:text-slate-400'
                                                ],
                                            };
                                        @endphp
                                        <button type="button"
                                            @click="
                                                fetch('/notifications/{{ $n->id }}/read', {
                                                    method: 'POST',
                                                    headers: {
                                                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                                        'Accept': 'application/json'
                                                    }
                                                }).catch(() => {});
                                                unreadCount = Math.max(0, unreadCount - 1);
                                                notificationsOpen = false;
                                                window.location.href = '{{ $nUrl }}';
                                            "
                                            class="group w-full text-left flex items-start gap-3 rounded-xl bg-muted p-2.5 border border-border hover:bg-accent hover:border-primary/30 transition cursor-pointer animate-fade-in">
                                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl border {{ $iconDetails['bg'] }} {{ $iconDetails['text'] }}">
                                                <x-icon name="{{ $iconDetails['name'] }}" class="h-4 w-4" />
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-xs font-semibold text-foreground group-hover:text-primary transition leading-snug">{{ $n->data['message'] ?? 'Notification received' }}</p>
                                                @if(!empty($n->data['book_title']))
                                                    <p class="text-[10px] text-muted-foreground mt-0.5 font-mono italic truncate">"{{ $n->data['book_title'] }}"</p>
                                                @endif
                                                <p class="text-[9px] text-muted-foreground mt-1">{{ $n->created_at->diffForHumans() }}</p>
                                            </div>
                                            <svg class="h-3 w-3 text-muted-foreground/50 group-hover:text-primary shrink-0 mt-1 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </button>
                                    @empty
                                        <p class="text-xs text-slate-450 py-3 text-center dark:text-muted-foreground">No notifications</p>
                                    @endforelse
                                @endif
                            </div>

                        </div>
                    </div>

                    <!-- Light / Dark Mode Toggle Feature -->
                    <button @click="toggleDarkMode" class="rounded-xl p-1.5 hover:bg-accent hover:text-accent-foreground transition" title="Toggle Theme">
                        <!-- Sun Icon (shown in dark mode) -->
                        <svg :class="darkMode ? 'block' : 'hidden'" class="h-5 w-5 text-amber-450 hidden dark:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707m0-12.728l.707.707m12.728 12.728l.707-.707M12 8a4 4 0 100 8 4 4 0 000-8z" />
                        </svg>
                        <!-- Moon Icon (shown in light mode) -->
                        <svg :class="!darkMode ? 'block' : 'hidden'" class="h-5 w-5 text-muted-foreground hover:text-foreground dark:hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                        </svg>
                    </button>

                </div>

                <!-- Divider -->
                <div class="h-6 w-px bg-border"></div>

                <!-- User Profile Dropdown (auth only) / Guest Sign-In Button -->
                @auth
                <div class="relative" x-data="{ profileOpen: false }">
                    <button @click="profileOpen = !profileOpen" class="group flex items-center gap-3 rounded-2xl px-1.5 py-1 focus:outline-none transition hover:bg-accent/70">
                        <!-- Circular Avatar -->
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-primary/20 bg-gradient-to-br from-blue-50 to-indigo-100 text-xs font-extrabold uppercase text-primary shadow-sm ring-2 ring-white transition group-hover:scale-105 dark:border-white/15 dark:from-[#234EF4] dark:to-[#4F6BFF] dark:text-white dark:ring-white/10 dark:shadow-[0_0_0_1px_rgba(255,255,255,0.08),0_8px_20px_rgba(35,78,244,0.28)]">
                            {{ \Illuminate\Support\Str::of($user->name)->explode(' ')->map(fn($p) => mb_substr($p,0,1))->take(2)->implode('') }}
                        </span>

                        <div class="hidden text-left md:block">
                            <div class="text-sm font-semibold text-foreground leading-none">{{ $user->name }}</div>
                            <div class="mt-1 flex items-center gap-1.5">
                                <span class="inline-flex items-center rounded-full bg-primary/10 px-1.5 py-0.5 text-[9px] font-bold text-primary ring-1 ring-inset ring-primary/20">{{ $userRoleName }}</span>
                            </div>
                        </div>
                    </button>

                    <!-- Profile Dropdown Menu -->
                    <div x-show="profileOpen" @click.away="profileOpen = false" x-cloak
                         x-transition:enter="transition ease-out duration-100"
                         x-transition:enter-start="transform opacity-0 scale-95"
                         x-transition:enter-end="transform opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-75"
                         x-transition:leave-start="transform opacity-100 scale-100"
                         x-transition:leave-end="transform opacity-0 scale-95"
                         class="absolute right-0 mt-3 w-52 z-50 origin-top-right rounded-2xl bg-popover shadow-xl border border-border text-popover-foreground overflow-hidden">

                        {{-- Account Header --}}
                        <div class="px-4 pt-3 pb-2">
                            <p class="text-[10px] font-bold text-muted-foreground uppercase tracking-widest">Account</p>
                        </div>

                        <hr class="border-border">

                        {{-- Profile & Settings --}}
                        <div class="p-1.5">
                            <a href="{{ route('system.settings') }}" @click="profileOpen = false"
                               class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-foreground hover:bg-accent hover:text-accent-foreground transition">
                                <svg class="h-4 w-4 shrink-0 text-muted-foreground" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                Profile &amp; Settings
                            </a>

                            @if(auth()->user()->isStaff())
                            <a href="{{ route('system.activity') }}" @click="profileOpen = false"
                               class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-foreground hover:bg-accent hover:text-accent-foreground transition">
                                <svg class="h-4 w-4 shrink-0 text-muted-foreground" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                Audit Logs
                            </a>
                            @endif

                            {{-- Sign Out --}}
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit"
                                        class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-destructive hover:bg-destructive/10 transition">
                                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                    </svg>
                                    Sign out
                                </button>
                            </form>
                        </div>
                    </div>

                </div>
                @else
                {{-- Guest top-bar CTA --}}
                <div class="flex items-center gap-2">
                    <a href="{{ route('login') }}" class="rounded-xl border border-border px-4 py-2 text-xs font-bold text-foreground hover:bg-accent transition">
                        Sign in
                    </a>
                    <a href="{{ route('register') }}" class="rounded-xl bg-primary px-4 py-2 text-xs font-bold text-primary-foreground hover:bg-primary/90 transition">
                        Register
                    </a>
                </div>
                @endauth
            </div>
        </header>

        <!-- Main Layout Scrollable Panel -->
        <main class="flex-1 overflow-y-auto p-6 md:p-8">
            @yield('content')
        </main>
    </div>

    <!-- Logout confirmation modal -->
    <div x-show="logoutOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
        <div class="absolute inset-0 bg-slate-900/60" @click="logoutOpen = false"></div>
        <div class="relative w-full max-w-sm rounded-2xl bg-popover p-6 text-popover-foreground shadow-xl border border-border"
             x-transition @keydown.escape.window="logoutOpen = false">
            <div class="flex items-start gap-4">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-destructive/10 text-destructive">
                    <x-icon name="logout" class="h-5 w-5" />
                </span>
                <div>
                    <h3 class="text-base font-bold text-foreground">Sign out</h3>
                    <p class="mt-1.5 text-sm text-muted-foreground leading-relaxed">Are you sure you want to end your session?</p>
                </div>
            </div>
            <div class="mt-6 flex justify-end gap-2.5">
                <button @click="logoutOpen = false"
                        class="rounded-xl border border-border px-4 py-2.5 text-sm font-semibold text-foreground hover:bg-accent hover:text-accent-foreground transition">
                    Cancel
                </button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="flex items-center gap-1.5 rounded-xl bg-destructive px-4 py-2.5 text-sm font-semibold text-destructive-foreground hover:bg-destructive/90 transition">
                        <x-icon name="logout" class="h-4 w-4" />
                        Sign out
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>
@endif

@auth
    @if(auth()->user()->isMember())
        @include('partials.member-ai-helper')
    @endif

    @if(!request()->routeIs('dashboard') && !request()->routeIs('admin.dashboard') && !request()->routeIs('librarian.dashboard') && !request()->routeIs('member.dashboard') && !request()->routeIs('logout'))
        <script>
            localStorage.setItem('lastPageUrl', {!! json_encode(request()->url()) !!});
            localStorage.setItem('lastPageTitle', {!! json_encode(trim($__env->yieldContent('title', 'Bleu Open Library'))) !!});
            localStorage.setItem('lastPageTime', new Date().toISOString());
        </script>
    @endif
@endauth

<script>
/**
 * Mark a single notification as read then navigate.
 * We fire a quick PATCH to Laravel's built-in notification read endpoint.
 */
async function markNotifRead(notifId, event) {
    // Don't await — fire and let navigation happen naturally
    fetch(`/notifications/${notifId}/read`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
            'Accept': 'application/json',
        }
    }).catch(() => {/* silent */});
    // Navigation proceeds via the href — no need to preventDefault
}
</script>

</body>
</html>
