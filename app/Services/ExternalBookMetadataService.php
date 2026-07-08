<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ExternalBookMetadataService
{
    public function lookup(string $title, string $author, ?string $isbn = null): ?array
    {
        $metadata = $this->lookupOpenLibrary($title, $author, $isbn) ?? [];
        $wikipedia = $this->lookupWikipedia($title, $author);

        if ($wikipedia) {
            $metadata['description'] = $metadata['description'] ?: ($wikipedia['description'] ?? null);
            $metadata['wikipedia_url'] = $wikipedia['source_url'] ?? null;
            $metadata['source_url'] = $metadata['source_url'] ?? ($wikipedia['source_url'] ?? null);
            $metadata['source'] = $metadata['source'] ?? 'wikipedia';

            if (! $isbn && ! empty($wikipedia['cover_url'])) {
                $metadata['cover_url'] = $wikipedia['cover_url'];
                $metadata['cover_source'] = 'wikipedia';
            } elseif (empty($metadata['cover_url']) && ! empty($wikipedia['cover_url'])) {
                $metadata['cover_url'] = $wikipedia['cover_url'];
                $metadata['cover_source'] = 'wikipedia';
            }
        }

        if ($metadata === []) {
            return null;
        }

        $metadata['category_ids'] = $this->matchingCategoryIds($metadata['categories'] ?? []);

        return $metadata;
    }

    private function lookupOpenLibrary(string $title, string $author, ?string $isbn): ?array
    {
        try {
            $params = [
                'title' => $title,
                'author' => $author,
                'limit' => 10,
                'fields' => 'key,title,author_name,first_publish_year,publisher,isbn,cover_i,subject',
            ];

            if ($isbn) {
                $params['isbn'] = $isbn;
            }

            $response = Http::timeout(8)
                ->acceptJson()
                ->get('https://openlibrary.org/search.json', $params);

            if (! $response->successful()) {
                return null;
            }

            $docs = $response->json('docs');
            if (! is_array($docs)) {
                return null;
            }

            $doc = $this->bestOpenLibraryMatch($docs, $title, $author, $isbn);
            if (! is_array($doc)) {
                return null;
            }

            $categories = $this->categoriesFromSubjects($doc['subject'] ?? []);

            return [
                'title' => $doc['title'] ?? $title,
                'author' => $doc['author_name'][0] ?? $author,
                'isbn' => $isbn ?: ($doc['isbn'][0] ?? null),
                'genre' => $categories[0] ?? null,
                'description' => null,
                'published_year' => isset($doc['first_publish_year']) ? (int) $doc['first_publish_year'] : null,
                'publisher_name' => $doc['publisher'][0] ?? null,
                'categories' => $categories,
                'cover_url' => $this->coverUrlForDoc($doc, $isbn),
                'cover_source' => 'open_library',
                'source' => 'open_library',
                'source_url' => isset($doc['key']) ? 'https://openlibrary.org' . $doc['key'] : null,
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    private function bestOpenLibraryMatch(array $docs, string $title, string $author, ?string $isbn): ?array
    {
        $best = null;
        $bestScore = 0;

        foreach ($docs as $doc) {
            if (! is_array($doc)) {
                continue;
            }

            $score = $this->scoreOpenLibraryDoc($doc, $title, $author, $isbn);
            if ($score > $bestScore) {
                $best = $doc;
                $bestScore = $score;
            }
        }

        $minimumScore = $isbn ? 85 : 55;

        return $bestScore >= $minimumScore ? $best : null;
    }

    private function scoreOpenLibraryDoc(array $doc, string $title, string $author, ?string $isbn): int
    {
        $score = 0;
        $wantedTitle = $this->normalizeForMatch($title);
        $docTitle = $this->normalizeForMatch((string) ($doc['title'] ?? ''));

        if ($wantedTitle !== '' && $docTitle !== '') {
            if ($docTitle === $wantedTitle) {
                $score += 65;
            } elseif (str_contains($docTitle, $wantedTitle) || str_contains($wantedTitle, $docTitle)) {
                $score += 45;
            } else {
                $score += (int) round($this->wordOverlapScore($wantedTitle, $docTitle) * 35);
            }
        }

        $wantedAuthor = $this->normalizeForMatch($author);
        $authors = $doc['author_name'] ?? [];
        if (is_array($authors)) {
            foreach ($authors as $docAuthor) {
                $docAuthor = $this->normalizeForMatch((string) $docAuthor);
                if ($docAuthor === '') {
                    continue;
                }

                if ($docAuthor === $wantedAuthor) {
                    $score += 35;
                    break;
                }

                if (str_contains($docAuthor, $wantedAuthor) || str_contains($wantedAuthor, $docAuthor)) {
                    $score += 25;
                    break;
                }

                $score += (int) round($this->wordOverlapScore($wantedAuthor, $docAuthor) * 20);
                break;
            }
        }

        if ($isbn) {
            $wantedIsbn = $this->normalizeIsbn($isbn);
            $isbns = $doc['isbn'] ?? [];
            if (is_array($isbns) && in_array($wantedIsbn, array_map(fn ($value) => $this->normalizeIsbn((string) $value), $isbns), true)) {
                $score += 100;
            }
        }

        if (! empty($doc['cover_i'])) {
            $score += 5;
        }

        return $score;
    }

    private function coverUrlForDoc(array $doc, ?string $isbn): ?string
    {
        if ($isbn) {
            return 'https://covers.openlibrary.org/b/isbn/' . $this->normalizeIsbn($isbn) . '-L.jpg';
        }

        return isset($doc['cover_i'])
            ? 'https://covers.openlibrary.org/b/id/' . $doc['cover_i'] . '-L.jpg'
            : null;
    }

    private function normalizeForMatch(string $value): string
    {
        $value = Str::lower($value);
        $value = preg_replace('/[^a-z0-9]+/', ' ', $value);

        return trim(preg_replace('/\s+/', ' ', (string) $value));
    }

    private function normalizeIsbn(string $isbn): string
    {
        return strtoupper(preg_replace('/[^0-9X]/i', '', $isbn));
    }

    private function wordOverlapScore(string $wanted, string $actual): float
    {
        $wantedWords = array_values(array_filter(explode(' ', $wanted), fn ($word) => strlen($word) > 1));
        $actualWords = array_values(array_filter(explode(' ', $actual), fn ($word) => strlen($word) > 1));

        if ($wantedWords === [] || $actualWords === []) {
            return 0.0;
        }

        return count(array_intersect($wantedWords, $actualWords)) / count(array_unique($wantedWords));
    }

    private function lookupWikipedia(string $title, string $author): ?array
    {
        try {
            $search = trim("{$title} {$author} book");

            $response = Http::timeout(8)
                ->acceptJson()
                ->get('https://en.wikipedia.org/w/api.php', [
                    'action' => 'opensearch',
                    'namespace' => 0,
                    'search' => $search,
                    'limit' => 1,
                    'format' => 'json',
                ]);

            if (! $response->successful()) {
                return null;
            }

            $payload = $response->json();
            $pageTitle = is_array($payload) ? ($payload[1][0] ?? null) : null;
            $pageUrl = is_array($payload) ? ($payload[3][0] ?? null) : null;

            if (! is_string($pageTitle) || $pageTitle === '') {
                return null;
            }

            $summary = Http::timeout(8)
                ->acceptJson()
                ->get('https://en.wikipedia.org/api/rest_v1/page/summary/' . rawurlencode($pageTitle));

            $description = null;
            if ($summary->successful() && $summary->json('type') !== 'disambiguation') {
                $description = $summary->json('extract');
            }

            return [
                'description' => is_string($description) ? Str::limit($description, 700, '') : null,
                'source_url' => $pageUrl ?: $summary->json('content_urls.desktop.page'),
                'cover_url' => $summary->json('originalimage.source') ?: $summary->json('thumbnail.source'),
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    private function categoriesFromSubjects(array $subjects): array
    {
        $blocked = ['accessible book', 'protected daisy', 'in library', 'overdrive'];

        return collect($subjects)
            ->filter(fn ($subject) => is_string($subject) && trim($subject) !== '')
            ->map(fn ($subject) => trim($subject))
            ->reject(fn ($subject) => in_array(Str::lower($subject), $blocked, true))
            ->take(3)
            ->values()
            ->all();
    }

    private function matchingCategoryIds(array $categories): array
    {
        return collect($categories)
            ->filter(fn ($name) => is_string($name) && trim($name) !== '')
            ->map(fn ($name) => Category::where('slug', Str::slug($name))->value('id'))
            ->filter()
            ->values()
            ->all();
    }
}
