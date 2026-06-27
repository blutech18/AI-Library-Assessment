<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrow;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    // AC-30, AC-71
    public function stats(): JsonResponse
    {
        $topGenres = Book::query()
            ->selectRaw('genre, COUNT(*) as count')
            ->whereNotNull('genre')
            ->groupBy('genre')
            ->orderByDesc('count')
            ->limit(5)
            ->pluck('count', 'genre');

        return response()->json([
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
}
