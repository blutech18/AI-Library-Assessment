<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'member_code',
        'membership_expires_at',
        'fine_total',
        'risk_level',
        'risk_reason',
        'profile_picture',
    ];

    protected $casts = [
        'membership_expires_at' => 'date',
        'fine_total' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (Member $member) {
            if (empty($member->member_code)) {
                $member->member_code = self::generateMemberCode();
            }
        });
    }

    /**
     * AC-33: unique auto-generated member code (e.g. LIB-00042).
     */
    public static function generateMemberCode(): string
    {
        $next = (int) (self::max('id') ?? 0) + 1;

        do {
            $code = 'LIB-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
            $next++;
        } while (self::where('member_code', $code)->exists());

        return $code;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function borrows(): HasMany
    {
        return $this->hasMany(Borrow::class);
    }

    public function borrowAppeals(): HasMany
    {
        return $this->hasMany(BorrowAppeal::class);
    }

    public function borrowIssueReports(): HasMany
    {
        return $this->hasMany(BorrowIssueReport::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function finePayments(): HasMany
    {
        return $this->hasMany(FinePayment::class);
    }

    public function fineAdjustments(): HasMany
    {
        return $this->hasMany(FineAdjustment::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    public function activeBorrows(): HasMany
    {
        return $this->borrows()->whereIn('status', Borrow::outstandingStatuses());
    }

    public function hasExpiredMembership(): bool
    {
        return $this->membership_expires_at !== null
            && $this->membership_expires_at->isPast();
    }

    /**
     * Extend the membership by the given number of years from the current
     * expiry when it is still active, otherwise from today.
     */
    public function renewMembership(int $years = 1): \Illuminate\Support\Carbon
    {
        $baseDate = $this->membership_expires_at !== null && $this->membership_expires_at->isFuture()
            ? $this->membership_expires_at->copy()
            : now();

        $this->membership_expires_at = $baseDate->addYears($years);
        $this->save();

        return $this->membership_expires_at;
    }

    /**
     * Recalculate outstanding fine total from unpaid borrow fines (AC-38).
     */
    public function recalculateFineTotal(): void
    {
        $this->fine_total = (float) $this->borrows()->sum('fine_amount');
        $this->save();
    }

    public function getFinePaidTotalAttribute(): float
    {
        $total = $this->relationLoaded('finePayments')
            ? (float) $this->finePayments->sum('amount')
            : (float) $this->finePayments()->sum('amount');

        return round($total, 2);
    }

    public function getFineAdjustmentTotalAttribute(): float
    {
        $adjustments = $this->relationLoaded('fineAdjustments')
            ? $this->fineAdjustments
            : $this->fineAdjustments()->get();

        $total = $adjustments->sum(function (FineAdjustment $adjustment) {
            return $adjustment->type === FineAdjustment::TYPE_WAIVE
                ? -(float) $adjustment->amount
                : (float) $adjustment->amount;
        });

        return round((float) $total, 2);
    }

    public function getLiveFineTotalAttribute(): float
    {
        $borrowFineTotal = $this->relationLoaded('borrows')
            ? (float) $this->borrows->sum(fn (Borrow $borrow) => $borrow->live_fine_amount)
            : (float) $this->borrows()->get()->sum(fn (Borrow $borrow) => $borrow->live_fine_amount);
        $baseFineTotal = max((float) $this->fine_total, $borrowFineTotal);
        $balance = $baseFineTotal + $this->fine_adjustment_total - $this->fine_paid_total;

        return round(max($balance, 0), 2);
    }
}
