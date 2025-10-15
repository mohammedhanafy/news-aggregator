<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Kafka Brokers
    |--------------------------------------------------------------------------
    |
    | Comma-separated list of Kafka broker addresses
    |
    */

    'brokers' => env('KAFKA_BROKERS', 'localhost:9092'),

    /*
    |--------------------------------------------------------------------------
    | Consumer Group
    |--------------------------------------------------------------------------
    |
    | The consumer group ID for Kafka consumers
    |
    */

    'consumer_group' => env('KAFKA_CONSUMER_GROUP', 'news-aggregator-consumer-group'),

    /*
    |--------------------------------------------------------------------------
    | Topics
    |--------------------------------------------------------------------------
    |
    | Kafka topics used by the application
    |
    */

    'topics' => [
        'articles_processed' => env('KAFKA_TOPIC_ARTICLES_PROCESSED', 'articles.processed'),
        'articles_indexed' => env('KAFKA_TOPIC_ARTICLES_INDEXED', 'articles.indexed'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Producer Configuration
    |--------------------------------------------------------------------------
    */

    'producer' => [
        'compression_type' => env('KAFKA_COMPRESSION_TYPE', 'snappy'),
        'acks' => env('KAFKA_ACKS', 1),
        'retries' => env('KAFKA_RETRIES', 3),
        'timeout_ms' => env('KAFKA_TIMEOUT_MS', 30000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Consumer Configuration
    |--------------------------------------------------------------------------
    */

    'consumer' => [
        'auto_offset_reset' => env('KAFKA_AUTO_OFFSET_RESET', 'earliest'),
        'enable_auto_commit' => env('KAFKA_ENABLE_AUTO_COMMIT', true),
        'auto_commit_interval_ms' => env('KAFKA_AUTO_COMMIT_INTERVAL_MS', 5000),
        'session_timeout_ms' => env('KAFKA_SESSION_TIMEOUT_MS', 30000),
        'max_poll_records' => env('KAFKA_MAX_POLL_RECORDS', 500),
    ],

];
