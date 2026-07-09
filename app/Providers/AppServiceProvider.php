<?php

namespace App\Providers;

use App\Models\Book;
use App\Models\BookReport;
use App\Models\BookStock;
use App\Models\Borrow;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\FineAdjustment;
use App\Models\FinePayment;
use App\Models\Member;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\User;
use App\Observers\AuditModelObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach ([
            Book::class,
            BookReport::class,
            BookStock::class,
            Borrow::class,
            ChatMessage::class,
            ChatThread::class,
            FineAdjustment::class,
            FinePayment::class,
            Member::class,
            Reservation::class,
            Review::class,
            User::class,
        ] as $model) {
            $model::observe(AuditModelObserver::class);
        }
    }
}
