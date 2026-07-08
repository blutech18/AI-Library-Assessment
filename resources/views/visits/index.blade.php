@extends('layouts.app')
@section('title', 'Library Visits')

@section('content')
<div x-data="visitBoard()" x-init="start()" class="space-y-6">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <div class="inline-flex items-center gap-2 rounded-full border border-emerald-500/20 bg-emerald-500/10 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-700 dark:text-emerald-300">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                Live Floor Board
            </div>
            <h1 class="mt-3 text-2xl font-black tracking-tight text-foreground">Library Visits</h1>
            <p class="mt-1 max-w-2xl text-sm font-semibold text-muted-foreground">Track who is inside, check members in or out, and review today's physical library activity.</p>
        </div>
        <div class="flex flex-col gap-2 sm:flex-row">
            <button type="button" @click="refresh" :disabled="loading" class="inline-flex items-center justify-center rounded-xl border border-border bg-card px-4 py-2.5 text-xs font-black text-foreground shadow-sm transition hover:bg-accent disabled:opacity-50">
                <span x-text="loading ? 'Refreshing...' : 'Refresh Board'"></span>
            </button>
            <a href="{{ route('visits.kiosk') }}" class="inline-flex items-center justify-center rounded-xl bg-primary px-4 py-2.5 text-xs font-black text-white shadow-sm transition hover:opacity-90">
                Open Kiosk Mode
            </a>
        </div>
    </div>

    <div x-show="loading" x-cloak class="h-1 overflow-hidden rounded-full bg-muted">
        <div class="h-full w-1/2 animate-pulse rounded-full bg-primary"></div>
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-emerald-500/20 bg-emerald-500/10 p-5 shadow-sm">
            <p class="text-[10px] font-black uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Inside Now</p>
            <p class="mt-2 text-3xl font-black text-foreground" x-text="stats.active_count ?? {{ $visitStats['inside'] }}"></p>
            <p class="mt-1 text-xs font-bold text-muted-foreground">Currently checked in</p>
        </div>
        <div class="rounded-2xl border border-sky-500/20 bg-sky-500/10 p-5 shadow-sm">
            <p class="text-[10px] font-black uppercase tracking-wider text-sky-700 dark:text-sky-300">Visits Today</p>
            <p class="mt-2 text-3xl font-black text-foreground" x-text="stats.today_count ?? {{ $visitStats['today'] }}"></p>
            <p class="mt-1 text-xs font-bold text-muted-foreground">Total arrivals today</p>
        </div>
        <div class="rounded-2xl border border-violet-500/20 bg-violet-500/10 p-5 shadow-sm">
            <p class="text-[10px] font-black uppercase tracking-wider text-violet-700 dark:text-violet-300">Average Dwell</p>
            <p class="mt-2 text-3xl font-black text-foreground"><span x-text="stats.average_minutes_today ?? {{ $visitStats['average_minutes'] }}"></span>m</p>
            <p class="mt-1 text-xs font-bold text-muted-foreground">Average visit length</p>
        </div>
        <div class="rounded-2xl border border-amber-500/20 bg-amber-500/10 p-5 shadow-sm">
            <p class="text-[10px] font-black uppercase tracking-wider text-amber-700 dark:text-amber-300">Long Open Visits</p>
            <p class="mt-2 text-3xl font-black text-foreground" x-text="longOpenCount()"></p>
            <p class="mt-1 text-xs font-bold text-muted-foreground">Open for 4+ hours</p>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-[380px_minmax(0,1fr)]">
        <div class="rounded-2xl border border-border bg-card p-6 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-black text-foreground">Manual Check-In / Out</h2>
                    <p class="mt-1 text-xs font-semibold text-muted-foreground">Use a member code, exact email, or unique name match.</p>
                </div>
                <span class="rounded-full bg-muted px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-muted-foreground">Staff</span>
            </div>

            <div class="mt-5 space-y-4">
                <div>
                    <label class="block text-[10px] font-black uppercase tracking-wider text-muted-foreground">Member Code / Email / Name</label>
                    <input x-model="form.identifier" @keydown.enter.prevent="checkIn" type="text" placeholder="LIB-00042"
                           class="mt-1.5 w-full rounded-xl border border-input bg-background px-4 py-3 text-sm font-bold text-foreground shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase tracking-wider text-muted-foreground">Purpose</label>
                    <select x-model="form.purpose" class="mt-1.5 w-full rounded-xl border border-input bg-background px-4 py-3 text-sm font-bold text-foreground shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                        <option value="Study">Study</option>
                        <option value="Borrow / Return">Borrow / Return</option>
                        <option value="Research">Research</option>
                        <option value="Computer Use">Computer Use</option>
                        <option value="Event / Class">Event / Class</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div x-show="busy" x-cloak class="overflow-hidden rounded-full bg-muted">
                    <div class="h-1.5 w-2/3 animate-pulse rounded-full bg-primary"></div>
                </div>

                <p x-show="message" x-cloak class="rounded-xl px-4 py-3 text-xs font-black"
                   :class="error ? 'bg-red-50 text-red-700 ring-1 ring-red-200 dark:bg-red-950/30 dark:text-red-300 dark:ring-red-800' : 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/30 dark:text-emerald-300 dark:ring-emerald-800'"
                   x-text="message"></p>

                <div class="grid grid-cols-2 gap-2">
                    <button type="button" @click="checkIn" :disabled="busy" class="rounded-xl bg-emerald-600 px-4 py-3 text-xs font-black text-white shadow-sm transition hover:bg-emerald-700 disabled:opacity-50">Check In</button>
                    <button type="button" @click="checkOut" :disabled="busy" class="rounded-xl border border-border bg-card px-4 py-3 text-xs font-black text-foreground shadow-sm transition hover:bg-accent disabled:opacity-50">Check Out</button>
                </div>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-border bg-card shadow-sm">
            <div class="flex flex-col gap-2 border-b border-border px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-black text-foreground">Currently In Library</h2>
                    <p class="mt-1 text-xs font-semibold text-muted-foreground">Live board of active visits.</p>
                </div>
                <span class="w-fit rounded-full bg-emerald-500/10 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-700 ring-1 ring-emerald-500/20 dark:text-emerald-300" x-text="(stats.active_count ?? active.length) + ' inside'"></span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-border bg-muted/20 text-left text-[10px] font-black uppercase tracking-wider text-muted-foreground">
                        <tr>
                            <th class="px-5 py-3">Member</th>
                            <th class="px-5 py-3">Purpose</th>
                            <th class="px-5 py-3">Checked In</th>
                            <th class="px-5 py-3">Dwell</th>
                            <th class="px-5 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <template x-for="visit in active" :key="visit.id">
                            <tr class="transition hover:bg-muted/20">
                                <td class="px-5 py-4">
                                    <p class="font-black text-foreground" x-text="visit.member_name"></p>
                                    <p class="font-mono text-[10px] font-bold text-muted-foreground" x-text="visit.member_code"></p>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full bg-muted px-2.5 py-1 text-xs font-bold text-muted-foreground" x-text="visit.purpose || 'N/A'"></span>
                                </td>
                                <td class="px-5 py-4 font-mono text-xs text-muted-foreground" x-text="formatTime(visit.checked_in_at)"></td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-black"
                                          :class="visit.duration_minutes >= 240 ? 'bg-amber-500/10 text-amber-700 ring-1 ring-amber-500/20 dark:text-amber-300' : 'bg-emerald-500/10 text-emerald-700 ring-1 ring-emerald-500/20 dark:text-emerald-300'"
                                          x-text="visit.duration_label"></span>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <button type="button" @click="checkOutVisit(visit.id)" :disabled="busy" class="rounded-lg border border-border px-3 py-1.5 text-xs font-black text-foreground transition hover:bg-accent disabled:opacity-50">Check Out</button>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="active.length === 0">
                            <td colspan="5" class="px-5 py-12 text-center text-sm font-semibold text-muted-foreground">No active visits right now.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-border bg-card shadow-sm">
        <div class="flex flex-col gap-1 border-b border-border px-6 py-5">
            <h2 class="text-base font-black text-foreground">Today's Visit Log</h2>
            <p class="text-xs font-semibold text-muted-foreground">Completed and active visits recorded today.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-border bg-muted/20 text-left text-[10px] font-black uppercase tracking-wider text-muted-foreground">
                    <tr>
                        <th class="px-5 py-3">Member</th>
                        <th class="px-5 py-3">Purpose</th>
                        <th class="px-5 py-3">In</th>
                        <th class="px-5 py-3">Out</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Duration</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($todayVisits as $visit)
                        <tr class="transition hover:bg-muted/20">
                            <td class="px-5 py-4">
                                <a href="{{ route('members.show', $visit->member) }}" class="font-black text-foreground hover:text-primary hover:underline">{{ $visit->member->user->name }}</a>
                                <p class="font-mono text-[10px] font-bold text-muted-foreground">{{ $visit->member->member_code }}</p>
                            </td>
                            <td class="px-5 py-4 text-muted-foreground">{{ $visit->purpose ?: 'N/A' }}</td>
                            <td class="px-5 py-4 font-mono text-xs">{{ optional($visit->checked_in_at)->format('g:i A') }}</td>
                            <td class="px-5 py-4 font-mono text-xs">{{ optional($visit->checked_out_at)->format('g:i A') ?: '-' }}</td>
                            <td class="px-5 py-4">
                                @if($visit->checked_out_at)
                                    <span class="rounded-full bg-sky-500/10 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-sky-700 ring-1 ring-sky-500/20 dark:text-sky-300">Checked Out</span>
                                @elseif($visit->duration_minutes >= 240)
                                    <span class="rounded-full bg-amber-500/10 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-amber-700 ring-1 ring-amber-500/20 dark:text-amber-300">Long Visit</span>
                                @else
                                    <span class="rounded-full bg-emerald-500/10 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-700 ring-1 ring-emerald-500/20 dark:text-emerald-300">Inside</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 font-bold">{{ $visit->duration_label }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-sm font-semibold text-muted-foreground">No visits logged today.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($todayVisits->hasPages())
            <div class="border-t border-border px-5 py-4">{{ $todayVisits->links() }}</div>
        @endif
    </div>
