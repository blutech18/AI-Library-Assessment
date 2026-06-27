<?php

namespace App\Events;

use App\Models\Borrow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BookReturned
{
    use Dispatchable, SerializesModels;

    public function __construct(public Borrow $borrow)
    {
    }
}
