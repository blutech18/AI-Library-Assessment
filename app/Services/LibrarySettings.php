<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class LibrarySettings
{
    public const FINE_PER_DAY = 'fine_per_day';
    public const DEFAULT_FINE_PER_DAY = 0.50;

    public function finePerDay(): float
    {
        return (float) $this->get(self::FINE_PER_DAY, self::DEFAULT_FINE_PER_DAY);
    }

    public function setFinePerDay(float $amount): void
    {
        $this->set(self::FINE_PER_DAY, number_format($amount, 2, '.', ''));
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return Cache::remember("library_setting:{$key}", now()->addHour(), function () use ($key, $default) {
            return DB::table('library_settings')->where('key', $key)->value('value') ?? $default;
        });
    }

    public function set(string $key, mixed $value): void
    {
        DB::table('library_settings')->updateOrInsert(
            ['key' => $key],
            ['value' => (string) $value, 'updated_at' => now(), 'created_at' => now()]
        );

        Cache::forget("library_setting:{$key}");
    }
}
