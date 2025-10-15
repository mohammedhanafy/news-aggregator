<?php

namespace App\Services;

use App\Contracts\NewsApiInterface;
use App\Services\Kafka\KafkaService;
use Illuminate\Support\Facades\Log;

class ArticleAggregatorService
{
    public function __construct(
        protected KafkaService $kafka,
    ) {}

    /**
     * Fetch and store articles from a news API service.
     */
    public function aggregateFromSource(NewsApiInterface $newsApi, array $params = []): int
    {
        Log::info("Starting aggregation from {$newsApi->getSourceName()}");

        // Fetch articles from API
        $data = $newsApi->fetchArticles($params);
        
        if (empty($data)) {
            Log::warning("No data received from {$newsApi->getSourceName()}");
            return 0;
        }

        // Transform articles to standardized format
        $articles = $newsApi->transformArticles($data);
        
        if (empty($articles)) {
            Log::warning("No articles to process from {$newsApi->getSourceName()}");
            return 0;
        }

        $queuedCount = 0;
        $sourceName = $newsApi->getSourceName();

        foreach ($articles as $articleData) {
            try {
                // Add source information
                $articleData['source'] = $sourceName;

                // Send article directly to Kafka
                $topic = $this->kafka->getTopic('articles_processed');
                $this->kafka->produce($topic, $articleData, $sourceName);
                
                $queuedCount++;
            } catch (\Exception $e) {
                Log::error("Failed to queue article", [
                    'source' => $sourceName,
                    'error' => $e->getMessage(),
                    'article' => $articleData['title'] ?? 'Unknown'
                ]);
            }
        }

        Log::info("Completed aggregation from {$newsApi->getSourceName()}", [
            'queued' => $queuedCount,
            'total' => count($articles)
        ]);

        return $queuedCount;
    }

    /**
     * Aggregate from all sources.
     */
    public function aggregateFromAllSources(array $newsApiServices, array $params = []): array
    {
        $results = [];

        foreach ($newsApiServices as $serviceName => $newsApi) {
            try {
                $count = $this->aggregateFromSource($newsApi, $params);
                $results[$serviceName] = $count;
            } catch (\Exception $e) {
                Log::error("Failed to aggregate from {$serviceName}", [
                    'error' => $e->getMessage()
                ]);
                $results[$serviceName] = 0;
            }
        }

        return $results;
    }
}
