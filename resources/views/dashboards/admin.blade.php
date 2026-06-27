@extends('layouts.app')
@section('title', 'Admin Dashboard')

@section('content')
<div class="mb-6 flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-bold">Admin Dashboard</h1>
        <p class="text-sm text-slate-500">Full system overview and staff administration.</p>
    </div>
    <span class="rounded-full bg-slate-900 px-3 py-1 text-xs font-medium text-white">ADMIN</span>
</div>

@include('partials.staff-stats')

{{-- Admin-only: staff administration --}}
<div class="mt-6 rounded-xl border-2 border-slate-900/10 bg-white p-6 shadow">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-lg font-semibold">Staff Administration <span class="ml-2 rounded bg-slate-900 px-2 py-0.5 text-xs text-white">Admin only</span></h2>
            <p class="text-sm text-slate-500">Manage admin and librarian accounts.</p>
        </div>
        <a href="{{ route('admin.staff') }}" class="rounded bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">Manage Staff</a>
    </div>
    <div class="mt-4 grid grid-cols-2 gap-4">
        <div class="rounded-lg bg-slate-50 p-4">
            <p class="text-sm text-slate-500">Admins</p>
            <p class="text-2xl font-bold">{{ $stats['admins'] }}</p>
        </div>
        <div class="rounded-lg bg-slate-50 p-4">
            <p class="text-sm text-slate-500">Librarians</p>
            <p class="text-2xl font-bold">{{ $stats['librarians'] }}</p>
        </div>
    </div>
</div>

<div class="mt-6 flex flex-wrap gap-3">
    <a href="{{ route('members.index') }}" class="rounded bg-white px-4 py-2 text-sm shadow hover:shadow-md">Members</a>
    <a href="{{ route('borrows.index') }}" class="rounded bg-white px-4 py-2 text-sm shadow hover:shadow-md">Borrows</a>
    <a href="{{ route('books.index') }}" class="rounded bg-white px-4 py-2 text-sm shadow hover:shadow-md">Catalog</a>
    <a href="{{ route('catalog.import') }}" class="rounded bg-white px-4 py-2 text-sm shadow hover:shadow-md">PDF Import</a>
</div>
@endsection
