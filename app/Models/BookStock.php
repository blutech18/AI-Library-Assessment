<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookStock extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_OVERDUE = 'overdue';

    protected $fillable = [
        'book_id',
        'quantity',
        'expected_date',
        'received_date',
        'notes',
        'status',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'expected_date' => 'date',
        'received_date' => 'date',
    ];

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
