<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class LibrarySettings
{
    public const FINE_PER_DAY = 'fine_per_day';
    public const DEFAULT_FINE_PER_DAY = 0.50;

    public const DEFAULT_BORROW_DURATION = 'default_borrow_duration';
    public const DEFAULT_DEFAULT_BORROW_DURATION = 14;

    public const MAX_BOOKS_PER_MEMBER = 'max_books_per_member';
    public const DEFAULT_MAX_BOOKS_PER_MEMBER = 3;

    public const GRACE_PERIOD_DAYS = 'grace_period_days';
    public const DEFAULT_GRACE_PERIOD_DAYS = 0;

    public const LOST_ITEM_FEE = 'lost_item_fee';
    public const DEFAULT_LOST_ITEM_FEE = 15.00;

    public const DAMAGED_ITEM_FEE = 'damaged_item_fee';
    public const DEFAULT_DAMAGED_ITEM_FEE = 7.50;

    public function finePerDay(): float
    {
        return (float) $this->get(self::FINE_PER_DAY, self::DEFAULT_FINE_PER_DAY);
    }

    public function setFinePerDay(float $amount): void
    {
        $this->set(self::FINE_PER_DAY, number_format($amount, 2, '.', ''));
    }

    public function defaultBorrowDuration(): int
    {
        return (int) $this->get(self::DEFAULT_BORROW_DURATION, self::DEFAULT_DEFAULT_BORROW_DURATION);
    }

    public function setDefaultBorrowDuration(int $days): void
    {
        $this->set(self::DEFAULT_BORROW_DURATION, $days);
    }

    public function maxBooksPerMember(): int
    {
        return (int) $this->get(self::MAX_BOOKS_PER_MEMBER, self::DEFAULT_MAX_BOOKS_PER_MEMBER);
    }

    public function setMaxBooksPerMember(int $limit): void
    {
        $this->set(self::MAX_BOOKS_PER_MEMBER, $limit);
    }

    public function gracePeriodDays(): int
    {
        return (int) $this->get(self::GRACE_PERIOD_DAYS, self::DEFAULT_GRACE_PERIOD_DAYS);
    }

    public function setGracePeriodDays(int $days): void
    {
        $this->set(self::GRACE_PERIOD_DAYS, $days);
    }

    public function lostItemFee(): float
    {
        return (float) $this->get(self::LOST_ITEM_FEE, self::DEFAULT_LOST_ITEM_FEE);
    }

    public function setLostItemFee(float $amount): void
    {
        $this->set(self::LOST_ITEM_FEE, number_format($amount, 2, '.', ''));
    }

    public function damagedItemFee(): float
    {
        return (float) $this->get(self::DAMAGED_ITEM_FEE, self::DEFAULT_DAMAGED_ITEM_FEE);
    }

    public function setDamagedItemFee(float $amount): void
    {
        $this->set(self::DAMAGED_ITEM_FEE, number_format($amount, 2, '.', ''));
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
