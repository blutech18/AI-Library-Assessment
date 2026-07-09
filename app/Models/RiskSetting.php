<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiskSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'overdue_count_high_trigger',
        'max_books_high_risk',
    ];

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'overdue_count_high_trigger' => 3,
        ]);
    }
}
