<?php

namespace App\Observers;

use App\Models\AuditLog;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;

class AuditModelObserver
{
    public function created(Model $model): void
    {
        if (! $model instanceof AuditLog) {
            app(AuditLogger::class)->modelCreated($model);
        }
    }

    public function updated(Model $model): void
    {
        if (! $model instanceof AuditLog) {
            app(AuditLogger::class)->modelUpdated($model);
        }
    }

    public function deleted(Model $model): void
    {
        if (! $model instanceof AuditLog) {
            app(AuditLogger::class)->modelDeleted($model);
        }
    }
}