</div>

<script>
function visitBoard() {
    return {
        active: [],
        stats: {},
        busy: false,
        loading: false,
        error: false,
        message: '',
        timer: null,
        form: { identifier: '', purpose: 'Study' },
        start() {
            this.refresh();
            this.timer = setInterval(() => this.refresh(false), 30000);
        },
        async refresh(showLoader = true) {
            if (showLoader) this.loading = true;
            const { ok, data } = await api('/visits');
            if (showLoader) this.loading = false;
            if (ok && data) {
                this.active = data.active || [];
                this.stats = data;
            }
        },
        longOpenCount() {
            return this.active.filter((visit) => Number(visit.duration_minutes || 0) >= 240).length;
        },
        async checkIn() {
            await this.submit('/visits/check-in', { identifier: this.form.identifier, purpose: this.form.purpose });
        },
        async checkOut() {
            await this.submit('/visits/check-out', { identifier: this.form.identifier });
        },
        async checkOutVisit(id) {
            await this.submit('/visits/check-out', { visit_id: id });
        },
        async submit(url, body) {
            this.busy = true;
            this.message = '';
            this.error = false;
            const { ok, data } = await api(url, { method: 'POST', body });
            this.busy = false;
            this.error = !ok;
            const errors = data?.errors ? Object.values(data.errors).flat() : [];
            this.message = errors[0] || data?.message || (ok ? 'Done.' : 'Could not complete visit action.');
            if (ok) {
                this.form.identifier = '';
                await this.refresh();
            }
        },
        formatTime(value) {
            if (!value) return '-';
            return new Date(value).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
        }
    };
}
</script>
@endsection
