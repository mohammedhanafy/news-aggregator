<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\NewsApi\NewsApiService;
use App\Services\NewsApi\GuardianApiService;
use App\Services\NewsApi\NytApiService;
use App\Services\CircuitBreaker\CircuitBreakerFactory;

class NewsApiServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Register Circuit Breaker Factory
        $this->app->singleton(CircuitBreakerFactory::class, function ($app) {
            return new CircuitBreakerFactory();
        });

        // Register NewsAPI service
        $this->app->bind('newsapi', function ($app) {
            $factory = $app->make(CircuitBreakerFactory::class);
            return new NewsApiService($factory->create('newsapi'));
        });

        // Register Guardian API service
        $this->app->bind('guardian', function ($app) {
            $factory = $app->make(CircuitBreakerFactory::class);
            return new GuardianApiService($factory->create('guardian'));
        });

        // Register NYT API service
        $this->app->bind('nyt', function ($app) {
            $factory = $app->make(CircuitBreakerFactory::class);
            return new NytApiService($factory->create('nyt'));
        });

        // Register all news API services as array
        $this->app->singleton('news.services', function ($app) {
            return [
                'newsapi' => $app->make('newsapi'),
                'guardian' => $app->make('guardian'),
                'nyt' => $app->make('nyt'),
            ];
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
