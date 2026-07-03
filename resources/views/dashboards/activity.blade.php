@extends('layouts.app')
@section('title', 'Activity Logs')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight text-foreground font-serif">Activity Logs</h1>
    <p class="text-xs text-muted-foreground mt-0.5 font-medium font-sans">Auditable trail of system actions across modules.</p>
</div>

@php
    $formattedLogs = [];
    
    // Add real database actions
    foreach($activities as $act) {
        $module = 'Borrow';
        if ($act['type'] === 'reservation') {
            $module = 'Reservation';
        } elseif ($act['type'] === 'review') {
            $module = 'Review';
        } elseif ($act['type'] === 'stock') {
            $module = 'Stock';
        } elseif ($act['type'] === 'report') {
            $module = 'Report';
        }
        $formattedLogs[] = [
            'module' => $module,
            'actor' => $act['user'],
            'actor_role' => $act['user_role'] ?? 'unknown',
            'action' => $act['title'],
            'when' => $act['time'] instanceof \Carbon\Carbon ? $act['time']->diffForHumans() : \Carbon\Carbon::parse($act['time'])->diffForHumans(),
            'status' => $act['status'] ?? 'Success',
            'timestamp' => $act['time'] instanceof \Carbon\Carbon ? $act['time']->timestamp : \Carbon\Carbon::parse($act['time'])->timestamp
        ];
    }
    
    // Sort by timestamp desc
    usort($formattedLogs, function($a, $b) {
        return $b['timestamp'] <=> $a['timestamp'];
    });
@endphp

