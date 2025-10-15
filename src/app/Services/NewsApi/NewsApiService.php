<?php

namespace App\Services\NewsApi;

use App\Contracts\NewsApiInterface;
use App\Services\CircuitBreaker\CircuitBreakerService;
use App\Services\CircuitBreaker\CircuitBreakerException;
use App\Services\CircuitBreaker\CircuitBreakerOpenException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class NewsApiService implements NewsApiInterface
{
    protected string $apiKey;
    protected string $baseUrl;
    protected CircuitBreakerService $circuitBreaker;

    public function __construct(CircuitBreakerService $circuitBreaker)
    {
        $this->apiKey = config('news.newsapi.key');
        $this->baseUrl = config('news.newsapi.base_url');
        $this->circuitBreaker = $circuitBreaker;
    }

    public function fetchArticles(array $params = []): array
    {
        try {
            return $this->circuitBreaker->execute(function () use ($params) {
                $defaultParams = [
                    'apiKey' => $this->apiKey,
                    'language' => 'en',
                    'pageSize' => 100,
                    'sortBy' => 'publishedAt',
                ];
                
                // If no search criteria provided, use a general query
                if (!isset($params['q']) && !isset($params['qInTitle']) && !isset($params['sources']) && !isset($params['domains'])) {
                    $params['q'] = 'technology';
                }
                
                $response = Http::timeout(10)->get("{$this->baseUrl}/everything", array_merge($defaultParams, $params));

                if ($response->successful()) {
                    return $response->json();
                }

                Log::error('NewsAPI request failed', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);

                throw new Exception("NewsAPI request failed with status: {$response->status()}");
            });
        } catch (CircuitBreakerOpenException $e) {
            Log::warning('NewsAPI circuit breaker is open', ['message' => $e->getMessage()]);
            return [];
        } catch (CircuitBreakerException $e) {
            Log::error('NewsAPI circuit breaker exception', ['message' => $e->getMessage()]);
            return [];
        } catch (Exception $e) {
            Log::error('NewsAPI exception', ['message' => $e->getMessage()]);
            return [];
        }
    }

    public function getSourceName(): string
    {
        return 'newsapi';
    }

    public function transformArticles(array $data): array
    {
        if (!isset($data['articles']) || !is_array($data['articles'])) {
            return [];
        }

        return array_map(function ($article) {
            return [
                'title' => $article['title'] ?? '',
                'description' => $article['description'] ?? null,
                'content' => $article['content'] ?? null,
                'author' => $article['author'] ?? null,
                'url' => $article['url'] ?? '',
                'image_url' => $article['urlToImage'] ?? null,
                'published_at' => $article['publishedAt'] ?? now(),
                'external_id' => md5($article['url'] ?? ''),
                'source_name' => $article['source']['name'] ?? 'Unknown',
                'category' => $this->mapCategory($article),
            ];
        }, $data['articles']);
    }

    protected function mapCategory(array $article): string
    {
        // Basic category mapping based on keywords
        $content = strtolower(($article['title'] ?? '') . ' ' . ($article['description'] ?? ''));
        
        if (str_contains($content, 'sport') || str_contains($content, 'football') || str_contains($content, 'basketball')) {
            return 'sports';
        } elseif (str_contains($content, 'tech') || str_contains($content, 'technology')) {
            return 'technology';
        } elseif (str_contains($content, 'business') || str_contains($content, 'economy')) {
            return 'business';
        } elseif (str_contains($content, 'health') || str_contains($content, 'medical')) {
            return 'health';
        } elseif (str_contains($content, 'entertainment') || str_contains($content, 'movie') || str_contains($content, 'music')) {
            return 'entertainment';
        } elseif (str_contains($content, 'science')) {
            return 'science';
        }

        return 'general';
    }
}
