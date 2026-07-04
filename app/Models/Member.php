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

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function activeBorrows(): HasMany
    {
        return $this->borrows()->whereIn('status', [Borrow::STATUS_ACTIVE, Borrow::STATUS_OVERDUE]);
    }

    public function hasExpiredMembership(): bool
    {
        return $this->membership_expires_at !== null
            && $this->membership_expires_at->isPast();
    }

    /**
     * Recalculate outstanding fine total from unpaid borrow fines (AC-38).
     */
    public function recalculateFineTotal(): void
    {
        $this->fine_total = (float) $this->borrows()->sum('fine_amount');
        $this->save();
    }

    public function getLiveFineTotalAttribute(): float
    {
        $borrowFineTotal = (float) $this->borrows()->get()->sum(fn (Borrow $borrow) => $borrow->live_fine_amount);

        return round(max((float) $this->fine_total, $borrowFineTotal), 2);
    }
}
