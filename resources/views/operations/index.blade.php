@extends('layouts.app')
@section('title', 'CSV Import')

@section('content')
<div class="mx-auto max-w-4xl" x-data="csvImport()">

    {{-- Header --}}
    <div class="mb-6 flex items-start justify-between gap-3">
        <div class="flex items-start gap-3">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                <x-icon name="import" class="h-6 w-6" />
            </span>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-foreground">CSV Import</h1>
                <p class="text-sm text-muted-foreground">Bulk import books from a CSV file — preview for duplicates, pick what to import.</p>
            </div>
        </div>
        <a href="{{ route('books.index') }}"
           class="inline-flex items-center gap-1.5 rounded-xl border border-border bg-background px-3.5 py-2 text-xs font-bold text-foreground shadow-sm transition-all duration-200 hover:bg-muted shrink-0">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Back
        </a>
    </div>

    {{-- Stepper --}}
    <ol class="mb-6 flex items-center gap-2 text-sm">
        @php $steps = [['upload','Upload'],['preview','Review'],['done','Import']]; @endphp
        @foreach($steps as $i => [$key, $label])
            @php $n = $i + 1; @endphp
            <li class="flex items-center gap-2">
                <span class="flex h-7 w-7 items-center justify-center rounded-full border text-xs font-bold transition"
                      :class="stepIndex >= {{ $i }} ? 'border-primary bg-primary text-primary-foreground shadow-sm' : 'border-input bg-card text-muted-foreground'">{{ $n }}</span>
                <span class="font-bold" :class="stepIndex >= {{ $i }} ? 'text-foreground' : 'text-muted-foreground'">{{ $label }}</span>
                @unless($loop->last)<span class="mx-2 h-px w-8 bg-border"></span>@endunless
            </li>
        @endforeach
    </ol>

    {{-- Alert banner --}}
    <div x-show="message" x-cloak class="mb-4 flex items-start gap-2 rounded-xl border px-4 py-3 text-sm font-semibold"
         :class="error ? 'border-destructive/20 bg-destructive/10 text-destructive' : 'border-success/20 bg-success/10 text-success'">
        <span x-text="message"></span>
    </div>

    {{-- ─────────────────────────── STEP 1: Upload ─────────────────────────── --}}
    <div x-show="step === 'upload'" class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm">

        {{-- Drop zone --}}
        <div class="group cursor-pointer rounded-xl border-2 border-dashed border-input p-8 text-center transition duration-200"
             :class="dragging ? 'border-primary bg-primary/10' : 'border-input hover:border-primary/60'"
             @click="!file && $refs.file.click()"
             @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false"
             @drop.prevent="handleDrop($event)">

            <template x-if="!file">
                <div class="flex flex-col items-center">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-muted text-muted-foreground">
                        <x-icon name="import" class="h-6 w-6" />
                    </span>
                    <p class="mt-3 text-sm font-medium text-foreground">
                        Drag &amp; drop your CSV here, or
                        <button type="button" @click.stop="$refs.file.click()" class="text-primary font-semibold hover:text-primary/90 transition">browse files</button>
                    </p>
                    <p class="mt-1.5 text-xs text-muted-foreground">CSV only · columns: <code class="font-mono bg-muted px-1 rounded">title, author, isbn, genre, description, total_copies</code></p>
                </div>
            </template>

            <template x-if="file">
                <div class="flex items-center justify-center gap-3 min-w-0">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                    <div class="text-left min-w-0">
                        <p class="text-sm font-bold text-foreground truncate max-w-[150px] sm:max-w-md" x-text="file.name" :title="file.name"></p>
                        <p class="text-xs text-muted-foreground font-mono" x-text="prettySize(file.size)"></p>
                    </div>
                    <button type="button" @click.stop="clearFile()" class="ml-2 shrink-0 rounded-lg p-1 text-muted-foreground hover:bg-muted hover:text-foreground" title="Remove">
                        <x-icon name="plus" class="h-4 w-4 rotate-45" />
                    </button>
                </div>
            </template>

            <input type="file" x-ref="file" accept=".csv,text/csv" class="hidden" @change="selectFile($event.target.files[0])">
        </div>

        {{-- Progress + submit row --}}
        <div class="mt-5 flex items-center justify-between gap-4">
            <div x-show="busy" x-cloak class="flex-grow">
                <p class="text-xs text-muted-foreground mb-1">Parsing CSV and checking for duplicates…</p>
                <div class="h-2 w-full rounded-full bg-muted overflow-hidden">
                    <div class="h-full bg-primary animate-pulse" style="width:40%"></div>
                </div>
            </div>
            <div x-show="!busy" class="flex-grow"></div>

            <button @click="upload" :disabled="!file || busy"
                    class="flex items-center gap-2 rounded-xl bg-primary text-primary-foreground px-5 py-2.5 text-sm font-semibold transition hover:opacity-90 shadow-sm shadow-blue-500/10 disabled:cursor-not-allowed disabled:opacity-50">
                <x-icon name="spinner" x-show="busy" x-cloak class="h-4 w-4 animate-spin" />
                <span x-text="busy ? 'Parsing…' : 'Upload &amp; Preview'"></span>
            </button>
        </div>

        {{-- Column reference --}}
        <details class="mt-5 text-xs text-muted-foreground">
            <summary class="cursor-pointer font-semibold hover:text-foreground transition select-none">CSV column reference</summary>
            <div class="mt-2 overflow-x-auto rounded-lg border border-border">
                <table class="w-full text-left">
                    <thead class="bg-muted text-[10px] font-bold uppercase tracking-wider text-muted-foreground">
                        <tr>
                            <th class="px-3 py-2">Column</th>
                            <th class="px-3 py-2">Required?</th>
                            <th class="px-3 py-2">Example</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach([
                            ['title','Yes','The Great Gatsby'],
                            ['author','No','F. Scott Fitzgerald'],
                            ['isbn','No','9780743273565'],
                            ['genre','No','Fiction'],
                            ['description','No','A novel about...'],
                            ['total_copies','No','3'],
                        ] as [$col,$req,$ex])
                        <tr>
                            <td class="px-3 py-2 font-mono font-semibold text-foreground">{{ $col }}</td>
                            <td class="px-3 py-2">{{ $req }}</td>
                            <td class="px-3 py-2 italic">{{ $ex }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    </div>

    {{-- ─────────────────────────── STEP 2: Preview ────────────────────────── --}}
    <div x-show="step === 'preview'" x-cloak class="overflow-hidden rounded-2xl border border-border bg-card text-card-foreground shadow-sm">

        {{-- Preview toolbar --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border px-5 py-4 bg-muted/20">
            <div>
                <h2 class="font-bold text-foreground text-sm">Review extracted books</h2>
                <p class="text-xs text-muted-foreground mt-0.5">
                    <span x-text="selectedCount" class="font-semibold text-primary"></span> of
                    <span x-text="rows.length"></span> selected &mdash;
                    <span x-text="dupCount" class="font-semibold text-amber-600 dark:text-amber-400"></span> duplicate(s) flagged
                </p>
            </div>
            <div class="flex items-center gap-2">
                <button @click="reset" class="rounded-xl border border-border px-3.5 py-2 text-sm font-semibold text-foreground/80 hover:bg-muted transition">Start over</button>
                <button @click="doImport" :disabled="busy || selectedCount === 0"
                        class="flex items-center gap-2 rounded-xl bg-success px-4 py-2.5 text-sm font-semibold text-success-foreground hover:bg-success/90 transition shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                    <x-icon name="spinner" x-show="busy" x-cloak class="h-4 w-4 animate-spin" />
                    <span x-text="busy ? 'Importing…' : 'Import selected'"></span>
                </button>
            </div>
        </div>

        {{-- Filter tabs --}}
        <div class="flex items-center gap-1 border-b border-border px-5 py-2 bg-muted/10">
            <button @click="filter = 'all'"
                    :class="filter === 'all' ? 'bg-primary/10 text-primary font-bold' : 'text-muted-foreground hover:bg-muted'"
                    class="rounded-lg px-3 py-1 text-xs transition">All (<span x-text="rows.length"></span>)</button>
            <button @click="filter = 'new'"
                    :class="filter === 'new' ? 'bg-success/10 text-success font-bold' : 'text-muted-foreground hover:bg-muted'"
                    class="rounded-lg px-3 py-1 text-xs transition">New only (<span x-text="rows.filter(r => !r.duplicate).length"></span>)</button>
            <button @click="filter = 'dup'"
                    :class="filter === 'dup' ? 'bg-amber-100 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400 font-bold' : 'text-muted-foreground hover:bg-muted'"
                    class="rounded-lg px-3 py-1 text-xs transition">Duplicates (<span x-text="dupCount"></span>)</button>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="library-data-table w-full text-sm">
                <thead class="bg-muted text-left text-xs font-bold uppercase tracking-wider text-muted-foreground border-b border-border">
                    <tr>
                        <th class="w-10 px-5 py-3.5">
                            <input type="checkbox" @change="toggleAll($event)" :checked="allSelected && filteredRows.length > 0"
                                   class="rounded border-input text-primary focus:ring-ring">
                        </th>
                        <th class="px-3 py-3.5">Title</th>
                        <th class="px-3 py-3.5">Author</th>
                        <th class="px-3 py-3.5">ISBN</th>
                        <th class="px-3 py-3.5">Copies</th>
                        <th class="px-3 py-3.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <template x-for="(row, i) in filteredRows" :key="i">
                        <tr class="hover:bg-muted/50 transition" :class="!row._selected && 'opacity-50'">
                            <td class="px-5 py-4">
                                <input type="checkbox" x-model="row._selected" class="rounded border-input text-primary focus:ring-ring">
                            </td>
                            <td class="px-3 py-4 font-semibold text-foreground" x-text="row.title"></td>
                            <td class="px-3 py-4 text-foreground/80" x-text="row.author || '—'"></td>
                            <td class="px-3 py-4 font-mono text-xs text-muted-foreground" x-text="row.isbn || '—'"></td>
                            <td class="px-3 py-4 text-muted-foreground" x-text="row.total_copies"></td>
                            <td class="px-3 py-4">
                                <template x-if="row.duplicate">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 dark:bg-amber-950/40 px-2 py-0.5 text-xs font-semibold text-amber-700 dark:text-amber-400"
                                          :title="row.duplicate">
                                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                                        </svg>
                                        Duplicate
                                    </span>
                                </template>
                                <template x-if="!row.duplicate">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-success/10 px-2 py-0.5 text-xs font-semibold text-success">
                                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                                        </svg>
                                        New
                                    </span>
                                </template>
                            </td>
                        </tr>
                    </template>
                    <template x-if="filteredRows.length === 0">
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-sm text-muted-foreground">No rows match this filter.</td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- Footer note --}}
        <div class="border-t border-border px-5 py-3 bg-muted/10">
            <p class="text-xs text-muted-foreground">
                Duplicates are pre-deselected. You can still choose to import them by ticking their checkbox.
            </p>
        </div>
    </div>

    {{-- ─────────────────────────── STEP 3: Done ───────────────────────────── --}}
    <div x-show="step === 'done'" x-cloak class="rounded-2xl border border-border bg-card text-card-foreground p-8 text-center shadow-sm">
        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-success/10 text-success ring-4 ring-success/20">
            <x-icon name="shield" class="h-6 w-6" />
        </span>
        <h2 class="mt-4 text-lg font-bold text-foreground">Import complete</h2>
        <p class="mt-1.5 text-sm text-muted-foreground" x-text="summary"></p>
        <div class="mt-6 flex justify-center gap-3">
            <a href="{{ route('books.index') }}" class="rounded-xl bg-primary text-primary-foreground px-5 py-2.5 text-sm font-semibold text-white hover:opacity-90 transition shadow-sm">View Catalog</a>
            <button @click="reset" class="rounded-xl border border-border px-5 py-2.5 text-sm font-semibold text-foreground/80 hover:bg-muted transition">Import another</button>
        </div>
    </div>

</div>

<script>
function csvImport() {
    return {
        step: 'upload', file: null, busy: false, dragging: false,
        rows: [], message: '', error: false, summary: '',
        filter: 'all',

        get stepIndex()      { return { upload: 0, preview: 1, done: 2 }[this.step]; },
        get selectedCount()  { return this.rows.filter(r => r._selected).length; },
        get allSelected()    { return this.filteredRows.length > 0 && this.filteredRows.every(r => r._selected); },
        get dupCount()       { return this.rows.filter(r => r.duplicate).length; },
        get filteredRows() {
            if (this.filter === 'new') return this.rows.filter(r => !r.duplicate);
            if (this.filter === 'dup') return this.rows.filter(r => r.duplicate);
            return this.rows;
        },

        prettySize(bytes) {
            if (bytes < 1024)    return bytes + ' B';
            if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / 1048576).toFixed(1) + ' MB';
        },
        selectFile(f) {
            this.message = '';
            if (!f) return;
            const ext = f.name.split('.').pop().toLowerCase();
            if (!['csv'].includes(ext)) { this.flash('Only .csv files are allowed.', true); return; }
            if (f.size > 5 * 1048576) { this.flash('File exceeds the 5 MB limit.', true); return; }
            this.file = f;
        },
        handleDrop(e) { this.dragging = false; this.selectFile(e.dataTransfer.files[0]); },
        clearFile()   { this.file = null; this.$refs.file.value = ''; },
        flash(msg, isError = false) { this.message = msg; this.error = isError; },

        async upload() {
            this.busy = true; this.message = '';
            const fd = new FormData();
            fd.append('csv_file', this.file);

            const { ok, data } = await api('/csv/preview', { method: 'POST', body: fd });
            this.busy = false;

            if (!ok) {
                this.flash(data?.message || (data?.errors?.csv_file?.[0]) || 'Upload failed.', true);
                return;
            }

            this.rows = (data.rows || []).map((r, i) => ({ ...r, _key: i }));
            this.filter = 'all';

            if (this.rows.length) {
                this.step = 'preview';
                this.message = '';
            } else {
                this.flash('No valid book rows were found in the CSV.', true);
            }
        },

        toggleAll(e) {
            this.filteredRows.forEach(r => r._selected = e.target.checked);
        },

        async doImport() {
            const selected = this.rows.filter(r => r._selected).map(({ _key, duplicate, ...b }) => b);
            if (!selected.length) return;
            this.busy = true; this.message = '';

            const { ok, data } = await api('/csv/confirm', {
                method: 'POST',
                body: { books: selected },
            });
            this.busy = false;

            if (ok) {
                this.summary = `Imported ${data.imported} book(s)` +
                    (data.skipped ? `, skipped ${data.skipped} duplicate(s).` : '.');
                this.step = 'done';
                this.message = '';
            } else {
                this.flash(data?.message || 'Import failed. Please try again.', true);
            }
        },

        reset() {
            this.step = 'upload'; this.rows = []; this.file = null;
            this.message = ''; this.error = false; this.summary = '';
            this.filter = 'all';
            if (this.$refs.file) this.$refs.file.value = '';
        },
    };
}
</script>
@endsection
