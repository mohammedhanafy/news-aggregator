<?php

namespace App\Services\Cache;

use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;

class CacheService
{
    // Cache TTL constants (in seconds)
    const TTL_SEARCH_RESULTS = 600;      // 10 minutes
    const TTL_HOT_ARTICLES = 300;        // 5 minutes
    const TTL_ARTICLE_DETAIL = 1800;     // 30 minutes

    /**
     * Get cached data
     */
    public function get(string $key): mixed
    {
        try {
            $value = Redis::get($key);
            
            if ($value) {
                Log::debug('Cache hit', ['key' => $key]);
                return json_decode($value, true);
            }

            Log::debug('Cache miss', ['key' => $key]);
            return null;

        } catch (\Exception $e) {
            Log::error('Redis get failed', [
                'key' => $key,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Set cached data with TTL
     */
    public function set(string $key, mixed $value, int $ttl = 3600): bool
    {
        try {
            $serialized = json_encode($value);
            Redis::setex($key, $ttl, $serialized);
            
            Log::debug('Cache set', ['key' => $key, 'ttl' => $ttl]);
            return true;

        } catch (\Exception $e) {
            Log::error('Redis set failed', [
                'key' => $key,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Delete cached data
     */
    public function delete(string $key): bool
    {
        try {
            Redis::del($key);
            Log::debug('Cache deleted', ['key' => $key]);
            return true;

        } catch (\Exception $e) {
            Log::error('Redis delete failed', [
                'key' => $key,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Delete multiple keys by pattern
     */
    public function deletePattern(string $pattern): int
    {
        try {
            $keys = Redis::keys($pattern);
            
            if (empty($keys)) {
                return 0;
            }

            Redis::del($keys);
            $count = count($keys);
            
            Log::info('Cache pattern deleted', ['pattern' => $pattern, 'count' => $count]);
            return $count;

        } catch (\Exception $e) {
            Log::error('Redis pattern delete failed', [
                'pattern' => $pattern,
                'error' => $e->getMessage(),
            ]);
            return 0;
        }
    }

    /**
     * Remember: Get from cache or execute callback and cache result
     */
    public function remember(string $key, int $ttl, callable $callback): mixed
    {
        $cached = $this->get($key);
        
        if ($cached !== null) {
            return $cached;
        }

        $value = $callback();
        $this->set($key, $value, $ttl);
        
        return $value;
    }

    /**
     * Cache hot articles (trending/most viewed)
     */
    public function cacheHotArticles(array $articles): bool
    {
        return $this->set('hot_articles', $articles, self::TTL_HOT_ARTICLES);
    }

    /**
     * Get hot articles from cache
     */
    public function getHotArticles(): ?array
    {
        return $this->get('hot_articles');
    }

    /**
     * Cache article detail
     */
    public function cacheArticle(int $articleId, array $article): bool
    {
        return $this->set("article:{$articleId}", $article, self::TTL_ARTICLE_DETAIL);
    }

    /**
     * Get article detail from cache
     */
    public function getArticle(int $articleId): ?array
    {
        return $this->get("article:{$articleId}");
    }

    /**
     * Increment article view count
     */
    public function incrementArticleViews(int $articleId): int
    {
        try {
            $key = "article_views:{$articleId}";
            $views = Redis::incr($key);
            
            // Set expiry if this is the first increment
            if ($views == 1) {
                Redis::expire($key, 86400); // 24 hours
            }
            
            return $views;

        } catch (\Exception $e) {
            Log::error('Failed to increment article views', [
                'article_id' => $articleId,
                'error' => $e->getMessage(),
            ]);
            return 0;
        }
    }

    /**
     * Get most viewed articles (from sorted set)
     */
    public function getMostViewedArticles(int $limit = 10): array
    {
        try {
            // Get article IDs sorted by views
            $articleIds = Redis::zrevrange('article_views_sorted', 0, $limit - 1, 'WITHSCORES');
            
            $results = [];
            for ($i = 0; $i < count($articleIds); $i += 2) {
                $results[] = [
                    'article_id' => (int) $articleIds[$i],
                    'views' => (int) $articleIds[$i + 1],
                ];
            }
            
            return $results;

        } catch (\Exception $e) {
            Log::error('Failed to get most viewed articles', [
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * Add article to most viewed sorted set
     */
    public function addToMostViewed(int $articleId, int $views): bool
    {
        try {
            Redis::zadd('article_views_sorted', $views, $articleId);
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to add to most viewed', [
                'article_id' => $articleId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
}
