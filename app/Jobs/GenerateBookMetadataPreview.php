<?php

namespace App\Jobs;

use App\Models\Category;
use App\Services\GroqService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class GenerateBookMetadataPreview implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 10;

    public function __construct(
        public string $title,
        public string $author,
        public string $cacheKey,
    ) {
    }

    public function handle(GroqService $groq): void
    {
        $system = 'You are a library cataloging assistant. Respond ONLY with a JSON object. '
            . 'Keys: genre (string), description (string, 2-3 sentences), published_year (integer), '
            . 'publisher_name (string, optional, prefer a real publisher if one is reasonably inferable), '
            . 'categories (array of 1-3 short category names). No extra text.';

        $user = "Catalog this book.\nTitle: {$this->title}\nAuthor: {$this->author}";

        $content = $groq->chat($system, $user);
        $data = $groq->decodeJson($content);

        $result = $data === null ? null : $this->buildResult($data);

        Cache::put($this->cacheKey, $result, now()->addMinutes(5));
    }

    private function buildResult(array $data): array
    {
        $categoryIds = [];
        if (! empty($data['categories']) && is_array($data['categories'])) {
            foreach ($data['categories'] as $name) {
                if (is_string($name) && trim($name) !== '') {
                    $slug = Str::slug($name);
                    $existing = Category::where('slug', $slug)->first();
                    if ($existing) {
                        $categoryIds[] = $existing->id;
                    }
                }
            }
        }

        return [
            'genre' => $data['genre'] ?? null,
            'description' => $data['description'] ?? null,
            'published_year' => $data['published_year'] ?? null,
            'publisher_name' => $data['publisher_name'] ?? null,
            'categories' => $data['categories'] ?? [],
            'category_ids' => $categoryIds,
        ];
    }
}
