<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Borrow extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_RETURNED = 'returned';
    public const STATUS_OVERDUE = 'overdue';

    public const FINE_PER_DAY = 0.50;
    public const LOAN_DAYS = 14;

    protected $fillable = [
        'book_id',
        'member_id',
        'borrowed_at',
        'due_date',
        'returned_at',
        'status',
        'fine_amount',
    ];

    protected $casts = [
        'borrowed_at' => 'datetime',
        'due_date' => 'datetime',
        'returned_at' => 'datetime',
        'fine_amount' => 'decimal:2',
    ];

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function isActive(): bool
    {
        return in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_OVERDUE], true);
    }

    public function isLiveOverdue(): bool
    {
        return $this->status !== self::STATUS_RETURNED
            && $this->due_date !== null
            && now()->gt($this->due_date);
    }

    public function wasReturnedLate(): bool
    {
        return $this->status === self::STATUS_RETURNED
            && $this->due_date !== null
            && $this->returned_at !== null
            && $this->returned_at->gt($this->due_date);
    }

    public function getDisplayStatusAttribute(): string
    {
        if ($this->isLiveOverdue() || $this->wasReturnedLate()) {
            return self::STATUS_OVERDUE;
        }

        return $this->status;
    }

    public function getLiveFineAmountAttribute(): float
    {
        if ($this->status === self::STATUS_RETURNED) {
            return (float) $this->fine_amount;
        }

        return self::calculateFine($this->due_date, now());
    }

    public function scopeCurrentlyActive(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_ACTIVE, self::STATUS_OVERDUE]);
    }

    public function scopeLiveOverdue(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_ACTIVE, self::STATUS_OVERDUE])
            ->whereNotNull('due_date')
            ->where('due_date', '<', now());
    }

    /**
     * Fine at $0.50/day overdue, rounded up to the nearest day (AC-43).
     * Counts whole calendar days the return is past the due date.
     */
    public static function calculateFine($dueDate, $returnDate): float
    {
        $due = \Illuminate\Support\Carbon::parse($dueDate);
        $returned = \Illuminate\Support\Carbon::parse($returnDate);

        if ($returned->lessThanOrEqualTo($due)) {
            return 0.0;
        }

        // Whole days between the due date and the return date.
        $daysLate = (int) $due->copy()->startOfDay()->diffInDays($returned->copy()->startOfDay());

        // Any overdue time on a further day counts as a full day (round up).
        if ($daysLate === 0) {
            $daysLate = 1;
        }

        $gracePeriod = app(\App\Services\LibrarySettings::class)->gracePeriodDays();
        if ($daysLate <= $gracePeriod) {
            return 0.0;
        }

        $finePerDay = app(\App\Services\LibrarySettings::class)->finePerDay();

        return round($daysLate * $finePerDay, 2);
    }
}
