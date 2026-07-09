@extends('layouts.app')
@section('title', 'Borrow Issue Report')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div class="rounded-3xl border border-border bg-card p-6 shadow-sm">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-[10px] font-extrabold uppercase tracking-widest text-muted-foreground">Borrow issue report</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-foreground">Report a lost or damaged book</h1>
                <p class="mt-1 text-sm text-muted-foreground">Tell staff what happened so they can review the borrow record and decide the next step.</p>
            </div>
            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-rose-500/10 text-rose-600">
                <x-icon name="document" class="h-5 w-5" />
            </div>
        </div>
    </div>

    <div class="rounded-3xl border border-border bg-card p-6 shadow-sm">
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-2xl border border-border bg-muted/20 p-4">
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-muted-foreground">Book</p>
                <p class="mt-1 font-bold text-foreground">{{ $borrow->book->title ?? 'Unknown book' }}</p>
                <p class="mt-1 text-xs text-muted-foreground">{{ $borrow->book->author ?? 'Unknown author' }}</p>
            </div>
            <div class="rounded-2xl border border-border bg-muted/20 p-4">
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-muted-foreground">Borrow status</p>
                <p class="mt-1 font-bold text-foreground uppercase">{{ $borrow->status }}</p>
                <p class="mt-1 text-xs text-muted-foreground">
                    Due {{ optional($borrow->due_date)->format('M j, Y') }}.
                    @if($borrow->returned_at)
                        Returned {{ optional($borrow->returned_at)->format('M j, Y') }}.
                    @endif
                </p>
            </div>
        </div>

        <form method="POST" action="{{ route('member.issue-reports.store', $borrow) }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-muted-foreground">Issue type</label>
                <select name="issue_type" required class="mt-1.5 block w-full rounded-2xl border border-input bg-background px-4 py-3 text-sm text-foreground shadow-sm focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary @error('issue_type') border-red-500 @enderror">
                    <option value="lost" @selected(old('issue_type') === 'lost')>Lost</option>
                    <option value="damaged" @selected(old('issue_type') === 'damaged')>Damaged</option>
                </select>
                @error('issue_type')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-muted-foreground">Details</label>
                <textarea name="details" rows="6" required minlength="20" maxlength="2000"
                    placeholder="Explain what happened, when you noticed it, and any relevant context..."
                    class="mt-1.5 block w-full rounded-2xl border border-input bg-background px-4 py-3 text-sm text-foreground shadow-sm focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary @error('details') border-red-500 @enderror">{{ old('details') }}</textarea>
                <p class="mt-1.5 text-[11px] text-muted-foreground">Keep it factual so staff can review the report fairly.</p>
                @error('details')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3">
                <a href="{{ route('member.history') }}" class="inline-flex items-center justify-center rounded-xl border border-border bg-background px-4 py-2.5 text-sm font-bold text-foreground transition hover:bg-muted">
                    Cancel
                </a>
                <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-primary px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:opacity-90 active:scale-95">
                    Submit Report
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
