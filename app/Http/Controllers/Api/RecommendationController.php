<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ApiResponseResource;
use App\Http\Resources\BookResource;
use App\Jobs\GenerateRecommendations;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Cache;

class RecommendationController extends Controller
{
    // AC-66, AC-67, AC-80
    public function index(Request $request): AnonymousResourceCollection|JsonResponse|JsonResource
    {
        $member = $request->user()->member;

        if (! $member) {
            abort(403, 'Recommendations are available to member accounts only.');
        }

        $hasApiKey = \App\Models\User::whereNotNull('groq_api_key')
            ->where('groq_api_key', '!=', '')
            ->where('role', \App\Models\User::ROLE_ADMIN)
            ->exists();

        if (! $hasApiKey) {
            return response()->json([
                'message' => 'Server is down.'
            ], 422);
        }

        $key = GenerateRecommendations::cacheKey($member->id);
        
        if ($request->query('refresh')) {
            Cache::forget($key);
        }

        $ids = Cache::get($key);

        if ($ids === null) {
            // AC-85: AI runs in a queued job. Trigger and report processing.
            GenerateRecommendations::dispatch($member->id);

            return (new ApiResponseResource([
                'status' => 'processing',
                'message' => 'Generating your recommendations, please refresh shortly.',
            ]))->response()->setStatusCode(202);
        }

        $books = Book::whereIn('id', $ids)
            ->with(['categories', 'subjects'])
            ->get()
            ->sortBy(fn (Book $book) => array_search($book->id, $ids, true))
            ->values();

        return BookResource::collection($books);
    }
}
