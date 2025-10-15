<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ArticleAggregatorService;

class FetchNewsArticles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'news:fetch';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch news articles from external APIs';

    /**
     * Execute the console command.
     */
    public function handle(ArticleAggregatorService $aggregator): int
    {
        $this->info('Starting news article aggregation...');

        $services = app('news.services');

        $results = $aggregator->aggregateFromAllSources($services);
        
        foreach ($results as $serviceName => $count) {
            $this->info("{$serviceName}: {$count} articles");
        }

        $total = array_sum($results);
        $this->info("Total articles fetched: {$total}");

        $this->info('Aggregation completed!');
        return Command::SUCCESS;
    }
}
