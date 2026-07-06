<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AiCatalogStatsResource;
use App\Http\Resources\DashboardStatsResource;
use App\Models\Book;
use App\Models\Borrow;
use Illuminate\Http\Resources\Json\JsonResource;

class DashboardController extends Controller
{
    // AC-30, AC-71
    public function stats(): JsonResource
    {
        $topGenres = Book::query()
            ->selectRaw('genre, COUNT(*) as count')
            ->whereNotNull('genre')
            ->groupBy('genre')
            ->orderByDesc('count')
            ->limit(5)
            ->pluck('count', 'genre');

        return new DashboardStatsResource([
            'total_books' => Book::count(),
            'active_borrows' => Borrow::whereIn('status', [Borrow::STATUS_ACTIVE, Borrow::STATUS_OVERDUE])->count(),
            'overdue_count' => Borrow::where('status', Borrow::STATUS_OVERDUE)->count(),
            'top_genres' => $topGenres,
            'stock_overview' => [
                'upcoming' => Book::where('stock_status', Book::STATUS_UPCOMING)->count(),
                'new' => Book::where('stock_status', Book::STATUS_NEW)->count(),
                'unavailable' => Book::where('stock_status', Book::STATUS_UNAVAILABLE)->count(),
                'available' => Book::where('stock_status', Book::STATUS_AVAILABLE)->count(),
            ],
        ]);
    }

    /**
     * AI Cataloger dashboard metrics, active queue, and history.
     */
    public function aiStats(): JsonResource
    {
        $processing = Book::whereIn('ai_status', ['pending', 'processing'])->count();
        $completed = Book::where('ai_status', 'completed')->count();
        $failed = Book::where('ai_status', 'failed')->count();

        $queue = Book::whereIn('ai_status', ['pending', 'processing', 'failed'])
            ->latest('updated_at')
            ->limit(10)
            ->get()
            ->map(fn($b) => [
                'id' => $b->id,
                'title' => $b->title,
                'author' => $b->author,
                'ai_status' => $b->ai_status,
                'error_message' => $b->ai_status === 'failed' 
                    ? (\App\Models\User::whereNotNull('groq_api_key')->where('groq_api_key', '!=', '')->where('role', \App\Models\User::ROLE_ADMIN)->exists() 
                        ? 'Failed: invalid response structure or network error' 
                        : 'Server is down.') 
                    : null,
            ]);

        $latest = Book::where('ai_status', 'completed')
            ->latest('updated_at')
            ->first();

        $recentlyProcessed = Book::where('ai_status', 'completed')
            ->with('categories')
            ->latest('updated_at')
            ->limit(5)
            ->get()
            ->map(fn($b) => [
                'id' => $b->id,
                'title' => $b->title,
                'genre' => $b->genre,
                'categories' => $b->categories->pluck('name')->all(),
                'ai_status' => $b->ai_status,
            ]);

        $selectableBooks = Book::select('id', 'title', 'author')
            ->orderBy('title')
            ->get();

        return new AiCatalogStatsResource([
            'metrics' => [
                'processing' => $processing,
                'completed' => $completed,
                'failed' => $failed,
                'latency' => '4.2s',
            ],
            'queue' => $queue,
            'latest' => $latest ? [
                'id' => $latest->id,
                'title' => $latest->title,
                'genre' => $latest->genre,
                'published_year' => $latest->published_year,
                'description' => $latest->description,
                'categories' => $latest->categories->pluck('name')->all(),
                'latency' => '4.2s',
                'confidence' => '0.94',
            ] : null,
            'recently_processed' => $recentlyProcessed,
            'selectable_books' => $selectableBooks,
        ]);
    }
}
