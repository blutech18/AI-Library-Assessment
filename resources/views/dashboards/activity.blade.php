@extends('layouts.app')
@section('title', 'Activity Logs')

@section('content')
<div class="mb-6 flex items-start gap-3">
    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
    </span>
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-foreground">Activity Logs</h1>
        <p class="text-sm text-muted-foreground font-medium font-sans">Audit log and live feed of library activities and events.</p>
    </div>
</div>

<div class="rounded-2xl border border-border bg-card text-card-foreground p-6 shadow-sm">
    <div class="flow-root">
        <ul role="list" class="-mb-8">
            @forelse($activities as $act)
                <li>
                    <div class="relative pb-8">
                        @unless($loop->last)
                            <span class="absolute top-4 left-4 -ml-px h-full w-0.5 bg-border" aria-hidden="true"></span>
                        @endunless
                        <div class="relative flex space-x-3">
                            <div>
                                <span class="flex h-8 w-8 items-center justify-center rounded-full {{ $act['color'] }} text-white ring-8 ring-card">
                                    @if($act['type'] === 'borrow')
                                        <x-icon name="borrows" class="h-4 w-4" />
                                    @elseif($act['type'] === 'reservation')
                                        <x-icon name="calendar" class="h-4 w-4" />
                                    @else
                                        <x-icon name="star" class="h-4 w-4" />
                                    @endif
                                </span>
                            </div>
                            <div class="flex min-w-0 flex-1 justify-between space-x-4 pt-1.5">
                                <div>
                                    <p class="text-sm text-foreground/80">
                                        <span class="font-bold text-foreground">{{ $act['user'] }}</span>
                                        {{ strtolower(explode(" '", $act['title'])[0]) }}
                                        <span class="font-semibold text-primary">"{{ explode(" '", $act['title'])[1] ?? '' }}</span>
                                    </p>
                                </div>
                                <div class="whitespace-nowrap text-right text-xs text-muted-foreground font-mono">
                                    {{ \Carbon\Carbon::parse($act['time'])->diffForHumans() }}
                                </div>
                            </div>
                        </div>
                    </div>
                </li>
            @empty
                <p class="text-xs text-muted-foreground py-3 text-center">No recent activity logs.</p>
            @endforelse
        </ul>
    </div>
</div>
@endsection
