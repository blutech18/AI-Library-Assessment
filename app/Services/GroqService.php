<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Thin wrapper around the Groq Chat Completions API (OpenAI-compatible).
 * This service is only ever invoked from queued jobs (AC-85).
 */
class GroqService
{
    /**
     * Send a chat completion request and return the raw assistant content string.
     * Returns null on any failure so callers can gracefully skip (AC-59).
     */
    public function chat(string $systemPrompt, string $userPrompt, bool $jsonMode = true): ?string
    {
        $apiKey = config('groq.api_key');

        if (empty($apiKey)) {
            Log::warning('GroqService: GROQ_API_KEY is not configured; skipping AI call.');

            return null;
        }

        try {
            $payload = [
                'model' => config('groq.model'),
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

                return null;
            }

            return $response->json('choices.0.message.content');
        } catch (\Throwable $e) {
            Log::error('GroqService: exception during API call.', ['message' => $e->getMessage()]);

            return null;
        }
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
