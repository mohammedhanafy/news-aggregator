<?php

namespace App\Services\Kafka;

use RdKafka\Conf;
use RdKafka\Producer;
use RdKafka\KafkaConsumer;
use Illuminate\Support\Facades\Log;

class KafkaService
{
    protected Producer $producer;
    protected ?KafkaConsumer $consumer = null;
    protected array $config;

    public function __construct()
    {
        $this->config = config('kafka');
        $this->initializeProducer();
    }

    /**
     * Initialize Kafka producer
     */
    protected function initializeProducer(): void
    {
        $conf = new Conf();
        $conf->set('metadata.broker.list', $this->config['brokers']);
        $conf->set('compression.type', $this->config['producer']['compression_type']);
        $conf->set('message.send.max.retries', $this->config['producer']['retries']);
        
        $this->producer = new Producer($conf);
    }

    /**
     * Produce a message to Kafka topic
     */
    public function produce(string $topic, array $message, ?string $key = null): bool
    {
        try {
            $producerTopic = $this->producer->newTopic($topic);
            
            $producerTopic->produce(
                RD_KAFKA_PARTITION_UA,
                0,
                json_encode($message),
                $key
            );

            // Poll for events - this is necessary for producer to work
            $this->producer->poll(0);

            // Flush messages to ensure they are sent
            $result = $this->producer->flush(10000);
            
            if (RD_KAFKA_RESP_ERR_NO_ERROR !== $result) {
                Log::error('Kafka producer flush failed', ['error_code' => $result]);
                return false;
            }

            Log::info('Message produced to Kafka', [
                'topic' => $topic,
                'key' => $key,
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('Failed to produce message to Kafka', [
                'topic' => $topic,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Initialize Kafka consumer
     */
    public function initializeConsumer(array $topics): KafkaConsumer
    {
        if ($this->consumer) {
            return $this->consumer;
        }

        $conf = new Conf();
        
        // Set consumer group
        $conf->set('group.id', $this->config['consumer_group']);
        
        // Set broker list
        $conf->set('metadata.broker.list', $this->config['brokers']);
        
        // Set consumer configuration
        $conf->set('auto.offset.reset', $this->config['consumer']['auto_offset_reset']);
        $conf->set('enable.auto.commit', $this->config['consumer']['enable_auto_commit'] ? 'true' : 'false');
        
        if ($this->config['consumer']['enable_auto_commit']) {
            $conf->set('auto.commit.interval.ms', $this->config['consumer']['auto_commit_interval_ms']);
        }
        
        $conf->set('session.timeout.ms', $this->config['consumer']['session_timeout_ms']);

        $this->consumer = new KafkaConsumer($conf);
        $this->consumer->subscribe($topics);

        Log::info('Kafka consumer initialized', ['topics' => $topics]);

        return $this->consumer;
    }

    /**
     * Consume messages from Kafka
     */
    public function consume(array $topics, callable $callback, int $timeoutMs = 120000): void
    {
        $consumer = $this->initializeConsumer($topics);

        Log::info('Starting Kafka consumer');

        while (true) {
            $message = $consumer->consume($timeoutMs);

            switch ($message->err) {
                case RD_KAFKA_RESP_ERR_NO_ERROR:
                    try {
                        $data = json_decode($message->payload, true);
                        
                        Log::info('Message consumed from Kafka', [
                            'topic' => $message->topic_name,
                            'partition' => $message->partition,
                            'offset' => $message->offset,
                        ]);

                        // Process the message
                        $callback($data, $message);

                        // Commit offset if auto-commit is disabled
                        if (!$this->config['consumer']['enable_auto_commit']) {
                            $consumer->commit($message);
                        }

                    } catch (\Exception $e) {
                        Log::error('Error processing Kafka message', [
                            'error' => $e->getMessage(),
                            'topic' => $message->topic_name,
                        ]);
                    }
                    break;

                case RD_KAFKA_RESP_ERR__PARTITION_EOF:
                    Log::debug('No more messages; will wait for more');
                    break;

                case RD_KAFKA_RESP_ERR__TIMED_OUT:
                    Log::debug('Timed out waiting for messages');
                    break;

                default:
                    Log::error('Kafka consumer error', [
                        'error_code' => $message->err,
                        'error_message' => $message->errstr(),
                    ]);
                    break;
            }
        }
    }

    /**
     * Get topic name from config
     */
    public function getTopic(string $key): string
    {
        return $this->config['topics'][$key] ?? $key;
    }
}
