<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Kafka\KafkaService;
use App\Jobs\StoreArticleJob;
use Illuminate\Support\Facades\Log;

class ConsumeKafkaMessages extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'kafka:consume {--topic= : Specific topic to consume from}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Consume messages from Kafka topics';

    /**
     * Execute the console command.
     */
    public function handle(KafkaService $kafka): int
    {
        $topic = $this->option('topic') ?? $kafka->getTopic('articles_processed');
        
        $this->info("Starting Kafka consumer for topic: {$topic}");
        
        try {
            $kafka->consume(
                [$topic],
                function ($data, $message) {
                    $this->processMessage($data, $message);
                }
            );

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $this->error("Kafka consumer error: {$e->getMessage()}");
            Log::error('Kafka consumer failed', ['error' => $e->getMessage()]);
            return Command::FAILURE;
        }
    }

    /**
     * Process consumed message
     */
    protected function processMessage(array $data, $message): void
    {
        $this->info("Processing message from topic: {$message->topic_name}");

        try {
            // Dispatch job to store article in database
            StoreArticleJob::dispatch($data);

            $this->info("Message dispatched to queue successfully");

        } catch (\Exception $e) {
            $this->error("Failed to process message: {$e->getMessage()}");
            Log::error('Failed to process Kafka message', [
                'topic' => $message->topic_name,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
