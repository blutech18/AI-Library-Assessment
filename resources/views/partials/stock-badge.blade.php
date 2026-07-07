@php
    $badgeBook = $book ?? null;
    $resolvedStatus = $status ?? $badgeBook?->stock_status ?? 'available';
    $availableCopies = $availableCopies ?? $badgeBook?->available_copies;
    $totalCopies = $totalCopies ?? $badgeBook?->total_copies;

    $displayStatus = $resolvedStatus;
    if ($resolvedStatus === 'unavailable' && $totalCopies > 0 && $availableCopies <= 0) {
        $displayStatus = 'checked_out';
    }

    $map = [
        'available' => [
            'Available',
            'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400',
            'bg-emerald-500 dark:bg-emerald-400',
        ],
        'new' => [
            'New Arrival',
            'bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-400',
            'bg-sky-500 dark:bg-sky-400',
        ],
        'upcoming' => [
            'Incoming',
            'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-400',
            'bg-indigo-500 dark:bg-indigo-400',
        ],
        'checked_out' => [
            'Checked Out',
            'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400',
            'bg-amber-500 dark:bg-amber-400',
        ],
        'unavailable' => [
            'Out of Stock',
            'bg-red-50 text-red-700 dark:bg-red-950/40 dark:text-red-400',
            'bg-red-500 dark:bg-red-400',
        ],
    ];

    [$label, $classes, $dotClass] = $map[$displayStatus] ?? $map['available'];
    $baseClass = $baseClass ?? 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[9px] font-bold uppercase tracking-wider';
@endphp
<span class="{{ $baseClass }} {{ $classes }}">
    <span class="h-1 w-1 rounded-full {{ $dotClass }}"></span>
    {{ $label }}
</span>
