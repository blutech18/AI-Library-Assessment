<?php

namespace App\Providers;

use App\Events\BookCreated;
use App\Events\BookReturned;
use App\Listeners\DispatchBookMetadataGeneration;
use App\Listeners\NotifyNextReservation;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * Event to listener mappings (AC-84).
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        BookCreated::class => [
            DispatchBookMetadataGeneration::class,
        ],
        BookReturned::class => [
            NotifyNextReservation::class,
        ],
    ];

    public function boot(): void
    {
        static::$shouldDiscoverEvents = false;
    }
}
