<?php

namespace App\Services\CircuitBreaker;

class CircuitBreakerFactory
{
    protected array $config;

    public function __construct()
    {
        $this->config = config('circuit_breaker', [
            'failure_threshold' => 5,
            'success_threshold' => 2,
            'timeout' => 60,
            'max_retries' => 3,
            'base_backoff_ms' => 1000,
        ]);
    }

    /**
     * Create a circuit breaker instance for a specific service
     */
    public function create(string $serviceName): CircuitBreakerService
    {
        return new CircuitBreakerService(
            serviceName: $serviceName,
            failureThreshold: $this->config['failure_threshold'],
            successThreshold: $this->config['success_threshold'],
            timeout: $this->config['timeout'],
            maxRetries: $this->config['max_retries'],
            baseBackoffMs: $this->config['base_backoff_ms']
        );
    }

    /**
     * Create a circuit breaker with custom configuration
     */
    public function createWithConfig(string $serviceName, array $customConfig): CircuitBreakerService
    {
        $config = array_merge($this->config, $customConfig);

        return new CircuitBreakerService(
            serviceName: $serviceName,
            failureThreshold: $config['failure_threshold'],
            successThreshold: $config['success_threshold'],
            timeout: $config['timeout'],
            maxRetries: $config['max_retries'],
            baseBackoffMs: $config['base_backoff_ms']
        );
    }
}
