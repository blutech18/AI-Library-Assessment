@php
    $map = [
        'upcoming' => ['Incoming', 'bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400'],
        'new' => ['Available', 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-800 dark:text-emerald-400'],
        'unavailable' => ['Unavailable', 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400'],
        'available' => ['Available', 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-800 dark:text-emerald-400'],
    ];
    [$label, $classes] = $map[$status] ?? ['Available', 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-800 dark:text-emerald-400'];
@endphp
<span class="library-chip {{ $classes }}">{{ $label }}</span>
