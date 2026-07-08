@extends('layouts.app')
@section('title', 'Check-In Kiosk')

@section('content')
<div x-data="visitKiosk()" class="mx-auto flex min-h-[72vh] max-w-5xl items-center">
    <div class="grid w-full overflow-hidden rounded-2xl border border-border bg-card shadow-sm lg:grid-cols-[0.9fr_1.1fr]">
        <div class="flex flex-col justify-between border-b border-border bg-muted/20 p-8 lg:border-b-0 lg:border-r">
            <div>
                <div class="inline-flex items-center gap-2 rounded-full border border-primary/20 bg-primary/10 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-primary">
                    <span class="h-2 w-2 rounded-full bg-primary"></span>
                    Library Visits
                </div>
                <h1 class="mt-5 text-3xl font-black tracking-tight text-foreground sm:text-4xl">Check-In Kiosk</h1>
                <p class="mt-3 max-w-sm text-sm font-semibold leading-6 text-muted-foreground">For entrance use. Students can check themselves in when they arrive and check out before leaving.</p>
            </div>

            <div class="mt-8 grid gap-3 text-sm">
                <div class="rounded-xl border border-border bg-card p-4">
                    <p class="text-[10px] font-black uppercase tracking-wider text-muted-foreground">Accepted Input</p>
                    <p class="mt-1 font-bold text-foreground">Member code, school email, or full name</p>
                </div>
                <div class="rounded-xl border border-border bg-card p-4">
                    <p class="text-[10px] font-black uppercase tracking-wider text-muted-foreground">Best Setup</p>
                    <p class="mt-1 font-bold text-foreground">Tablet near the library entrance</p>
                </div>
            </div>
        </div>

        <div class="p-6 sm:p-8">
            <div class="mx-auto max-w-xl space-y-5">
                <div>
                    <label class="block text-[10px] font-black uppercase tracking-wider text-muted-foreground">Member Code / Email / Name</label>
                    <input x-model="identifier" @keydown.enter.prevent="checkIn" autofocus placeholder="LIB-00042"
                           class="mt-2 w-full rounded-2xl border border-input bg-background px-5 py-5 text-center text-2xl font-black tracking-wide text-foreground shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>

                <div>
                    <label class="block text-[10px] font-black uppercase tracking-wider text-muted-foreground">Visit Purpose</label>
                    <select x-model="purpose" class="mt-2 w-full rounded-2xl border border-input bg-background px-5 py-4 text-base font-bold text-foreground shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                        <option value="Study">Study</option>
                        <option value="Borrow / Return">Borrow / Return</option>
                        <option value="Research">Research</option>
                        <option value="Computer Use">Computer Use</option>
                        <option value="Event / Class">Event / Class</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div x-show="busy" x-cloak class="overflow-hidden rounded-full bg-muted">
                    <div class="h-2 w-2/3 animate-pulse rounded-full bg-primary"></div>
                </div>

                <p x-show="message" x-cloak class="rounded-2xl px-5 py-4 text-center text-sm font-black"
                   :class="error ? 'bg-red-50 text-red-700 ring-1 ring-red-200 dark:bg-red-950/30 dark:text-red-300 dark:ring-red-800' : 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/30 dark:text-emerald-300 dark:ring-emerald-800'"
                   x-text="message"></p>

                <div class="grid gap-3 sm:grid-cols-2">
                    <button type="button" @click="checkIn" :disabled="busy" class="rounded-2xl bg-emerald-600 px-6 py-6 text-base font-black text-white shadow-sm transition hover:bg-emerald-700 disabled:opacity-50">
                        <span x-text="busy ? 'Working...' : 'Check In'"></span>
                    </button>
                    <button type="button" @click="checkOut" :disabled="busy" class="rounded-2xl border border-border bg-card px-6 py-6 text-base font-black text-foreground shadow-sm transition hover:bg-accent disabled:opacity-50">
                        <span x-text="busy ? 'Working...' : 'Check Out'"></span>
                    </button>
                </div>

                <div class="border-t border-border pt-5 text-center">
                    <a href="{{ route('visits.index') }}" class="text-xs font-black text-muted-foreground transition hover:text-primary">Back to Library Visits</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function visitKiosk() {
    return {
        identifier: '',
        purpose: 'Study',
        busy: false,
        message: '',
        error: false,
        async checkIn() {
            await this.submit('/visits/check-in', { identifier: this.identifier, purpose: this.purpose });
        },
        async checkOut() {
            await this.submit('/visits/check-out', { identifier: this.identifier });
        },
        async submit(url, body) {
            if (!this.identifier.trim()) {
                this.error = true;
                this.message = 'Enter your member code or name first.';
                return;
            }

            this.busy = true;
            this.message = '';
            this.error = false;
            const { ok, data } = await api(url, { method: 'POST', body });
            this.busy = false;
            this.error = !ok;
            const errors = data?.errors ? Object.values(data.errors).flat() : [];
            this.message = errors[0] || data?.message || (ok ? 'Done.' : 'Could not complete visit action.');
            if (ok) {
                this.identifier = '';
            }
        }
    };
}
</script>
@endsection
