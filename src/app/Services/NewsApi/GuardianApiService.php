<?php

namespace App\Services\NewsApi;

use App\Contracts\NewsApiInterface;
use App\Services\CircuitBreaker\CircuitBreakerService;
use App\Services\CircuitBreaker\CircuitBreakerException;
use App\Services\CircuitBreaker\CircuitBreakerOpenException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class GuardianApiService implements NewsApiInterface
{
    protected string $apiKey;
    protected string $baseUrl;
    protected CircuitBreakerService $circuitBreaker;

    public function __construct(CircuitBreakerService $circuitBreaker)
    {
        $this->apiKey = config('news.guardian.key');
        $this->baseUrl = config('news.guardian.base_url');
        $this->circuitBreaker = $circuitBreaker;
    }

    public function fetchArticles(array $params = []): array
    {
        try {
            return $this->circuitBreaker->execute(function () use ($params) {
                $response = Http::timeout(10)->get("{$this->baseUrl}/search", array_merge([
                    'api-key' => $this->apiKey,
                    'show-fields' => 'all',
                    'page-size' => 50,
                    'order-by' => 'newest',
                ], $params));

                if ($response->successful()) {
                    return $response->json();
                }

                Log::error('Guardian API request failed', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);

                throw new Exception("Guardian API request failed with status: {$response->status()}");
            });
        } catch (CircuitBreakerOpenException $e) {
            Log::warning('Guardian circuit breaker is open', ['message' => $e->getMessage()]);
            return [];
        } catch (CircuitBreakerException $e) {
            Log::error('Guardian circuit breaker exception', ['message' => $e->getMessage()]);
            return [];
        } catch (Exception $e) {
            Log::error('Guardian API exception', ['message' => $e->getMessage()]);
            return [];
        }
    }

    public function getSourceName(): string
    {
        return 'guardian';
    }

    public function transformArticles(array $data): array
    {
        if (!isset($data['response']['results']) || !is_array($data['response']['results'])) {
            return [];
        }

        return array_map(function ($article) {
            $fields = $article['fields'] ?? [];
            
            return [
                'title' => $article['webTitle'] ?? '',
                'description' => $fields['trailText'] ?? $fields['standfirst'] ?? null,
                'content' => $fields['bodyText'] ?? $fields['body'] ?? null,
                'author' => $fields['byline'] ?? null,
                'url' => $article['webUrl'] ?? '',
                'image_url' => $fields['thumbnail'] ?? null,
                'published_at' => $article['webPublicationDate'] ?? now(),
                'external_id' => $article['id'] ?? md5($article['webUrl'] ?? ''),
                'source_name' => 'The Guardian',
                'category' => $this->mapCategory($article),
            ];
        }, $data['response']['results']);
    }

    protected function mapCategory(array $article): string
    {
        $sectionName = strtolower($article['sectionName'] ?? '');
        
        $categoryMap = [
            'sport' => 'sports',
            'football' => 'sports',
            'technology' => 'technology',
            'tech' => 'technology',
            'business' => 'business',
            'science' => 'science',
            'health' => 'health',
            'culture' => 'entertainment',
            'film' => 'entertainment',
            'music' => 'entertainment',
            'politics' => 'politics',
            'world' => 'world',
        ];

        return $categoryMap[$sectionName] ?? 'general';
    }
}
