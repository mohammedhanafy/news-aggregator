<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Elasticsearch Hosts
    |--------------------------------------------------------------------------
    |
    | Array of Elasticsearch host addresses
    |
    */

    'hosts' => explode(',', env('ELASTICSEARCH_HOSTS', 'localhost:9200')),

    /*
    |--------------------------------------------------------------------------
    | Default Index
    |--------------------------------------------------------------------------
    |
    | The default index name for articles
    |
    */

    'index' => env('ELASTICSEARCH_INDEX', 'articles'),

    /*
    |--------------------------------------------------------------------------
    | Connection Settings
    |--------------------------------------------------------------------------
    */

    'retries' => env('ELASTICSEARCH_RETRIES', 2),
    
    'timeout' => env('ELASTICSEARCH_TIMEOUT', 30),

    /*
    |--------------------------------------------------------------------------
    | Index Settings
    |--------------------------------------------------------------------------
    */

    'settings' => [
        'number_of_shards' => env('ELASTICSEARCH_SHARDS', 3),
        'number_of_replicas' => env('ELASTICSEARCH_REPLICAS', 1),
        'max_result_window' => env('ELASTICSEARCH_MAX_RESULT_WINDOW', 10000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Mapping Configuration
    |--------------------------------------------------------------------------
    */

    'mappings' => [
        'properties' => [
            'title' => [
                'type' => 'text',
                'analyzer' => 'standard',
                'fields' => [
                    'keyword' => [
                        'type' => 'keyword',
                        'ignore_above' => 256,
                    ],
                ],
            ],
            'description' => [
                'type' => 'text',
                'analyzer' => 'standard',
            ],
            'content' => [
                'type' => 'text',
                'analyzer' => 'standard',
            ],
            'author' => [
                'type' => 'text',
                'analyzer' => 'standard',
                'fields' => [
                    'keyword' => [
                        'type' => 'keyword',
                        'ignore_above' => 256,
                    ],
                ],
            ],
            'source' => [
                'type' => 'text',
                'analyzer' => 'standard',
                'fields' => [
                    'keyword' => [
                        'type' => 'keyword',
                        'ignore_above' => 256,
                    ],
                ],
            ],
            'category' => [
                'type' => 'text',
                'analyzer' => 'standard',
                'fields' => [
                    'keyword' => [
                        'type' => 'keyword',
                        'ignore_above' => 256,
                    ],
                ],
            ],
            'url' => [
                'type' => 'keyword',
                'index' => false,
            ],
            'image_url' => [
                'type' => 'keyword',
                'index' => false,
            ],
            'published_at' => [
                'type' => 'date',
            ],
            'created_at' => [
                'type' => 'date',
            ],
        ],
    ],

];
