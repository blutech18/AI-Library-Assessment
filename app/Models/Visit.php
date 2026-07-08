<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Visit extends Model
{
    use HasFactory;

    public const CHECKOUT_MANUAL = 'manual';
    public const CHECKOUT_STAFF = 'staff';
    public const CHECKOUT_AUTO = 'auto';

    protected $fillable = [
        'member_id',
        'checked_in_at',
        'checked_out_at',
        'purpose',
        'notes',
        'checkout_type',
        'checked_in_by',
        'checked_out_by',
    ];

    protected $casts = [
        'checked_in_at' => 'datetime',
        'checked_out_at' => 'datetime',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function checkedInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public function checkedOutBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_out_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('checked_out_at');
    }

    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('checked_in_at', now()->toDateString());
    }

    public function getDurationMinutesAttribute(): int
    {
        $end = $this->checked_out_at ?? now();

        return max(0, (int) $this->checked_in_at?->diffInMinutes($end));
    }

    public function getDurationLabelAttribute(): string
    {
        $minutes = $this->duration_minutes;
        $hours = intdiv($minutes, 60);
        $remaining = $minutes % 60;

        if ($hours <= 0) {
            return $remaining . 'm';
        }

        return $hours . 'h ' . $remaining . 'm';
    }
}
