<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Borrow extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_RETURNED = 'returned';
    public const STATUS_OVERDUE = 'overdue';
    public const STATUS_LATE_RETURN = 'late_return';
    public const STATUS_UNRETURNED = 'unreturned';
    public const STATUS_LOST = 'lost';

    public const OUTSTANDING_STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_OVERDUE,
        self::STATUS_UNRETURNED,
        self::STATUS_LOST,
    ];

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

    public function appeal(): HasOne
    {
        return $this->hasOne(BorrowAppeal::class);
    }

    public function issueReport(): HasOne
    {
        return $this->hasOne(BorrowIssueReport::class);
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::OUTSTANDING_STATUSES, true);
    }

    public function isReturnable(): bool
    {
        return in_array($this->status, [
            self::STATUS_ACTIVE,
            self::STATUS_OVERDUE,
            self::STATUS_UNRETURNED,
        ], true);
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
        if (in_array($this->status, [self::STATUS_UNRETURNED, self::STATUS_LOST], true)) {
            return $this->status;
        }

        if ($this->wasReturnedLate()) {
            return self::STATUS_LATE_RETURN;
        }

        if ($this->isLiveOverdue()) {
            return self::STATUS_OVERDUE;
        }

        return $this->status;
    }

    public function getDisplayStatusLabelAttribute(): string
    {
        return match ($this->display_status) {
            self::STATUS_LATE_RETURN => 'Late Returned',
            self::STATUS_UNRETURNED => 'Unreturned',
            self::STATUS_OVERDUE => 'Overdue',
            self::STATUS_LOST => 'Lost',
            self::STATUS_RETURNED => 'Returned',
            self::STATUS_ACTIVE => 'Active',
            default => Str::headline($this->display_status),
        };
    }

    public function getDisplayStatusBadgeClassAttribute(): string
    {
        return match ($this->display_status) {
            self::STATUS_LATE_RETURN => 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400',
            self::STATUS_OVERDUE => 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400',
            self::STATUS_UNRETURNED => 'bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400',
            self::STATUS_LOST => 'bg-rose-100 dark:bg-rose-900/30 text-rose-700 dark:text-rose-400',
            self::STATUS_RETURNED => 'bg-muted text-muted-foreground',
            default => 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400',
        };
    }

    public function getLiveFineAmountAttribute(): float
    {
        if ($this->status === self::STATUS_RETURNED) {
            return (float) $this->fine_amount;
        }

        return self::calculateFine($this->due_date, now());
    }

    public function getDisplayFineAmountAttribute(): float
    {
        if ($this->display_status === self::STATUS_LOST) {
            $charge = $this->lostItemChargeAmount();

            return round($charge ?? app(\App\Services\LibrarySettings::class)->lostItemFee(), 2);
        }

        if ($this->status === self::STATUS_RETURNED) {
            return (float) $this->fine_amount;
        }

        return $this->live_fine_amount;
    }

    private function lostItemChargeAmount(): ?float
    {
        $report = $this->issueReport;

        if (! $report || $report->status !== BorrowIssueReport::STATUS_APPROVED) {
            return null;
        }

        $adjustment = $this->member?->fineAdjustments()
            ->where('borrow_issue_report_id', $report->id)
            ->latest('id')
            ->first();

        return $adjustment ? (float) $adjustment->amount : null;
    }

    public function scopeCurrentlyActive(Builder $query): Builder
    {
        return $query->whereIn('status', self::OUTSTANDING_STATUSES);
    }

    public function scopeLiveOverdue(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_ACTIVE, self::STATUS_OVERDUE, self::STATUS_UNRETURNED])
            ->whereNotNull('due_date')
            ->where('due_date', '<', now());
    }

    public static function outstandingStatuses(): array
    {
        return self::OUTSTANDING_STATUSES;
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
