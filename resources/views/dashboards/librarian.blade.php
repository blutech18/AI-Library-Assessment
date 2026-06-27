@extends('layouts.app')
@section('title', 'Librarian Dashboard')

@section('content')
<div class="mb-6 flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-bold">Librarian Dashboard</h1>
        <p class="text-sm text-slate-500">Day-to-day catalog, circulation, and stock operations.</p>
    </div>
    <span class="rounded-full bg-emerald-600 px-3 py-1 text-xs font-medium text-white">LIBRARIAN</span>
</div>

@include('partials.staff-stats')

{{-- Operational quick actions (no staff administration for librarians) --}}
<div class="mt-6 rounded-xl bg-white p-6 shadow">
    <h2 class="mb-4 text-lg font-semibold">Quick Actions</h2>
    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
        <a href="{{ route('borrows.index') }}" class="flex flex-col items-center gap-2 rounded-lg bg-emerald-50 p-4 text-center hover:bg-emerald-100">
            <x-icon name="borrows" class="h-6 w-6 text-emerald-700" /><p class="text-sm font-medium text-emerald-800">Issue / Return</p>
        </a>
        <a href="{{ route('books.create') }}" class="flex flex-col items-center gap-2 rounded-lg bg-slate-50 p-4 text-center hover:bg-slate-100">
            <x-icon name="plus" class="h-6 w-6 text-slate-700" /><p class="text-sm font-medium">Add Book</p>
        </a>
        <a href="{{ route('catalog.import') }}" class="flex flex-col items-center gap-2 rounded-lg bg-slate-50 p-4 text-center hover:bg-slate-100">
            <x-icon name="document" class="h-6 w-6 text-slate-700" /><p class="text-sm font-medium">PDF Import</p>
        </a>
        <a href="{{ route('members.index') }}" class="flex flex-col items-center gap-2 rounded-lg bg-slate-50 p-4 text-center hover:bg-slate-100">
            <x-icon name="users" class="h-6 w-6 text-slate-700" /><p class="text-sm font-medium">Members</p>
        </a>
    </div>
</div>
@endsection
