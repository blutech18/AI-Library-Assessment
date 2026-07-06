@extends('layouts.app')
@section('title', 'Librarian Dashboard')

@section('content')
    @include('dashboards.partials.staff-platform', [
        'roleLabel' => 'Librarian',
        'subtitle' => 'Review circulation, reservations, overdue books, and catalog activity today.',
    ])
@endsection
