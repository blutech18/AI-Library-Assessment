@extends('layouts.app')
@section('title', 'AI Cataloger')

@section('content')
<div x-data="aiDashboard()" class="pb-12">
    <!-- Header -->
    <div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex items-start gap-3">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                <x-icon name="sparkles" class="h-5 w-5" />
            </span>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-foreground font-serif">AI Cataloger</h1>
                <p class="text-xs text-muted-foreground mt-0.5 font-sans font-medium">Auto-generate genre, summary, and category metadata from minimal book information.</p>
            </div>
        </div>
        
        <div class="flex items-center gap-2">
            <span class="flex h-2.5 w-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
            <span class="text-xs font-semibold text-muted-foreground">Live Monitoring</span>
        </div>
    </div>

    <!-- Loading State -->
    <div x-show="loading" class="flex flex-col items-center justify-center py-16" x-cloak>
        <x-icon name="spinner" class="h-8 w-8 text-primary animate-spin mb-4" />
        <p class="text-sm font-medium text-muted-foreground">Loading dashboard analytics...</p>
    </div>

    <!-- Dashboard Content -->
    <div x-show="!loading" class="space-y-6" x-cloak>
        <!-- Metrics Row -->
        <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
            <!-- Processing (Orange) -->
            <div class="relative overflow-hidden rounded-2xl border border-amber-500/20 bg-gradient-to-br from-amber-500 to-orange-600 p-5 text-white shadow-lg shadow-amber-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-amber-500/30 flex flex-col justify-between min-h-[110px] group">
                <div class="relative z-10 flex items-center justify-between">
                    <p class="text-[10px] font-extrabold uppercase tracking-widest text-white/80">Processing</p>
                    <x-icon name="spinner" class="h-4.5 w-4.5 text-white/80" ::class="metrics.processing > 0 ? 'animate-spin' : ''" />
                </div>
                <p class="relative z-10 text-3xl font-black tracking-tight" x-text="metrics.processing"></p>
                <div class="absolute bottom-0 inset-x-0 h-1 bg-white/20" x-show="metrics.processing > 0"></div>
            </div>

            <!-- Completed Today (Green) -->
            <div class="relative overflow-hidden rounded-2xl border border-emerald-500/20 bg-gradient-to-br from-emerald-500 to-teal-600 p-5 text-white shadow-lg shadow-emerald-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-emerald-500/30 flex flex-col justify-between min-h-[110px] group">
                <div class="relative z-10 flex items-center justify-between">
                    <p class="text-[10px] font-extrabold uppercase tracking-widest text-white/80">Completed Today</p>
                    <x-icon name="book" class="h-4.5 w-4.5 text-white/80" />
                </div>
                <p class="relative z-10 text-3xl font-black tracking-tight" x-text="metrics.completed"></p>
            </div>

            <!-- Failed Jobs (Red) -->
            <div class="relative overflow-hidden rounded-2xl border border-rose-500/20 bg-gradient-to-br from-rose-500 to-pink-600 p-5 text-white shadow-lg shadow-rose-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-rose-500/30 flex flex-col justify-between min-h-[110px] group" :class="metrics.failed > 0 ? 'shadow-[0_0_20px_rgba(244,63,94,0.5)] border-rose-400/40' : ''">
                <div class="relative z-10 flex items-center justify-between">
                    <p class="text-[10px] font-extrabold uppercase tracking-widest text-white/80">Failed Jobs</p>
                    <x-icon name="close" class="h-4.5 w-4.5 text-white/80" />
                </div>
                <p class="relative z-10 text-3xl font-black tracking-tight" x-text="metrics.failed"></p>
            </div>

            <!-- Average Latency (Blue) -->
            <div class="relative overflow-hidden rounded-2xl border border-blue-500/20 bg-gradient-to-br from-blue-500 to-indigo-600 p-5 text-white shadow-lg shadow-blue-500/20 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-blue-500/30 flex flex-col justify-between min-h-[110px] group">
                <div class="relative z-10 flex items-center justify-between">
                    <p class="text-[10px] font-extrabold uppercase tracking-widest text-white/80">Avg. Latency</p>
                    <x-icon name="chart" class="h-4.5 w-4.5 text-white/80" />
                </div>
                <p class="relative z-10 text-3xl font-black tracking-tight" x-text="metrics.latency"></p>
            </div>
        </div>

        <!-- Choose Book to Catalog Card -->
        <div class="rounded-2xl border border-border bg-indigo-50/30 dark:bg-indigo-950/10 p-5 shadow-xs flex flex-col md:flex-row items-center justify-between gap-4">
            <div class="flex items-start gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-100 dark:bg-indigo-900 text-indigo-650 dark:text-indigo-400">
                    <x-icon name="sparkles" class="h-4.5 w-4.5" />
                </span>
                <div>
                    <h3 class="text-xs font-bold text-indigo-900 dark:text-indigo-200 uppercase tracking-wider">Catalog Chosen Book</h3>
                    <p class="text-[10px] text-indigo-700/80 dark:text-indigo-300/80 mt-0.5 leading-tight">
                        Select a book from the library to trigger AI tag, genre, and summary generation.
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-3 w-full md:w-auto">
                <select x-model="chosenBookId" class="rounded-xl border border-border bg-background text-foreground text-xs px-3.5 py-2 shadow-sm focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary w-full md:w-72">
                    <option value="">-- Select a Book --</option>
                    @foreach($books as $b)
                        <option value="{{ $b->id }}">{{ $b->title }} (by {{ $b->author }})</option>
                    @endforeach
                </select>
                <button @click="catalogChosenBook" :disabled="!chosenBookId || processingChosen"
                        class="shrink-0 inline-flex items-center justify-center gap-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-750 px-4 py-2 text-xs font-bold text-white transition shadow-sm disabled:opacity-50">
                    <x-icon name="sparkles" x-show="!processingChosen" class="h-3.5 w-3.5" />
                    <x-icon name="spinner" x-show="processingChosen" class="h-3.5 w-3.5 animate-spin" />
                    <span>Generate Tags</span>
                </button>
            </div>
        </div>

        <!-- Middle Workspace Grid -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Left Column: Processing Queue -->
            <div class="lg:col-span-5 min-w-0 rounded-2xl border border-border bg-card p-6 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-4 border-b border-border pb-3">
                        <h2 class="text-sm font-bold text-foreground font-sans uppercase tracking-wider flex items-center gap-1.5">
                            <x-icon name="collection" class="h-4.5 w-4.5 text-muted-foreground" />
                            <span>Processing Queue</span>
                        </h2>
                        <span class="rounded-full bg-slate-100 dark:bg-slate-800 text-[10px] font-mono px-2 py-0.5" x-text="queue.length + ' active'"></span>
                    </div>

                    <div class="space-y-3 max-h-[350px] overflow-y-auto pr-1">
                        <template x-for="job in queue" :key="job.id">
                            <div class="rounded-xl border border-border bg-background p-3.5 flex items-center justify-between gap-3 shadow-xs">
                                <div class="min-w-0">
                                    <h4 class="text-xs font-bold text-foreground truncate font-sans" x-text="job.title"></h4>
                                    <p class="text-[10px] text-muted-foreground truncate mt-0.5" x-text="'by ' + job.author"></p>
                                    
                                    <!-- Error message details -->
                                    <p x-show="job.error_message" class="text-[9px] text-destructive font-medium mt-1 font-mono leading-tight" x-text="job.error_message" x-cloak></p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <!-- Status Badges -->
                                    <template x-if="job.ai_status === 'pending' || job.ai_status === 'processing'">
                                        <span class="inline-flex items-center gap-1 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-600 px-2 py-1 text-[9px] font-bold uppercase tracking-wider">
                                            <x-icon name="spinner" class="h-2.5 w-2.5 animate-spin" />
                                            <span>Processing</span>
                                        </span>
                                    </template>
                                    
                                    <template x-if="job.ai_status === 'failed'">
                                        <div class="flex items-center gap-1.5">
                                            <span class="inline-flex items-center gap-1 rounded-lg bg-red-50 dark:bg-red-950/40 text-red-600 px-2 py-1 text-[9px] font-bold uppercase tracking-wider">
                                                <span>Failed</span>
                                            </span>
                                            <button @click="retryJob(job.id)" :disabled="retryingId === job.id"
                                                    class="inline-flex items-center justify-center rounded-lg border border-border bg-card p-1 text-xs text-foreground hover:bg-muted transition duration-200 shadow-sm disabled:opacity-50">
                                                <x-icon name="borrows" class="h-3 w-3" ::class="retryingId === job.id ? 'animate-spin' : ''" />
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <template x-if="queue.length === 0">
                            <div class="py-12 text-center">
                                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-50 dark:bg-slate-800/30 text-muted-foreground mx-auto mb-3">
                                    <x-icon name="book" class="h-5 w-5" />
                                </span>
                                <p class="text-xs font-semibold text-muted-foreground">No active or failed jobs</p>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Right Column: Latest AI Output -->
            <div class="lg:col-span-7 min-w-0 rounded-2xl border border-border bg-card p-6 shadow-sm">
                <div class="flex items-center justify-between mb-4 border-b border-border pb-3">
                    <h2 class="text-sm font-bold text-foreground font-sans uppercase tracking-wider flex items-center gap-1.5">
                        <x-icon name="sparkles" class="h-4.5 w-4.5 text-primary" />
                        <span>Latest AI Output</span>
                    </h2>
                    
                    <template x-if="latest">
                        <span class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider">
                            <x-icon name="shield" class="h-2.5 w-2.5" />
                            <span>Saved to catalog</span>
                        </span>
                    </template>
                </div>

                <div class="min-h-[280px]">
                    <template x-if="latest">
                        <div class="space-y-4">
                            <!-- Title details -->
                            <div>
                                <h3 class="text-lg font-bold font-serif text-foreground leading-snug" x-text="latest.title"></h3>
                                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                                    <span class="inline-flex items-center rounded-lg bg-slate-100 dark:bg-slate-800 px-2 py-0.5 font-bold text-slate-700 dark:text-slate-355" x-text="latest.genre"></span>
                                    <span class="text-muted-foreground font-medium" x-text="'Released ' + latest.published_year"></span>
                                    <span class="text-slate-300 dark:text-slate-700">&middot;</span>
                                    <span class="text-muted-foreground font-medium flex items-center gap-1">
                                        <x-icon name="chart" class="h-3.5 w-3.5 text-blue-500" />
                                        <span x-text="'Confidence: ' + (latest.confidence * 100) + '%'"></span>
                                    </span>
                                </div>
                            </div>

                            <!-- Suggested Categories -->
                            <div>
                                <h4 class="text-[10px] font-bold text-muted-foreground uppercase tracking-wider mb-2">Suggested Categories</h4>
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="cat in latest.categories" :key="cat">
                                        <span class="inline-flex items-center rounded-lg bg-blue-50 dark:bg-blue-950/30 text-[10px] font-bold text-primary px-2 py-0.5" x-text="cat"></span>
                                    </template>
                                </div>
                            </div>

                            <!-- Description -->
                            <div>
                                <h4 class="text-[10px] font-bold text-muted-foreground uppercase tracking-wider mb-1.5">AI Description Summary</h4>
                                <p class="text-xs text-foreground/90 dark:text-slate-200 leading-relaxed font-sans" x-text="latest.description"></p>
                            </div>
                        </div>
                    </template>

                    <template x-if="!latest">
                        <div class="flex flex-col items-center justify-center py-20 text-center">
                            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-50 dark:bg-slate-800/30 text-muted-foreground mb-4">
                                <x-icon name="sparkles" class="h-6 w-6" />
                            </span>
                            <h3 class="text-xs font-bold text-foreground">No output generated yet</h3>
                            <p class="text-[11px] text-muted-foreground mt-1 max-w-xs">AI-generated metadata summaries will display here once the cataloger processes a book.</p>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <!-- Bottom: Recently Processed -->
        <div class="rounded-2xl border border-border bg-card p-6 shadow-sm">
            <h3 class="text-sm font-bold text-foreground font-sans uppercase tracking-wider flex items-center gap-1.5 mb-4 border-b border-border pb-3">
                <x-icon name="document" class="h-4.5 w-4.5 text-muted-foreground" />
                <span>Recently Processed</span>
            </h3>

            <div class="overflow-x-auto -mx-6">
                <div class="inline-block min-w-full align-middle px-6">
                    <div class="overflow-hidden border border-border rounded-xl">
                        <table class="library-data-table min-w-full divide-y divide-border">
                            <thead class="bg-muted text-muted-foreground">
                                <tr>
                                    <th scope="col" class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider">Book</th>
                                    <th scope="col" class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider">Genre</th>
                                    <th scope="col" class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider">Categories</th>
                                    <th scope="col" class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border bg-card text-card-foreground">
                                <template x-for="book in recentlyProcessed" :key="book.id">
                                    <tr class="hover:bg-muted/50 transition">
                                        <td class="whitespace-nowrap px-5 py-4">
                                            <a :href="'/books/' + book.id" class="text-xs font-bold text-foreground hover:text-primary transition font-sans" x-text="book.title"></a>
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4">
                                            <span class="text-xs text-muted-foreground" x-text="book.genre || '-'"></span>
                                        </td>
                                        <td class="px-5 py-4">
                                            <div class="flex flex-wrap gap-1">
                                                <template x-for="cat in book.categories" :key="cat">
                                                    <span class="inline-flex items-center rounded-lg bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[9px] font-bold text-slate-700 dark:text-slate-300" x-text="cat"></span>
                                                </template>
                                                <span x-show="book.categories.length === 0" class="text-xs text-muted-foreground">-</span>
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4">
                                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 px-2 py-0.5 text-[10px] font-bold">
                                                <span>Completed</span>
                                            </span>
                                        </td>
                                    </tr>
                                </template>

                                <template x-if="recentlyProcessed.length === 0">
                                    <tr>
                                        <td colspan="4" class="py-12 text-center text-xs text-muted-foreground">
                                            No completed AI cataloging jobs found.
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function aiDashboard() {
    return {
        metrics: { processing: 0, completed: 0, failed: 0, latency: '4.2s' },
        queue: [],
        latest: null,
        recentlyProcessed: [],
        selectableBooks: [],
        chosenBookId: '',
        processingChosen: false,
        loading: true,
        pollingInterval: null,
        retryingId: null,

        async init() {
            await this.load();
            this.startPollingIfNeeded();
        },

        destroy() {
            this.stopPolling();
        },

        startPollingIfNeeded() {
            if (this.metrics.processing > 0) {
                if (!this.pollingInterval) {
                    this.pollingInterval = setInterval(async () => {
                        await this.load();
                    }, 5000);
                }
            } else {
                this.stopPolling();
            }
        },

        stopPolling() {
            if (this.pollingInterval) {
                clearInterval(this.pollingInterval);
                this.pollingInterval = null;
            }
        },

        async load() {
            const { ok, data } = await api('/catalog/ai-stats');
            if (ok && data) {
                this.metrics = data.metrics;
                this.queue = data.queue;
                this.latest = data.latest;
                this.recentlyProcessed = data.recently_processed;
                this.selectableBooks = data.selectable_books || [];
                this.startPollingIfNeeded();
            }
            this.loading = false;
        },

        async retryJob(bookId) {
            this.retryingId = bookId;
            const { ok } = await api('/books/' + bookId + '/ai-retry', { method: 'POST' });
            if (ok) {
                await this.load();
            }
            this.retryingId = null;
        },

        async catalogChosenBook() {
            if (!this.chosenBookId) return;
            this.processingChosen = true;
            const { ok } = await api('/books/' + this.chosenBookId + '/ai-retry', { method: 'POST' });
            if (ok) {
                this.chosenBookId = '';
                await this.load();
            }
            this.processingChosen = false;
        }
    };
}
</script>
@endsection
