<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Repositories\ArticleRepository;
use App\Repositories\SourceRepository;
use App\Repositories\CategoryRepository;
use App\Services\Kafka\KafkaService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class StoreArticleJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 60;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public array $articleData
    ) {
        $this->onQueue('default');
    }

    /**
     * Execute the job.
     */
    public function handle(
        ArticleRepository $articleRepository,
        SourceRepository $sourceRepository,
        CategoryRepository $categoryRepository,
        KafkaService $kafka
    ): void {
        try {
            Log::info('Storing article in database', [
                'title' => $this->articleData['title'] ?? 'Unknown',
            ]);

            // Get or create source
            $source = $this->getOrCreateSource($sourceRepository);

            // Get or create category
            $category = $this->getOrCreateCategory($categoryRepository);

            // Prepare article data for database
            $data = [
                'source_id' => $source->id,
                'category_id' => $category->id,
                'title' => $this->articleData['title'],
                'description' => $this->articleData['description'] ?? null,
                'content' => $this->articleData['content'] ?? null,
                'author' => $this->articleData['author'] ?? null,
                'url' => $this->articleData['url'],
                'image_url' => $this->articleData['image_url'] ?? null,
                'published_at' => $this->articleData['published_at'] ?? now(),
                'external_id' => $this->articleData['external_id'],
            ];

            // Create or update article
            $article = $articleRepository->createOrUpdate($data);

            Log::info('Article stored in database', [
                'id' => $article->id,
                'title' => $article->title,
            ]);

            // Eager load relationships before dispatching to Elasticsearch job
            $article->load(['source', 'category']);

            // Dispatch job to index in Elasticsearch
            IndexArticleJob::dispatch($article->toArray())->onQueue('default');

            // Send to Kafka for analytics
            $topic = $kafka->getTopic('articles_indexed');
            $kafka->produce($topic, [
                'article_id' => $article->id,
                'action' => 'stored',
                'timestamp' => now()->toIso8601String(),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to store article', [
                'title' => $this->articleData['title'] ?? 'Unknown',
                'error' => $e->getMessage(),
            ]);

            $this->release(60);
        }
    }

    /**
     * Get or create source
     */
    protected function getOrCreateSource(SourceRepository $sourceRepository): mixed
    {
        $type = $this->articleData['source'] ?? 'unknown';
        $name = $this->articleData['source_name'] ?? ucfirst($type);

        $source = $sourceRepository->findByType($type);

        if (!$source) {
            $source = $sourceRepository->createOrUpdate([
                'name' => $name,
                'slug' => Str::slug($name),
                'type' => $type,
                'is_active' => true,
            ]);
        }

        return $source;
    }

    /**
     * Get or create category
     */
    protected function getOrCreateCategory(CategoryRepository $categoryRepository): mixed
    {
        $categoryName = $this->articleData['category'] ?? 'general';
        $slug = Str::slug($categoryName);

        $category = $categoryRepository->findBySlug($slug);

        if (!$category) {
            $category = $categoryRepository->createOrUpdate([
                'name' => ucfirst($categoryName),
                'slug' => $slug,
            ]);
        }

        return $category;
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('StoreArticleJob failed permanently', [
            'title' => $this->articleData['title'] ?? 'Unknown',
            'error' => $exception->getMessage(),
        ]);
    }
}
