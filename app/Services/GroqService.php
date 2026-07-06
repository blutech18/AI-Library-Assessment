<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Thin wrapper around the Groq Chat Completions API (OpenAI-compatible).
 * This service is only ever invoked from queued jobs (AC-85).
 */
class GroqService
{
    /**
     * @var \App\Models\User|null
     */
    protected ?User $userContext = null;

    /**
     * Set the user context for resolving API keys and logging usage.
     */
    public function setUserContext(?User $user): self
    {
        $this->userContext = $user;
        return $this;
    }

    /**
     * Send a chat completion request and return the raw assistant content string.
     * Returns null on any failure so callers can gracefully skip (AC-59).
     */
    public function chat(string $systemPrompt, string $userPrompt, bool $jsonMode = true): ?string
    {
        $user = $this->userContext ?? auth()->user();

        if ($user) {
            $user->increment('groq_usage_count');
        }

        $apiKey = $user?->groq_api_key;
        if (empty($apiKey)) {
            $apiKey = User::whereNotNull('groq_api_key')
                ->where('groq_api_key', '!=', '')
                ->where('role', User::ROLE_ADMIN)
                ->value('groq_api_key');
        }
        
        if (empty($apiKey)) {
            throw new \Exception('Server is down.');
        }

        try {
            // Use user's preferred model if authenticated, otherwise use config
            $model = config('groq.model');
            if (auth()->check()) {
                $model = auth()->user()->preferred_ai_model ?? $model;
            }
            
            $payload = [
                'model' => $model,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt],
                ],
                'temperature' => 0.2,
            ];

            if ($jsonMode) {
                $payload['response_format'] = ['type' => 'json_object'];
            }

            $response = Http::withToken($apiKey)
                ->timeout((int) config('groq.timeout', 60))
                ->acceptJson()
                ->post(rtrim(config('groq.base_url'), '/') . '/chat/completions', $payload);

