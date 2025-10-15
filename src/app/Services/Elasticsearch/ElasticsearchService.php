<?php

namespace App\Services\Elasticsearch;

use Elastic\Elasticsearch\ClientBuilder;
use Elastic\Elasticsearch\Client;
use Illuminate\Support\Facades\Log;

class ElasticsearchService
{
    protected Client $client;
    protected array $config;
    protected string $index;

    public function __construct()
    {
        $this->config = config('elasticsearch');
        $this->index = $this->config['index'];
        $this->client = ClientBuilder::create()
            ->setHosts($this->config['hosts'])
            ->setRetries($this->config['retries'])
            ->build();
    }

    /**
     * Create index if it doesn't exist
     */
    public function createIndex(): bool
    {
        try {
            if ($this->indexExists()) {
                Log::info("Elasticsearch index '{$this->index}' already exists");
                return true;
            }

            $params = [
                'index' => $this->index,
                'body' => [
                    'settings' => $this->config['settings'],
                    'mappings' => $this->config['mappings'],
                ],
            ];

            $response = $this->client->indices()->create($params);
            
            Log::info("Elasticsearch index '{$this->index}' created successfully");
            return true;

        } catch (\Exception $e) {
            Log::error('Failed to create Elasticsearch index', [
                'index' => $this->index,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Check if index exists
     */
    public function indexExists(): bool
    {
        try {
            return $this->client->indices()->exists(['index' => $this->index])->asBool();
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Index a document
     */
    public function indexDocument(int $id, array $document): bool
    {
        try {
            $params = [
                'index' => $this->index,
                'id' => $id,
                'body' => $document,
            ];

            $this->client->index($params);
            
            Log::info('Document indexed in Elasticsearch', [
                'index' => $this->index,
                'id' => $id,
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('Failed to index document in Elasticsearch', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Search documents
     */
    public function search(array $query, int $from = 0, int $size = 10, array $sort = []): array
    {
        try {
            $params = [
                'index' => $this->index,
                'body' => [
                    'query' => $query,
                    'from' => $from,
                    'size' => $size,
                ],
            ];

            if (!empty($sort)) {
                $params['body']['sort'] = $sort;
            }

            $response = $this->client->search($params);
            
            return $this->formatSearchResults($response->asArray());

        } catch (\Exception $e) {
            Log::error('Elasticsearch search failed', [
                'query' => $query,
                'error' => $e->getMessage(),
            ]);
            return ['hits' => [], 'total' => 0];
        }
    }

    /**
     * Full-text search across multiple fields
     */
    public function multiMatchSearch(
        string $searchTerm,
        array $fields = ['title', 'description', 'content'],
        int $from = 0,
        int $size = 10,
        array $filters = []
    ): array {
        $must = [
            [
                'multi_match' => [
                    'query' => $searchTerm,
                    'fields' => $fields,
                    'type' => 'best_fields',
                    'operator' => 'or',
                    'fuzziness' => 'AUTO',
                ],
            ],
        ];

        // Add filters
        $filter = [];
        
        if (!empty($filters['category'])) {
            $filter[] = ['match' => ['category' => $filters['category']]];
        }

        if (!empty($filters['source'])) {
            $filter[] = ['match' => ['source' => $filters['source']]];
        }

        if (!empty($filters['author'])) {
            $filter[] = ['match' => ['author' => $filters['author']]];
        }

        if (!empty($filters['date_from'])) {
            $filter[] = [
                'range' => [
                    'published_at' => [
                        'gte' => $filters['date_from'],
                    ],
                ],
            ];
        }

        if (!empty($filters['date_to'])) {
            $filter[] = [
                'range' => [
                    'published_at' => [
                        'lte' => $filters['date_to'],
                    ],
                ],
            ];
        }

        $query = [
            'bool' => [
                'must' => $must,
            ],
        ];

        if (!empty($filter)) {
            $query['bool']['filter'] = $filter;
        }

        $sort = [
            ['published_at' => ['order' => 'desc']],
            '_score',
        ];

        return $this->search($query, $from, $size, $sort);
    }

    /**
     * Get document by ID
     */
    public function getDocument(int $id): ?array
    {
        try {
            $params = [
                'index' => $this->index,
                'id' => $id,
            ];

            $response = $this->client->get($params);
            $result = $response->asArray();

            return $result['_source'] ?? null;

        } catch (\Exception $e) {
            Log::error('Failed to get document from Elasticsearch', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Format search results
     */
    protected function formatSearchResults(array $response): array
    {
        $hits = [];
        
        foreach ($response['hits']['hits'] as $hit) {
            $hits[] = array_merge(
                ['id' => $hit['_id']],
                $hit['_source'],
                ['score' => $hit['_score']]
            );
        }

        return [
            'hits' => $hits,
            'total' => $response['hits']['total']['value'] ?? 0,
        ];
    }

    /**
     * Get aggregations
     */
    public function aggregate(string $field, int $size = 10): array
    {
        try {
            $aggField = in_array($field, ['author', 'source', 'category']) 
                ? "{$field}.keyword" 
                : $field;

            $params = [
                'index' => $this->index,
                'body' => [
                    'size' => 0,
                    'aggs' => [
                        "{$field}_agg" => [
                            'terms' => [
                                'field' => $aggField,
                                'size' => $size,
                            ],
                        ],
                    ],
                ],
            ];

            $response = $this->client->search($params);
            $result = $response->asArray();

            return $result['aggregations']["{$field}_agg"]['buckets'] ?? [];

        } catch (\Exception $e) {
            Log::error('Elasticsearch aggregation failed', [
                'field' => $field,
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }
}
