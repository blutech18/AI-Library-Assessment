<?php

namespace App\Services;

use App\Models\AuditLog;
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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuditLogger
{
    public function log(array $attributes): ?AuditLog
    {
        if (($attributes['target_type'] ?? null) === AuditLog::class) {
            return null;
        }

        $actor = $attributes['actor'] ?? Auth::user();
        unset($attributes['actor']);

        if ($actor instanceof User) {
            $attributes['actor_id'] = $attributes['actor_id'] ?? $actor->id;
            $attributes['actor_name_snapshot'] = $attributes['actor_name_snapshot'] ?? $actor->name;
            $attributes['actor_role_snapshot'] = $attributes['actor_role_snapshot'] ?? $actor->role;
        } else {
            $attributes['actor_name_snapshot'] = $attributes['actor_name_snapshot'] ?? 'System';
            $attributes['actor_role_snapshot'] = $attributes['actor_role_snapshot'] ?? 'system';
        }

        $request = request();

        $attributes['status'] = $attributes['status'] ?? 'success';
        $attributes['ip_address'] = $attributes['ip_address'] ?? ($request ? $request->ip() : null);
        $attributes['user_agent'] = $attributes['user_agent'] ?? ($request ? Str::limit((string) $request->userAgent(), 1000, '') : null);

        return AuditLog::create($attributes);
    }

    public function modelCreated(Model $model): ?AuditLog
    {
        $this->loadDisplayRelations($model);

        return $this->log([
            'event_type' => $this->eventTypeForCreated($model),
            'module' => $this->moduleFor($model),
            'target_type' => $model::class,
            'target_id' => $model->getKey(),
            'target_label' => $this->labelFor($model),
            'description' => $this->descriptionForCreated($model),
            'new_values' => $this->normalizeValues($model->getAttributes()),
        ]);
    }

    public function modelUpdated(Model $model): ?AuditLog
    {
        $changes = $model->getChanges();
        unset($changes['updated_at']);

        if ($changes === []) {
            return null;
        }

        $this->loadDisplayRelations($model);

        $oldValues = [];
        foreach (array_keys($changes) as $field) {
            $oldValues[$field] = $model->getOriginal($field);
        }

        return $this->log([
            'event_type' => $this->eventTypeForUpdated($model, $changes),
            'module' => $this->moduleFor($model),
            'target_type' => $model::class,
            'target_id' => $model->getKey(),
            'target_label' => $this->labelFor($model),
            'description' => $this->descriptionForUpdated($model, $changes, $oldValues),
            'old_values' => $this->normalizeValues($oldValues),
            'new_values' => $this->normalizeValues($changes),
            'status' => $this->statusForUpdated($model, $changes),
        ]);
    }

    public function modelDeleted(Model $model): ?AuditLog
    {
        $this->loadDisplayRelations($model);

        return $this->log([
            'event_type' => 'deleted',
            'module' => $this->moduleFor($model),
            'target_type' => $model::class,
            'target_id' => $model->getKey(),
            'target_label' => $this->labelFor($model),
            'description' => $this->moduleFor($model) . ' deleted: ' . $this->labelFor($model),
            'old_values' => $this->normalizeValues($model->getOriginal()),
            'status' => 'warning',
        ]);
    }

    public function moduleFor(Model $model): string
    {
        return match ($model::class) {
            \App\Models\Book::class => 'Books',
            BookStock::class => 'Stock',
            Borrow::class => 'Borrowing',
            Reservation::class => 'Reservations',
            Member::class => 'Members',
            FinePayment::class,
            FineAdjustment::class => 'Payments',
            User::class => 'Users',
            Review::class => 'Reviews',
            BookReport::class => 'Reports',
            ChatThread::class,
            ChatMessage::class => 'Chat',
            default => class_basename($model),
        };
    }

    public function labelFor(Model $model): string
    {
        if (isset($model->title)) {
            return (string) $model->title;
        }

        if (isset($model->name)) {
            return (string) $model->name;
        }

        if (isset($model->member_code)) {
            return (string) $model->member_code;
        }

        if ($model instanceof Borrow || $model instanceof Reservation) {
            $book = $model->relationLoaded('book') ? $model->book : null;
            $member = $model->relationLoaded('member') ? $model->member : null;

            return trim(($book->title ?? class_basename($model) . ' #' . $model->getKey()) . ' - ' . ($member?->user?->name ?? 'Member'));
        }

        if ($model instanceof FinePayment || $model instanceof FineAdjustment) {
            $member = $model->relationLoaded('member') ? $model->member : null;

            return class_basename($model) . ' - ' . ($member?->user?->name ?? 'Member');
        }

        if ($model instanceof Review || $model instanceof BookReport || $model instanceof BookStock) {
            $book = $model->relationLoaded('book') ? $model->book : null;

            return (string) ($book->title ?? class_basename($model) . ' #' . $model->getKey());
        }

        return class_basename($model) . ' #' . $model->getKey();
    }

    private function eventTypeForCreated(Model $model): string
    {
        return match ($model::class) {
            Borrow::class => 'borrowed',
            Reservation::class => 'reserved',
            FinePayment::class => 'payment_recorded',
            FineAdjustment::class => 'fine_adjusted',
            Review::class => 'reviewed',
            ChatMessage::class => 'message_sent',
            ChatThread::class => 'chat_opened',
            default => 'created',
        };
    }

    private function eventTypeForUpdated(Model $model, array $changes): string
    {
        if ($model instanceof Borrow) {
            if (($changes['status'] ?? null) === Borrow::STATUS_RETURNED || array_key_exists('returned_at', $changes)) {
                return 'returned';
            }

            if (($changes['status'] ?? null) === Borrow::STATUS_OVERDUE) {
                return 'marked_overdue';
            }
        }

        if ($model instanceof Reservation) {
            if (($changes['status'] ?? null) === Reservation::STATUS_CANCELLED) {
                return 'cancelled';
            }

            if (($changes['status'] ?? null) === Reservation::STATUS_BORROWED) {
                return 'approved';
            }
        }

        if ($model instanceof ChatThread && array_key_exists('closed_at', $changes)) {
            return 'chat_closed';
        }

        return 'updated';
    }

    private function descriptionForCreated(Model $model): string
    {
        if ($model instanceof Borrow) {
            return "Borrowed '{$this->bookTitle($model)}' for {$this->memberName($model)}.";
        }

        if ($model instanceof Reservation) {
            return "Reservation requested for '{$this->bookTitle($model)}' by {$this->memberName($model)}.";
        }

        if ($model instanceof FinePayment) {
            return 'Fine payment recorded for ' . $this->memberName($model) . ' amounting to ' . library_money((float) $model->amount) . '.';
        }

        if ($model instanceof FineAdjustment) {
            return 'Fine ' . $model->type . ' recorded for ' . $this->memberName($model) . ' amounting to ' . library_money((float) $model->amount) . '.';
        }

        if ($model instanceof Review) {
            return "Review added for '{$this->bookTitle($model)}' by {$this->memberName($model)}.";
        }

        return $this->moduleFor($model) . ' created: ' . $this->labelFor($model);
    }

    private function descriptionForUpdated(Model $model, array $changes, array $oldValues): string
    {
        if ($model instanceof Borrow) {
            if (($changes['status'] ?? null) === Borrow::STATUS_RETURNED || array_key_exists('returned_at', $changes)) {
                return "Returned '{$this->bookTitle($model)}' from {$this->memberName($model)}.";
            }

            if (($changes['status'] ?? null) === Borrow::STATUS_OVERDUE) {
                return "Marked '{$this->bookTitle($model)}' as overdue for {$this->memberName($model)}.";
            }
        }

        if ($model instanceof Reservation) {
            if (($changes['status'] ?? null) === Reservation::STATUS_CANCELLED) {
                return "Reservation cancelled for '{$this->bookTitle($model)}' by {$this->memberName($model)}.";
            }

            if (($changes['status'] ?? null) === Reservation::STATUS_BORROWED) {
                return "Reservation approved and issued for '{$this->bookTitle($model)}' to {$this->memberName($model)}.";
            }
        }

        return $this->moduleFor($model) . ' updated: ' . $this->labelFor($model);
    }

    private function statusForUpdated(Model $model, array $changes): string
    {
        if ($model instanceof Reservation && ($changes['status'] ?? null) === Reservation::STATUS_CANCELLED) {
            return 'warning';
        }

        if ($model instanceof Borrow && ($changes['status'] ?? null) === Borrow::STATUS_OVERDUE) {
            return 'warning';
        }

        return 'success';
    }

    private function loadDisplayRelations(Model $model): void
    {
        if ($model instanceof Borrow || $model instanceof Reservation || $model instanceof Review) {
            $model->loadMissing(['book', 'member.user']);
        }

        if ($model instanceof FinePayment || $model instanceof FineAdjustment) {
            $model->loadMissing(['member.user']);
        }

        if ($model instanceof BookStock || $model instanceof BookReport) {
            $model->loadMissing(['book']);
        }
    }

    private function bookTitle(Model $model): string
    {
        return (string) ($model->book->title ?? 'Untitled');
    }

    private function memberName(Model $model): string
    {
        return (string) ($model->member?->user?->name ?? 'Member');
    }

    private function normalizeValues(array $values): array
    {
        unset($values['password'], $values['remember_token'], $values['groq_api_key']);

        return collect($values)
            ->map(fn ($value) => is_scalar($value) || $value === null ? $value : (string) $value)
            ->all();
    }
}
