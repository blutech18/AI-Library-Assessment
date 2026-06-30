@extends('layouts.app')
@section('title', 'System Stats & Analytics')

@section('content')
{{-- Banner --}}
<div class="mb-6">
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-blue-600 to-[#2f54eb] text-white p-6 shadow-lg shadow-blue-500/10">
        <div class="absolute -right-10 -top-10 h-40 w-40 rounded-full bg-white/10 blur-xl"></div>
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <span class="inline-flex items-center rounded-full bg-white/20 px-2.5 py-0.5 text-[10px] font-bold tracking-wider uppercase text-white">System Stats</span>
                <h2 class="mt-2 text-2xl font-bold tracking-tight md:text-3xl">LIBRARY SYSTEM ANALYTICS</h2>
                <p class="mt-1 text-sm text-blue-100 flex items-center gap-1.5">
                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 002 2h2a2 2 0 002-2z" />
                    </svg>
                    <span>Real-time library catalog metrics, circulation levels, and category groupings.</span>
                </p>
            </div>
        </div>
    </div>
</div>

{{-- Original stats widgets (total books, active borrows, overdue, members, stock, top genres) --}}
@include('partials.staff-stats')

{{-- Staff counts stats --}}
<div class="mt-8 rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm transition duration-250">
    <h3 class="text-sm font-bold text-foreground dark:text-slate-200 tracking-tight mb-4">Internal Staff Count</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="rounded-xl bg-muted text-foreground p-4 border border-border">
            <p class="text-xs font-semibold text-muted-foreground dark:text-muted-foreground uppercase tracking-wider">Administrators</p>
            <p class="mt-1 text-2xl font-bold text-foreground dark:text-slate-200">{{ $stats['admins'] }}</p>
        </div>
        <div class="rounded-xl bg-muted text-foreground p-4 border border-border">
            <p class="text-xs font-semibold text-muted-foreground dark:text-muted-foreground uppercase tracking-wider">Librarians</p>
            <p class="mt-1 text-2xl font-bold text-foreground dark:text-slate-200">{{ $stats['librarians'] }}</p>
        </div>
    </div>
</div>
@endsection