<div x-data="{ 
    activeTab: 'All',
    activeRole: 'All',
    searchQuery: '',
    logs: {{ json_encode($formattedLogs) }}
}" class="space-y-8">
    <!-- Search Bar -->
    <div class="rounded-2xl border border-border bg-card p-6 shadow-sm">
        <input 
            type="text" 
            x-model="searchQuery"
            placeholder="Search by actor name, action, or module..."
            class="w-full rounded-lg border border-input bg-background text-foreground px-4 py-3 text-sm placeholder:text-muted-foreground shadow-sm transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
        <p class="text-xs text-muted-foreground mt-3" x-show="searchQuery" x-cloak>
            <span x-text="logs.filter(log => 
                log.action.toLowerCase().includes(searchQuery.toLowerCase()) || 
                log.actor.toLowerCase().includes(searchQuery.toLowerCase()) || 
                log.module.toLowerCase().includes(searchQuery.toLowerCase())
            ).length"></span> results found
        </p>
    </div>

    <!-- Filter tabs -->
    <div class="space-y-5">
        <div>
            <p class="text-xs font-bold text-muted-foreground uppercase tracking-wider mb-3">Module</p>
            <div class="flex flex-wrap gap-3">
                <template x-for="tab in ['All', 'Borrow', 'Reservation', 'AI Cataloger', 'PDF Import', 'Stock', 'Review', 'Report']">
                    <button @click="activeTab = tab" 
                            :class="activeTab === tab ? 'bg-slate-900 text-white dark:bg-slate-100 dark:text-slate-900 shadow-sm' : 'bg-muted text-muted-foreground hover:bg-accent hover:text-accent-foreground border border-border'"
                            class="rounded-xl px-4 py-2 text-xs font-semibold transition"
                            x-text="tab">
                    </button>
                </template>
            </div>
        </div>

        <div>
            <p class="text-xs font-bold text-muted-foreground uppercase tracking-wider mb-3">Actor Role</p>
            <div class="flex flex-wrap gap-3">
                <template x-for="role in ['All', 'admin', 'librarian', 'member', 'system']">
                    <button @click="activeRole = role" 
                            :class="activeRole === role ? 'bg-primary text-primary-foreground shadow-sm' : 'bg-muted text-muted-foreground hover:bg-accent hover:text-accent-foreground border border-border'"
                            class="rounded-xl px-4 py-2 text-xs font-semibold transition capitalize"
                            x-text="role">
                    </button>
                </template>
            </div>
        </div>
    </div>

    <!-- Table -->
    <div class="overflow-x-auto rounded-2xl border border-border bg-card shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="bg-muted text-muted-foreground text-xs font-bold uppercase tracking-wider border-b border-border">
                <tr>
                    <th class="px-8 py-5">Module</th>
                    <th class="px-8 py-5">Actor</th>
                    <th class="px-8 py-5">Action</th>
                    <th class="px-8 py-5">When</th>
                    <th class="px-8 py-5">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border dark:divide-slate-750">
                <template x-for="log in logs.filter(log => 
                    (activeTab === 'All' || log.module === activeTab) &&
                    (activeRole === 'All' || log.actor_role === activeRole) &&
                    (searchQuery === '' || 
                     log.action.toLowerCase().includes(searchQuery.toLowerCase()) || 
                     log.actor.toLowerCase().includes(searchQuery.toLowerCase()) || 
                     log.module.toLowerCase().includes(searchQuery.toLowerCase()))
                )" :key="log.action + log.when">
                    <tr class="hover:bg-muted/30 transition">
                        <td class="px-8 py-5 whitespace-nowrap">
                            <span :class="{
                                'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300': log.module === 'Borrow',
                                'bg-blue-100 text-blue-700 dark:bg-blue-950/40 dark:text-blue-400': log.module === 'Reservation',
                                'bg-purple-100 text-purple-700 dark:bg-purple-950/40 dark:text-purple-400': log.module === 'AI Cataloger',
                                'bg-pink-100 text-pink-700 dark:bg-pink-950/40 dark:text-pink-400': log.module === 'PDF Import',
                                'bg-amber-100 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400': log.module === 'Stock',
                                'bg-indigo-100 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-400': log.module === 'Review',
                                'bg-rose-100 text-rose-700 dark:bg-rose-950/40 dark:text-rose-400': log.module === 'Report'
                            }" class="inline-flex items-center rounded-lg px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider" x-text="log.module"></span>
                        </td>
                        <td class="px-8 py-5 whitespace-nowrap">
                            <div class="flex items-center gap-2.5">
                                <span class="font-medium text-foreground" x-text="log.actor"></span>
                                <span :class="{
                                    'bg-red-100 text-red-700 dark:bg-red-950/40 dark:text-red-400': log.actor_role === 'admin',
                                    'bg-blue-100 text-blue-700 dark:bg-blue-950/40 dark:text-blue-400': log.actor_role === 'librarian',
                                    'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300': log.actor_role === 'member',
                                    'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300': log.actor_role === 'system'
                                }" class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[9px] font-bold capitalize" x-text="log.actor_role"></span>
                            </div>
                        </td>
                        <td class="px-8 py-5 text-foreground/80 font-medium max-w-sm" x-text="log.action"></td>
                        <td class="px-8 py-5 whitespace-nowrap text-muted-foreground font-mono text-xs" x-text="log.when"></td>
                        <td class="px-8 py-5 whitespace-nowrap">
                            <span :class="{
                                'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900/50': log.status === 'Success',
                                'bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-400 border border-blue-200 dark:border-blue-900/50': log.status === 'Info',
                                'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400 border border-amber-200 dark:border-amber-900/50': log.status === 'Warning',
                                'bg-red-50 text-red-700 dark:bg-red-950/40 dark:text-red-400 border border-red-200 dark:border-red-900/50': log.status === 'Error'
                            }" class="inline-flex items-center rounded-xl px-2.5 py-0.5 text-[10px] font-bold" x-text="log.status"></span>
                        </td>
                    </tr>
                </template>
                
                <!-- Empty state -->
                <template x-if="logs.filter(log => 
                    (activeTab === 'All' || log.module === activeTab) &&
                    (activeRole === 'All' || log.actor_role === activeRole) &&
                    (searchQuery === '' || 
                     log.action.toLowerCase().includes(searchQuery.toLowerCase()) || 
                     log.actor.toLowerCase().includes(searchQuery.toLowerCase()) || 
                     log.module.toLowerCase().includes(searchQuery.toLowerCase()))
                ).length === 0">
                    <tr>
                        <td colspan="5" class="px-8 py-12 text-center text-muted-foreground">
                            No activities match your filters.
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</div>
@endsection