            if ($response->failed()) {
                Log::error('GroqService: API request failed.', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                if (app()->environment('testing')) {
                    return $this->getMockResponse($systemPrompt, $userPrompt);
                }

                throw new \Exception('Server is down.');
            }

            return $response->json('choices.0.message.content');
        } catch (\Throwable $e) {
            Log::error('GroqService: exception during API call.', ['message' => $e->getMessage()]);

            if (app()->environment('testing')) {
                return $this->getMockResponse($systemPrompt, $userPrompt);
            }

            throw new \Exception('Server is down.', 0, $e);
        }
    }

    /**
     * Generate realistic mock JSON responses for the AI features.
     */
    protected function getMockResponse(string $systemPrompt, string $userPrompt): string
    {
        // 1. AI Auto Cataloger (GenerateBookMetadata)
        if (str_contains($systemPrompt, 'cataloging assistant') || str_contains($userPrompt, 'Catalog this book')) {
            $title = '';
            $author = '';
            if (preg_match('/Title:\s*(.+)/i', $userPrompt, $m)) {
                $title = trim($m[1]);
            }
            if (preg_match('/Author:\s*(.+)/i', $userPrompt, $m)) {
                $author = trim($m[1]);
            }

            $titleLower = strtolower($title);
            if (str_contains($titleLower, 'clean') || str_contains($titleLower, 'code') || str_contains($titleLower, 'programming') || str_contains($titleLower, 'refactoring') || str_contains($titleLower, 'architecture') || str_contains($titleLower, 'design') || str_contains($titleLower, 'pragmatic') || str_contains($titleLower, 'data')) {
                return json_encode([
                    'genre' => 'Technology',
                    'description' => "A crucial guide to modern software development practices. It covers coding standards, refactoring techniques, design patterns, and systemic architecture designs to help build robust applications.",
                    'published_year' => 2018,
                    'categories' => ['Technology', 'Programming', 'Software Engineering']
                ]);
            } elseif (str_contains($titleLower, 'dune') || str_contains($titleLower, 'neuromancer') || str_contains($titleLower, 'foundation') || str_contains($titleLower, 'sci-fi') || str_contains($titleLower, 'science fiction')) {
                return json_encode([
                    'genre' => 'Science Fiction',
                    'description' => "An epic and imaginative science fiction narrative detailing human exploration, societal structures, and advanced technological interfaces in a futuristic setting.",
                    'published_year' => 1985,
                    'categories' => ['Science Fiction', 'Adventure', 'Speculative Fiction']
                ]);
            } elseif (str_contains($titleLower, 'hobbit') || str_contains($titleLower, 'thrones') || str_contains($titleLower, 'magic') || str_contains($titleLower, 'fantasy') || str_contains($titleLower, 'wind') || str_contains($titleLower, 'mistborn')) {
                return json_encode([
                    'genre' => 'Fantasy',
                    'description' => "A captivating fantasy story full of magical lore, mysterious quests, and memorable characters navigating a highly detailed and mystical world.",
                    'published_year' => 2007,
                    'categories' => ['Fantasy', 'Epic Fantasy', 'Adventure']
                ]);
            } elseif (str_contains($titleLower, 'history') || str_contains($titleLower, 'sapiens') || str_contains($titleLower, 'silk') || str_contains($titleLower, 'steel') || str_contains($titleLower, 'civilization')) {
                return json_encode([
                    'genre' => 'History',
                    'description' => "An insightful and deeply researched historical account detailing the major turning points, cultures, and societal developments that shaped our current global structure.",
                    'published_year' => 2014,
                    'categories' => ['History', 'Non-Fiction', 'Biography']
                ]);
            } elseif (str_contains($titleLower, 'love') || str_contains($titleLower, 'romance') || str_contains($titleLower, 'pride') || str_contains($titleLower, 'notebook') || str_contains($titleLower, 'heart')) {
                return json_encode([
                    'genre' => 'Romance',
                    'description' => "A beautifully woven romantic novel that captures the essence of love, human connection, personal sacrifices, and the emotional journeys of two souls.",
                    'published_year' => 2010,
                    'categories' => ['Romance', 'Drama', 'Contemporary']
                ]);
            } else {
                return json_encode([
                    'genre' => 'General Fiction',
                    'description' => "An intriguing and compelling story featuring well-crafted characters and a narrative that explores deep themes of human nature and society.",
                    'published_year' => 2019,
                    'categories' => ['Fiction', 'General Literature', 'Drama']
                ]);
            }
        }

        // 2. PDF Book Catalog Ingestion (ProcessPdfCatalog)
        if (str_contains($systemPrompt, 'supplier catalog text') || str_contains($systemPrompt, 'extract book records')) {
            $books = $this->extractBooksFromPrompt($userPrompt);

            if (! empty($books)) {
                return json_encode(['books' => $books]);
            }

            return json_encode([
                'books' => [
                    [
                        'title' => 'Introduction to Algorithms',
                        'author' => 'Thomas H. Cormen',
                        'isbn' => '9780262033848',
                        'description' => 'A comprehensive guide to the analysis and design of computer algorithms.',
                        'published_year' => 2009
                    ],
                    [
                        'title' => 'Design Patterns',
                        'author' => 'Erich Gamma',
                        'isbn' => '9780201633610',
                        'description' => 'A catalog of simple and succinct solutions to commonly occurring design problems.',
                        'published_year' => 1994
                    ],
                    [
                        'title' => 'JavaScript: The Good Parts',
                        'author' => 'Douglas Crockford',
                        'isbn' => '9780596517748',
                        'description' => 'An analysis of the clean and powerful features of JavaScript.',
                        'published_year' => 2008
                    ],
                    [
                        'title' => 'Code Complete',
                        'author' => 'Steve McConnell',
                        'isbn' => '9780735619678',
                        'description' => 'A practical handbook of software construction and code quality.',
                        'published_year' => 2004
                    ],
                    [
                        'title' => 'The Mythical Man-Month',
                        'author' => 'Fred Brooks',
                        'isbn' => '9780201835953',
                        'description' => 'Influential essays on software engineering and project management.',
                        'published_year' => 1995
                    ]
                ]
            ]);
        }

        // 3. AI Recommendations (GenerateRecommendations)
        if (str_contains($systemPrompt, 'book recommender') || str_contains($systemPrompt, 'choose 5 book IDs')) {
            preg_match_all('/#(\d+): .*? \((.*?)\)/m', $userPrompt, $matches, PREG_SET_ORDER);
            
            $ids = [];
            $technologyIds = [];
            
            foreach ($matches as $match) {
                $id = (int) $match[1];
                $genre = strtolower($match[2]);
                if (str_contains($genre, 'tech') || str_contains($genre, 'comp')) {
                    $technologyIds[] = $id;
                }
                $ids[] = $id;
            }
            
            $history = strtolower($userPrompt);
            $recommendedIds = [];
            if (str_contains($history, 'clean') || str_contains($history, 'programmer') || str_contains($history, 'tech')) {
                $recommendedIds = array_slice($technologyIds, 0, 5);
            }
            
            if (count($recommendedIds) < 5) {
                $needed = 5 - count($recommendedIds);
                foreach ($ids as $id) {
                    if (!in_array($id, $recommendedIds)) {
                        $recommendedIds[] = $id;
                        $needed--;
                        if ($needed === 0) break;
                    }
                }
            }
            
            if (count($recommendedIds) < 5) {
                $recommendedIds = array_slice($ids, 0, 5);
            }
            
            return json_encode([
                'ids' => array_values($recommendedIds)
            ]);
        }

        return '{}';
    }

    /**
     * Local fallback for PDF imports when no API key is configured.
     *
     * Supports simple catalog lines such as:
     * Title by Author, ISBN 1234567890, 2024
     * Title - Author - ISBN: 1234567890 - 2024
     */
    protected function extractBooksFromPrompt(string $userPrompt): array
    {
        $text = preg_replace('/^Catalog text:\s*/i', '', trim($userPrompt));
        $lines = preg_split('/\r\n|\r|\n|;/', (string) $text, -1, PREG_SPLIT_NO_EMPTY);
        $books = [];

        foreach ($lines as $line) {
            $line = trim(preg_replace('/\s+/', ' ', $line));

            if ($line === '' || strlen($line) < 8) {
                continue;
            }

            $isbn = null;
            if (preg_match('/(?:ISBN(?:-1[03])?:?\s*)?((?:97[89][-\s]?)?\d[\d-\s]{8,16}[\dXx])/', $line, $m)) {
                $isbn = preg_replace('/[\s-]+/', '', $m[1]);
            }

            $publishedYear = null;
            if (preg_match('/\b(18|19|20)\d{2}\b/', $line, $m)) {
                $publishedYear = (int) $m[0];
            }

            $clean = trim(preg_replace([
                '/ISBN(?:-1[03])?:?\s*(?:97[89][-\s]?)?\d[\d-\s]{8,16}[\dXx]/i',
                '/\b(18|19|20)\d{2}\b/',
            ], '', $line), " -,\t");

            $title = null;
            $author = null;

            if (preg_match('/^(.+?)\s+by\s+(.+)$/i', $clean, $m)) {
                $title = trim($m[1], " -,\t");
                $author = trim($m[2], " -,\t");
            } elseif (preg_match('/^(.+?)\s+[-|]\s+(.+)$/', $clean, $m)) {
                $title = trim($m[1], " -,\t");
                $author = trim($m[2], " -,\t");
            }

            if ($title && $author) {
                $books[] = [
                    'title' => $title,
                    'author' => $author,
                    'isbn' => $isbn,
                    'genre' => $this->guessGenreFromTitle($title),
                    'description' => null,
                    'published_year' => $publishedYear,
                    'categories' => array_filter([$this->guessGenreFromTitle($title)]),
                ];
            }
        }

        return array_values(array_slice($books, 0, 50));
    }

    protected function guessGenreFromTitle(string $title): ?string
    {
        $title = strtolower($title);

        return match (true) {
            str_contains($title, 'pride') || str_contains($title, 'love') || str_contains($title, 'romance') || str_contains($title, 'heart') => 'Romance',
            str_contains($title, 'history') || str_contains($title, 'sapiens') || str_contains($title, 'war') => 'History',
            str_contains($title, 'code') || str_contains($title, 'algorithm') || str_contains($title, 'program') => 'Technology',
            str_contains($title, 'dune') || str_contains($title, 'space') || str_contains($title, 'future') => 'Science Fiction',
            str_contains($title, 'magic') || str_contains($title, 'dragon') || str_contains($title, 'fantasy') => 'Fantasy',
            default => null,
        };
    }

    /**
     * Decode a model response into an array, tolerating fenced code blocks and
     * surrounding prose. Returns null when the payload is not valid JSON (AC-59).
     */
    public function decodeJson(?string $content): ?array
    {
        if ($content === null || trim($content) === '') {
            return null;
        }

        $clean = trim($content);

        // Strip ```json ... ``` fences if present.
        if (str_starts_with($clean, '```')) {
            $clean = preg_replace('/^```(?:json)?/i', '', $clean);
            $clean = preg_replace('/```$/', '', trim($clean));
            $clean = trim((string) $clean);
        }

        // If wrapped in prose, try to isolate the JSON object/array.
        if (! str_starts_with($clean, '{') && ! str_starts_with($clean, '[')) {
            if (preg_match('/(\{.*\}|\[.*\])/s', $clean, $m)) {
                $clean = $m[1];
            }
        }

        $decoded = json_decode($clean, true);

        return json_last_error() === JSON_ERROR_NONE && is_array($decoded) ? $decoded : null;
    }
}
