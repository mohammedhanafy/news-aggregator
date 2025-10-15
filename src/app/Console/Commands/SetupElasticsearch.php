<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Elasticsearch\ElasticsearchService;

class SetupElasticsearch extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'elasticsearch:setup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Setup Elasticsearch index and mappings';

    /**
     * Execute the console command.
     */
    public function handle(ElasticsearchService $elasticsearch): int
    {
        $this->info('Setting up Elasticsearch...');

        if ($elasticsearch->createIndex()) {
            $this->info('✓ Elasticsearch index created successfully');
            return Command::SUCCESS;
        }

        $this->error('✗ Failed to create Elasticsearch index');
        return Command::FAILURE;
    }
}
