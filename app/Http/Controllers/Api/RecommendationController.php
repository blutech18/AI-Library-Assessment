<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Jobs\GenerateRecommendations;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;

class RecommendationController extends Controller
{
    // AC-66, AC-67, AC-80
    public function index(Request $request): AnonymousResourceCollection|JsonResponse
    {
        $member = $request->user()->member;

        if (! $member) {
            $books = Book::with('categories')->latest()->limit(5)->get();
            return BookResource::collection($books);
        }

        $key = GenerateRecommendations::cacheKey($member->id);
        
        if ($request->query('refresh')) {
            Cache::forget($key);
        }

        $ids = Cache::get($key);

        if ($ids === null) {
            // AC-85: AI runs in a queued job. Trigger and report processing.
            GenerateRecommendations::dispatch($member->id);

            return response()->json([
                'status' => 'processing',
                'message' => 'Generating your recommendations, please refresh shortly.',
            ], 202);
        }

        $books = Book::whereIn('id', $ids)->with('categories')->get();

        return BookResource::collection($books);
    }
}
