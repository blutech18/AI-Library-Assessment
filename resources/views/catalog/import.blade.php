@extends('layouts.app')
@section('title', 'PDF Catalog Import')

@section('content')
<div class="mx-auto max-w-4xl" x-data="pdfImport()">

    {{-- Header --}}
    <div class="mb-6 flex items-start gap-3">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-white">
            <x-icon name="document" class="h-6 w-6" />
        </span>
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">PDF Catalog Import</h1>
            <p class="text-sm text-slate-500">Upload a supplier PDF and let AI extract the books for review before importing.</p>
        </div>
    </div>

    {{-- Stepper --}}
    <ol class="mb-6 flex items-center gap-2 text-sm">
        @php $steps = [['upload','Upload'],['preview','Review'],['done','Import']]; @endphp
        @foreach($steps as $i => [$key, $label])
            @php $n = $i + 1; @endphp
            <li class="flex items-center gap-2">
                <span class="flex h-7 w-7 items-center justify-center rounded-full border text-xs font-semibold transition"
                      :class="stepIndex >= {{ $i }} ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 bg-white text-slate-400'">{{ $n }}</span>
                <span class="font-medium" :class="stepIndex >= {{ $i }} ? 'text-slate-900' : 'text-slate-400'">{{ $label }}</span>
                @unless($loop->last)<span class="mx-2 h-px w-8 bg-slate-200"></span>@endunless
            </li>
        @endforeach
    </ol>

    {{-- Alerts --}}
    <div x-show="message" x-cloak class="mb-4 flex items-start gap-2 rounded-lg border px-4 py-3 text-sm"
         :class="error ? 'border-red-200 bg-red-50 text-red-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700'">
        <span x-text="message"></span>
    </div>

    {{-- Step 1: Upload --}}
    <div x-show="step === 'upload'" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="rounded-xl border-2 border-dashed p-8 text-center transition"
             :class="dragging ? 'border-slate-900 bg-slate-50' : 'border-slate-300'"
             @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false"
             @drop.prevent="handleDrop($event)">

            <template x-if="!file">
                <div class="flex flex-col items-center">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                        <x-icon name="import" class="h-6 w-6" />
                    </span>
                    <p class="mt-3 text-sm font-medium text-slate-700">
                        Drag &amp; drop your PDF here, or
                        <button type="button" @click="$refs.file.click()" class="text-slate-900 underline underline-offset-2 hover:text-slate-700">browse</button>
                    </p>
                    <p class="mt-1 text-xs text-slate-400">PDF only · up to 10 MB</p>
                </div>
            </template>

            <template x-if="file">
                <div class="flex items-center justify-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-red-50 text-red-600">
                        <x-icon name="document" class="h-5 w-5" />
                    </span>
                    <div class="text-left">
                        <p class="text-sm font-medium text-slate-800" x-text="file.name"></p>
                        <p class="text-xs text-slate-400" x-text="prettySize(file.size)"></p>
                    </div>
                    <button type="button" @click="clearFile()" class="ml-2 rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700" title="Remove">
                        <x-icon name="plus" class="h-4 w-4 rotate-45" />
                    </button>
                </div>
            </template>

            <input type="file" x-ref="file" accept="application/pdf" class="hidden" @change="selectFile($event.target.files[0])">
        </div>

        <div class="mt-5 flex justify-end">
            <button @click="upload" :disabled="!file || busy"
                    class="flex items-center gap-2 rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-50">
                <x-icon name="spinner" x-show="busy" x-cloak class="h-4 w-4 animate-spin" />
                <span x-text="busy ? 'Extracting…' : 'Upload & Extract'"></span>
            </button>
        </div>
    </div>

    {{-- Step 2: Preview --}}
    <div x-show="step === 'preview'" x-cloak class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
            <div>
                <h2 class="font-semibold text-slate-900">Review extracted books</h2>
                <p class="text-xs text-slate-500">
                    <span x-text="selectedCount"></span> of <span x-text="rows.length"></span> selected for import
                </p>
            </div>
            <div class="flex items-center gap-2">
                <button @click="reset" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Start over</button>
                <button @click="confirm" :disabled="busy || selectedCount === 0"
                        class="flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50">
                    <x-icon name="spinner" x-show="busy" x-cloak class="h-4 w-4 animate-spin" />
                    <span x-text="busy ? 'Importing…' : 'Import selected'"></span>
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="w-10 px-5 py-3"><input type="checkbox" @change="toggleAll($event)" :checked="allSelected" class="rounded border-slate-300 text-slate-900 focus:ring-slate-900"></th>
                        <th class="px-3 py-3">Title</th>
                        <th class="px-3 py-3">Author</th>
                        <th class="px-3 py-3">ISBN</th>
                        <th class="px-3 py-3">Year</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="(row, i) in rows" :key="i">
                        <tr class="hover:bg-slate-50" :class="!row._selected && 'opacity-50'">
                            <td class="px-5 py-3"><input type="checkbox" x-model="row._selected" class="rounded border-slate-300 text-slate-900 focus:ring-slate-900"></td>
                            <td class="px-3 py-3 font-medium text-slate-800" x-text="row.title"></td>
                            <td class="px-3 py-3 text-slate-600" x-text="row.author"></td>
                            <td class="px-3 py-3 font-mono text-xs text-slate-500" x-text="row.isbn || '—'"></td>
                            <td class="px-3 py-3 text-slate-500" x-text="row.published_year || '—'"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Step 3: Done --}}
    <div x-show="step === 'done'" x-cloak class="rounded-xl border border-slate-200 bg-white p-8 text-center shadow-sm">
        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
            <x-icon name="shield" class="h-6 w-6" />
        </span>
        <h2 class="mt-4 text-lg font-semibold text-slate-900">Import complete</h2>
        <p class="mt-1 text-sm text-slate-500" x-text="summary"></p>
        <div class="mt-6 flex justify-center gap-2">
            <a href="{{ route('books.index') }}" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">View catalog</a>
            <button @click="reset" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Import another</button>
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
