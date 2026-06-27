<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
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

        return round($daysLate * self::FINE_PER_DAY, 2);
    }
}
