<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiskSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'high_risk_rate_threshold',
        'medium_risk_rate_threshold',
        'overdue_count_high_trigger',
        'max_books_high_risk',
        'max_books_medium_risk',
        'max_books_low_risk',
        'max_overdue_fine_allowed',
    ];

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'high_risk_rate_threshold' => 0.50,
            'medium_risk_rate_threshold' => 0.20,
            'overdue_count_high_trigger' => 1,
            'max_overdue_fine_allowed' => 5.00,
        ]);
    }
}
