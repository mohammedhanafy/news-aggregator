<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Services\Elasticsearch\ElasticsearchService;
use App\Services\Cache\CacheService;
use Illuminate\Support\Facades\Log;

class IndexArticleJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 60;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public array $article
    ) {
        $this->onQueue('default');
    }

    /**
     * Execute the job.
     */
    public function handle(
        ElasticsearchService $elasticsearch,
        CacheService $cache
    ): void {
        try {
            Log::info('Indexing article in Elasticsearch', [
                'id' => $this->article['id'],
                'title' => $this->article['title'] ?? 'Unknown',
            ]);

            // Prepare document for Elasticsearch
            $document = [
                'title' => $this->article['title'],
                'description' => $this->article['description'] ?? '',
                'content' => $this->article['content'] ?? '',
                'author' => $this->article['author'] ?? '',
                'source' => $this->article['source']['name'] ?? '',
                'category' => $this->article['category']['name'] ?? '',
                'url' => $this->article['url'] ?? '',
                'image_url' => $this->article['image_url'] ?? '',
                'published_at' => $this->article['published_at'] ?? now(),
                'created_at' => $this->article['created_at'] ?? now(),
            ];

            // Index in Elasticsearch
            $elasticsearch->indexDocument($this->article['id'], $document);

            // Cache the article
            $cache->cacheArticle($this->article['id'], $this->article);

            // Invalidate search caches
            $cache->deletePattern('search:*');

            Log::info('Article indexed successfully', [
                'id' => $this->article['id'],
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to index article', [
                'id' => $this->article['id'],
                'error' => $e->getMessage(),
            ]);

            $this->release(30);
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('IndexArticleJob failed permanently', [
            'id' => $this->article['id'],
            'title' => $this->article['title'] ?? 'Unknown',
            'error' => $exception->getMessage(),
        ]);
    }
}
