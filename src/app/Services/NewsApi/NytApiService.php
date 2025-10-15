<?php

namespace App\Services\NewsApi;

use App\Contracts\NewsApiInterface;
use App\Services\CircuitBreaker\CircuitBreakerService;
use App\Services\CircuitBreaker\CircuitBreakerException;
use App\Services\CircuitBreaker\CircuitBreakerOpenException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class NytApiService implements NewsApiInterface
{
    protected string $apiKey;
    protected string $baseUrl;
    protected CircuitBreakerService $circuitBreaker;

    public function __construct(CircuitBreakerService $circuitBreaker)
    {
        $this->apiKey = config('news.nyt.key');
        $this->baseUrl = config('news.nyt.base_url');
        $this->circuitBreaker = $circuitBreaker;
    }

    public function fetchArticles(array $params = []): array
    {
        try {
            return $this->circuitBreaker->execute(function () use ($params) {
                $response = Http::timeout(10)->get("{$this->baseUrl}/search/v2/articlesearch.json", array_merge([
                    'api-key' => $this->apiKey,
                    'sort' => 'newest',
                ], $params));

                if ($response->successful()) {
                    return $response->json();
                }

                Log::error('NYT API request failed', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);

                throw new Exception("NYT API request failed with status: {$response->status()}");
            });
        } catch (CircuitBreakerOpenException $e) {
            Log::warning('NYT circuit breaker is open', ['message' => $e->getMessage()]);
            return [];
        } catch (CircuitBreakerException $e) {
            Log::error('NYT circuit breaker exception', ['message' => $e->getMessage()]);
            return [];
        } catch (Exception $e) {
            Log::error('NYT API exception', ['message' => $e->getMessage()]);
            return [];
        }
    }

    public function getSourceName(): string
    {
        return 'nyt';
    }

    public function transformArticles(array $data): array
    {
        if (!isset($data['response']['docs']) || !is_array($data['response']['docs'])) {
            return [];
        }

        return array_map(function ($article) {
            $multimedia = $article['multimedia'] ?? [];
            $imageUrl = null;
            
            if (!empty($multimedia) && isset($multimedia[0]['url'])) {
                $imageUrl = "https://www.nytimes.com/" . $multimedia[0]['url'];
            }

            return [
                'title' => $article['headline']['main'] ?? $article['abstract'] ?? '',
                'description' => $article['abstract'] ?? null,
                'content' => $article['lead_paragraph'] ?? $article['snippet'] ?? null,
                'author' => $this->extractAuthor($article),
                'url' => $article['web_url'] ?? '',
                'image_url' => $imageUrl,
                'published_at' => $article['pub_date'] ?? now(),
                'external_id' => $article['_id'] ?? md5($article['web_url'] ?? ''),
                'source_name' => 'The New York Times',
                'category' => $this->mapCategory($article),
            ];
        }, $data['response']['docs']);
    }

    protected function extractAuthor(array $article): ?string
    {
        if (isset($article['byline']['original'])) {
            return str_replace('By ', '', $article['byline']['original']);
        }

        if (isset($article['byline']['person']) && !empty($article['byline']['person'])) {
            $person = $article['byline']['person'][0];
            return ($person['firstname'] ?? '') . ' ' . ($person['lastname'] ?? '');
        }

        return null;
    }

    protected function mapCategory(array $article): string
    {
        $sectionName = strtolower($article['section_name'] ?? '');
        
        $categoryMap = [
            'sports' => 'sports',
            'technology' => 'technology',
            'business' => 'business',
            'science' => 'science',
            'health' => 'health',
            'arts' => 'entertainment',
            'movies' => 'entertainment',
            'theater' => 'entertainment',
            'us' => 'us',
            'world' => 'world',
            'politics' => 'politics',
        ];

        return $categoryMap[$sectionName] ?? 'general';
    }
}
