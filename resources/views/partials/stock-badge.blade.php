@php
    $map = [
        'upcoming' => ['Upcoming', 'bg-blue-100 text-blue-700'],
        'new' => ['New', 'bg-green-100 text-green-700'],
        'unavailable' => ['Unavailable', 'bg-red-100 text-red-700'],
        'available' => ['Available', 'bg-slate-100 text-foreground/80 dark:text-black'],
    ];
    [$label, $classes] = $map[$status] ?? ['Available', 'bg-slate-100 text-foreground/80'];
@endphp
<span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-medium {{ $classes }}">{{ $label }}</span>
