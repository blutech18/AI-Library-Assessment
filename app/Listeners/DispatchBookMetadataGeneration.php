<?php

namespace App\Listeners;

use App\Events\BookCreated;
use App\Jobs\GenerateBookMetadata;

class DispatchBookMetadataGeneration
{
    /**
     * AC-57/AC-58: dispatch the queued AI cataloger job on book creation.
     */
    public function handle(BookCreated $event): void
    {
        GenerateBookMetadata::dispatch($event->book->id, auth()->id());
    }
}
