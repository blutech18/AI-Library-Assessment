<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    use HasFactory;

    public const STATUS_UPCOMING = 'upcoming';
    public const STATUS_NEW = 'new';
    public const STATUS_AVAILABLE = 'available';
    public const STATUS_UNAVAILABLE = 'unavailable';

    protected $fillable = [
        'title',
        'author',
        'isbn',
        'genre',
        'description',
        'cover_image',
        'total_copies',
        'available_copies',
        'published_year',
        'stock_status',
        'ai_status',
        'publisher_id',
        'call_number',
        'shelf_section',
        'shelf_row',
    ];

    protected $casts = [
        'total_copies' => 'integer',
        'available_copies' => 'integer',
        'published_year' => 'integer',
    ];

    protected $appends = ['avg_rating', 'review_count'];

    /* ---------------------------------------------------------------------
     | Relationships
     * ------------------------------------------------------------------- */

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(Author::class, 'book_author');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(Publisher::class);
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class)->withTimestamps();
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(BookStock::class);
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

    /* ---------------------------------------------------------------------
     | Accessors (AC-12, AC-56)
     * ------------------------------------------------------------------- */

    public function getAvgRatingAttribute(): float
    {
        return round((float) $this->reviews()->avg('rating'), 2);
    }

    public function getReviewCountAttribute(): int
    {
        return (int) $this->reviews()->count();
    }

    /* ---------------------------------------------------------------------
     | Stock status resolution (AC-19, AC-22..AC-25) - single source of truth
     * ------------------------------------------------------------------- */

    public function resolveStockStatus(): string
    {
        $hasFuturePendingStock = $this->stocks()
            ->where('status', BookStock::STATUS_PENDING)
            ->whereNotNull('expected_date')
            ->whereDate('expected_date', '>=', now()->toDateString())
            ->exists();

        // 1. Upcoming: pending future delivery and nothing currently available.
        if ($this->available_copies <= 0 && $hasFuturePendingStock) {
            return self::STATUS_UPCOMING;
        }

        // 2. New: copies received within the last 30 days.
        $recentlyReceived = $this->stocks()
            ->where('status', BookStock::STATUS_RECEIVED)
            ->whereNotNull('received_date')
            ->whereDate('received_date', '>=', now()->subDays(30)->toDateString())
            ->exists();

        if ($this->available_copies > 0 && $recentlyReceived) {
            return self::STATUS_NEW;
        }

        // 3. Unavailable: no copies and no pending delivery.
        if ($this->available_copies <= 0) {
            return self::STATUS_UNAVAILABLE;
        }

        // 4. Available: copies on hand.
        return self::STATUS_AVAILABLE;
    }

    public function hasIncomingStock(): bool
    {
        return $this->stocks()
            ->where('status', BookStock::STATUS_PENDING)
            ->whereNotNull('expected_date')
            ->whereDate('expected_date', '>=', now()->toDateString())
            ->exists();
    }

    public function canAcceptReservations(): bool
    {
        return $this->total_copies > 0 || $this->hasIncomingStock();
    }

    /**
     * Recompute and persist the stored stock_status column.
     */
    public function refreshStockStatus(): void
    {
        $status = $this->resolveStockStatus();

        if ($this->stock_status !== $status) {
            $this->stock_status = $status;
            $this->saveQuietly();
        }
    }

    /* ---------------------------------------------------------------------
     | Query scopes (AC-15, AC-16, AC-28)
     * ------------------------------------------------------------------- */

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('title', 'like', "%{$term}%")
                ->orWhere('author', 'like', "%{$term}%")
                ->orWhere('isbn', 'like', "%{$term}%");
        });
    }

    public function scopeByAuthor(Builder $query, ?string $authorSlug): Builder
    {
        if (! $authorSlug) {
            return $query;
        }

        return $query->whereHas('authors', function (Builder $q) use ($authorSlug) {
            $q->where('slug', $authorSlug);
        });
    }

    public function scopeInCategory(Builder $query, ?string $categorySlug): Builder
    {
        if (! $categorySlug) {
            return $query;
        }

        return $query->whereHas('categories', function (Builder $q) use ($categorySlug) {
            $q->where('slug', $categorySlug);
        });
    }

    public function scopeInSubject(Builder $query, string|int|null $subject): Builder
    {
        if (! $subject) {
            return $query;
        }

        $subjectModel = Subject::query()
            ->where('slug', $subject)
            ->orWhere('id', $subject)
            ->first();

        if (! $subjectModel) {
            return $query->whereRaw('1 = 0');
        }

        $subjectIds = $subjectModel->descendantIds();

        return $query->whereHas('subjects', function (Builder $q) use ($subjectIds) {
            $q->whereIn('subjects.id', $subjectIds);
        });
    }

    public function scopeAvailableOnly(Builder $query, $flag): Builder
    {
        if (! filter_var($flag, FILTER_VALIDATE_BOOLEAN)) {
            return $query;
        }

        return $query->where('available_copies', '>', 0);
    }

    public function scopeStockStatus(Builder $query, ?string $status): Builder
    {
        if (! $status) {
            return $query;
        }

        return $query->where('stock_status', $status);
    }
}
