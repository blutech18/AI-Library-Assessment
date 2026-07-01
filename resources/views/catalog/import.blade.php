@extends('layouts.app')
@section('title', 'PDF Catalog Import')

@section('content')
<div class="mx-auto max-w-4xl" x-data="pdfImport()">

    {{-- Header --}}
    <div class="mb-6 flex items-start gap-3">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
            <x-icon name="document" class="h-6 w-6" />
        </span>
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-foreground">PDF Catalog Import</h1>
            <p class="text-sm text-muted-foreground">Upload a supplier PDF and let AI extract the books for review before importing.</p>
        </div>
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

    {{-- Alerts --}}
    <div x-show="message" x-cloak class="mb-4 flex items-start gap-2 rounded-xl border px-4 py-3 text-sm font-semibold"
         :class="error ? 'border-destructive/20 bg-destructive/10 text-destructive' : 'border-success/20 bg-success/10 text-success'">
        <span x-text="message"></span>
    </div>

    {{-- Step 1: Upload --}}
    <div x-show="step === 'upload'" class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm">
        <div class="rounded-xl border-2 border-dashed border-input p-8 text-center transition duration-200"
             :class="dragging ? 'border-primary bg-primary/10' : 'border-input'"
             @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false"
             @drop.prevent="handleDrop($event)">

            <template x-if="!file">
                <div class="flex flex-col items-center">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-muted text-muted-foreground">
                        <x-icon name="import" class="h-6 w-6" />
                    </span>
                    <p class="mt-3 text-sm font-medium text-foreground">
                        Drag &amp; drop your PDF here, or
                        <button type="button" @click="$refs.file.click()" class="text-primary font-semibold underline underline-offset-2 hover:text-primary/90 transition">browse files</button>
                    </p>
                    <p class="mt-1.5 text-xs text-muted-foreground">PDF only · up to 10 MB</p>
                </div>
            </template>

            <template x-if="file">
                <div class="flex items-center justify-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400">
                        <x-icon name="document" class="h-5 w-5" />
                    </span>
                    <div class="text-left">
                        <p class="text-sm font-bold text-foreground" x-text="file.name"></p>
                        <p class="text-xs text-muted-foreground font-mono" x-text="prettySize(file.size)"></p>
                    </div>
                    <button type="button" @click="clearFile()" class="ml-2 rounded-lg p-1 text-muted-foreground hover:bg-muted hover:text-foreground" title="Remove">
                        <x-icon name="plus" class="h-4 w-4 rotate-45" />
                    </button>
                </div>
            </template>

            <input type="file" x-ref="file" accept="application/pdf" class="hidden" @change="selectFile($event.target.files[0])">
        </div>

        <div class="mt-5 flex justify-end">
            <button @click="upload" :disabled="!file || busy"
                    class="flex items-center gap-2 rounded-xl bg-[#2f54eb] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-600 shadow-sm shadow-blue-500/10 disabled:cursor-not-allowed disabled:opacity-50">
                <x-icon name="spinner" x-show="busy" x-cloak class="h-4 w-4 animate-spin" />
                <span x-text="busy ? 'Extracting…' : 'Upload & Extract'"></span>
            </button>
        </div>
    </div>

    {{-- Step 2: Preview --}}
    <div x-show="step === 'preview'" x-cloak class="overflow-hidden rounded-2xl border border-border bg-card text-card-foreground shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border px-5 py-4 bg-muted/20">
            <div>
                <h2 class="font-bold text-foreground text-sm">Review extracted books</h2>
                <p class="text-xs text-muted-foreground mt-0.5">
                    <span x-text="selectedCount" class="font-semibold text-[#2f54eb]"></span> of <span x-text="rows.length"></span> selected for import
                </p>
            </div>
            <div class="flex items-center gap-2">
                <button @click="reset" class="rounded-xl border border-border px-3.5 py-2 text-sm font-semibold text-foreground/80 hover:bg-muted transition">Start over</button>
                <button @click="confirm" :disabled="busy || selectedCount === 0"
                        class="flex items-center gap-2 rounded-xl bg-success px-4 py-2.5 text-sm font-semibold text-success-foreground hover:bg-success/90 transition shadow-sm disabled:opacity-50">
                    <x-icon name="spinner" x-show="busy" x-cloak class="h-4 w-4 animate-spin" />
                    <span x-text="busy ? 'Importing…' : 'Import selected'"></span>
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-muted text-left text-xs font-bold uppercase tracking-wider text-muted-foreground border-b border-border">
                    <tr>
                        <th class="w-10 px-5 py-3.5"><input type="checkbox" @change="toggleAll($event)" :checked="allSelected" class="rounded border-input text-primary focus:ring-ring"></th>
                        <th class="px-3 py-3.5">Title</th>
                        <th class="px-3 py-3.5">Author</th>
                        <th class="px-3 py-3.5">ISBN</th>
                        <th class="px-3 py-3.5">Year</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <template x-for="(row, i) in rows" :key="i">
                        <tr class="hover:bg-muted/50 transition" :class="!row._selected && 'opacity-50'">
                            <td class="px-5 py-4"><input type="checkbox" x-model="row._selected" class="rounded border-input text-primary focus:ring-ring"></td>
                            <td class="px-3 py-4 font-semibold text-foreground" x-text="row.title"></td>
                            <td class="px-3 py-4 text-foreground/80" x-text="row.author"></td>
                            <td class="px-3 py-4 font-mono text-xs text-muted-foreground" x-text="row.isbn || '—'"></td>
                            <td class="px-3 py-4 text-muted-foreground" x-text="row.published_year || '—'"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Step 3: Done --}}
    <div x-show="step === 'done'" x-cloak class="rounded-2xl border border-border bg-card text-card-foreground p-8 text-center shadow-sm">
        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-success/10 text-success ring-4 ring-success/20">
            <x-icon name="shield" class="h-6 w-6" />
        </span>
        <h2 class="mt-4 text-lg font-bold text-foreground">Import complete</h2>
        <p class="mt-1.5 text-sm text-muted-foreground" x-text="summary"></p>
        <div class="mt-6 flex justify-center gap-3">
            <a href="{{ route('books.index') }}" class="rounded-xl bg-[#2f54eb] px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-600 transition shadow-sm">View Catalog</a>
            <button @click="reset" class="rounded-xl border border-border px-5 py-2.5 text-sm font-semibold text-foreground/80 hover:bg-muted transition">Import another</button>
        </div>
    </div>
