<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FineAdjustment extends Model
{
    use HasFactory;

    public const TYPE_CHARGE = 'charge';
    public const TYPE_WAIVE = 'waive';

    protected $fillable = [
        'member_id',
        'borrow_id',
        'borrow_issue_report_id',
        'recorded_by_user_id',
        'type',
        'amount',
        'reason',
        'notes',
        'adjusted_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'adjusted_at' => 'datetime',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function borrow(): BelongsTo
    {
        return $this->belongsTo(Borrow::class);
    }

    public function borrowIssueReport(): BelongsTo
    {
        return $this->belongsTo(BorrowIssueReport::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }
}
