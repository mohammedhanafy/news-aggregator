<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\SourceController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
*/

// Health check endpoint
Route::get('/health', function () {
    $health = [
        'status' => 'healthy',
        'timestamp' => now()->toIso8601String(),
        'service' => 'News Aggregator API',
        'version' => config('app.version', '1.0.0'),
        'environment' => config('app.env'),
        'checks' => [],
    ];

    $allHealthy = true;

    // Database check
    try {
        DB::connection()->getPdo();
        DB::connection()->getDatabaseName();
        $health['checks']['database'] = [
            'status' => 'healthy',
            'connection' => config('database.default'),
            'database' => DB::connection()->getDatabaseName(),
        ];
    } catch (\Exception $e) {
        $allHealthy = false;
        $health['checks']['database'] = [
            'status' => 'unhealthy',
            'error' => $e->getMessage(),
        ];
    }

    // Kafka check
    try {
        $conf = new \RdKafka\Conf();
        $conf->set('metadata.broker.list', config('kafka.brokers'));
        $conf->set('socket.timeout.ms', '2000');
        $conf->set('api.version.request.timeout.ms', '2000');
        
        $producer = new \RdKafka\Producer($conf);
        
        $metadata = $producer->getMetadata(true, null, 2000);
        
        $brokerCount = count($metadata->getBrokers());
        $topicCount = count($metadata->getTopics());
        
        if ($brokerCount > 0) {
            $brokers = [];
            foreach ($metadata->getBrokers() as $broker) {
                $brokers[] = [
                    'id' => $broker->getId(),
                    'host' => $broker->getHost(),
                    'port' => $broker->getPort(),
                ];
            }
            
            $health['checks']['kafka'] = [
                'status' => 'healthy',
                'brokers' => $brokers,
                'broker_count' => $brokerCount,
                'topic_count' => $topicCount,
            ];
        } else {
            $allHealthy = false;
            $health['checks']['kafka'] = [
                'status' => 'unhealthy',
                'error' => 'No brokers available',
            ];
        }
    } catch (\Exception $e) {
        $allHealthy = false;
        $health['checks']['kafka'] = [
            'status' => 'unhealthy',
            'error' => $e->getMessage(),
        ];
    }

    // Redis check
    try {
        $redis = Redis::connection();
        $redis->ping();
        $health['checks']['redis'] = [
            'status' => 'healthy',
            'connection' => config('cache.default'),
        ];
    } catch (\Exception $e) {
        $allHealthy = false;
        $health['checks']['redis'] = [
            'status' => 'unhealthy',
            'error' => $e->getMessage(),
        ];
    }

    // Elasticsearch check
    try {
        $elasticsearch = app(\App\Services\Elasticsearch\ElasticsearchService::class);
        $indexExists = $elasticsearch->indexExists();
        $health['checks']['elasticsearch'] = [
            'status' => $indexExists ? 'healthy' : 'degraded',
            'index' => config('elasticsearch.index'),
            'index_exists' => $indexExists,
        ];
        if (!$indexExists) {
            $allHealthy = false;
        }
    } catch (\Exception $e) {
        $allHealthy = false;
        $health['checks']['elasticsearch'] = [
            'status' => 'unhealthy',
            'error' => $e->getMessage(),
        ];
    }

    // Set overall status
    $health['status'] = $allHealthy ? 'healthy' : 'unhealthy';
    $httpStatus = $allHealthy ? 200 : 503;

    return response()->json($health, $httpStatus);
});

Route::middleware('throttle:60,1')->group(function () {
    // Articles endpoints
    Route::prefix('articles')->group(function (){
        // Search articles with filters
        Route::get('/search', [ArticleController::class, 'search']);
        
        // Hot/trending articles
        Route::get('/hot', [ArticleController::class, 'hot']);
        
        // Get articles by category
        Route::get('/category/{category}', [ArticleController::class, 'byCategory']);
        
        // Get articles by source
        Route::get('/source/{source}', [ArticleController::class, 'bySource']);
        
        // Get aggregations/statistics
        Route::get('/aggregations', [ArticleController::class, 'aggregations']);
        
        // Get specific article
        Route::get('/{id}', [ArticleController::class, 'show']);
    });

    // Categories endpoints
    Route::get('/categories', [CategoryController::class, 'index']);

    // Sources endpoints
    Route::get('/sources', [SourceController::class, 'index']);
});