</div>

<script>
function pdfImport() {
    return {
        step: 'upload', file: null, busy: false, dragging: false,
        rows: [], importId: null, message: '', error: false, summary: '', poll: null,

        get stepIndex() { return { upload: 0, preview: 1, done: 2 }[this.step]; },
        get selectedCount() { return this.rows.filter(r => r._selected).length; },
        get allSelected() { return this.rows.length > 0 && this.selectedCount === this.rows.length; },

        prettySize(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / 1048576).toFixed(1) + ' MB';
        },
        selectFile(f) {
            this.message = '';
            if (!f) return;
            if (f.type !== 'application/pdf') { this.flash('Only PDF files are allowed.', true); return; }
            if (f.size > 10 * 1048576) { this.flash('File exceeds the 10 MB limit.', true); return; }
            this.file = f;
        },
        handleDrop(e) { this.dragging = false; this.selectFile(e.dataTransfer.files[0]); },
        clearFile() { this.file = null; this.$refs.file.value = ''; },
        flash(msg, isError = false) { this.message = msg; this.error = isError; },

        async upload() {
            this.busy = true; this.message = '';
            const fd = new FormData(); fd.append('catalog', this.file);
            const { ok, data } = await api('/catalog/upload', { method: 'POST', body: fd });
            if (!ok) { this.busy = false; this.flash(data?.message || 'Upload rejected.', true); return; }
            this.importId = data.import_id;
            this.flash('Extracting books with AI… this may take a few seconds.');
            this.poll = setInterval(() => this.check(), 2500);
        },
        async check() {
            const { data } = await api('/catalog/status/' + this.importId);
            if (!data) return;
            if (data.status === 'completed') {
                clearInterval(this.poll); this.busy = false;
                this.rows = (data.books || []).map(b => ({ ...b, _selected: true }));
                if (this.rows.length) { this.step = 'preview'; this.message = ''; }
                else { this.flash('No books could be extracted from this PDF.', true); }
            } else if (data.status === 'failed') {
                clearInterval(this.poll); this.busy = false;
                this.flash(data.error || 'Extraction failed.', true);
            }
        },
        toggleAll(e) { this.rows.forEach(r => r._selected = e.target.checked); },
        async confirm() {
            const selected = this.rows.filter(r => r._selected).map(({ _selected, ...b }) => b);
            if (!selected.length) return;
            this.busy = true;
            const { ok, data } = await api('/catalog/confirm', { method: 'POST', body: { books: selected } });
            this.busy = false;
            if (ok) {
                this.summary = `Imported ${data.imported} book(s)` + (data.skipped ? `, skipped ${data.skipped} duplicate(s).` : '.');
                this.step = 'done'; this.message = '';
            } else { this.flash('Import failed. Please try again.', true); }
        },
        reset() {
            this.step = 'upload'; this.rows = []; this.file = null;
            this.importId = null; this.message = ''; this.error = false; this.summary = '';
            if (this.$refs.file) this.$refs.file.value = '';
        }
    };
}
</script>
@endsection
