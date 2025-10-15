<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Circuit Breaker Configuration
    |--------------------------------------------------------------------------
    |
    | Global configuration for circuit breaker behavior across all services.
    | These values can be overridden per service if needed.
    |
    */

    'failure_threshold' => env('CIRCUIT_BREAKER_FAILURE_THRESHOLD', 5),
    
    'success_threshold' => env('CIRCUIT_BREAKER_SUCCESS_THRESHOLD', 2),
    
    'timeout' => env('CIRCUIT_BREAKER_TIMEOUT', 60),
    
    'max_retries' => env('CIRCUIT_BREAKER_MAX_RETRIES', 3),
    
    'base_backoff_ms' => env('CIRCUIT_BREAKER_BASE_BACKOFF_MS', 1000),

];
