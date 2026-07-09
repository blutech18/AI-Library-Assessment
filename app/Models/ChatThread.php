<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ChatThread extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';

    public const CATEGORY_BORROWING = 'borrowing';
    public const CATEGORY_RESERVATION = 'reservation';
    public const CATEGORY_ACCOUNT = 'account';
    public const CATEGORY_CATALOG = 'catalog';
    public const CATEGORY_OTHER = 'other';

    public const CATEGORIES = [
        self::CATEGORY_BORROWING => 'Borrowing',
        self::CATEGORY_RESERVATION => 'Reservation',
        self::CATEGORY_ACCOUNT => 'Account',
        self::CATEGORY_CATALOG => 'Catalog',
        self::CATEGORY_OTHER => 'Other',
    ];

    protected $fillable = [
        'member_id',
        'assigned_staff_id',
        'subject',
        'category',
        'status',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'closed_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_staff_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(ChatMessage::class)->latestOfMany();
    }

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }
}
