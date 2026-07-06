@extends('layouts.app')
@section('title', 'Admin Dashboard')

@section('content')
    @include('dashboards.partials.staff-platform', [
        'roleLabel' => 'Admin',
        'subtitle' => 'Monitor library operations, staff accounts, catalog health, and member activity.',
    ])
@endsection
