<?php

namespace App\Services\CircuitBreaker;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Exception;

class CircuitBreakerService
{
    const STATE_CLOSED = 'closed';
    const STATE_OPEN = 'open';
    const STATE_HALF_OPEN = 'half_open';

    protected string $serviceName;
    protected int $failureThreshold;
    protected int $successThreshold;
    protected int $timeout;
    protected int $maxRetries;
    protected int $baseBackoffMs;

    public function __construct(
        string $serviceName,
        int $failureThreshold = 5,
        int $successThreshold = 2,
        int $timeout = 60,
        int $maxRetries = 3,
        int $baseBackoffMs = 1000
    ) {
        $this->serviceName = $serviceName;
        $this->failureThreshold = $failureThreshold;
        $this->successThreshold = $successThreshold;
        $this->timeout = $timeout;
        $this->maxRetries = $maxRetries;
        $this->baseBackoffMs = $baseBackoffMs;
    }

    /**
     * Execute a callable with circuit breaker protection and exponential backoff
     */
    public function execute(callable $callback)
    {
        $state = $this->getState();

        if ($state === self::STATE_OPEN) {
            if ($this->shouldAttemptReset()) {
                $this->setState(self::STATE_HALF_OPEN);
                Log::info("Circuit breaker transitioning to HALF_OPEN", ['service' => $this->serviceName]);
            } else {
                $this->logCircuitOpen();
                throw new CircuitBreakerOpenException(
                    "Circuit breaker is OPEN for {$this->serviceName}. Service temporarily unavailable."
                );
            }
        }

        return $this->executeWithRetry($callback);
    }

    /**
     * Execute callback with exponential backoff retry logic
     */
    protected function executeWithRetry(callable $callback)
    {
        $attempt = 0;
        $lastException = null;

        while ($attempt < $this->maxRetries) {
            try {
                $result = $callback();
                $this->recordSuccess();
                return $result;
            } catch (Exception $e) {
                $lastException = $e;
                $attempt++;

                Log::warning("Circuit breaker attempt {$attempt} failed", [
                    'service' => $this->serviceName,
                    'error' => $e->getMessage(),
                    'attempt' => $attempt
                ]);

                if ($attempt < $this->maxRetries) {
                    $this->exponentialBackoff($attempt);
                }
            }
        }

        // All retries failed
        $this->recordFailure();
        throw new CircuitBreakerException(
            "Service {$this->serviceName} failed after {$this->maxRetries} attempts: " . $lastException->getMessage(),
            0,
            $lastException
        );
    }

    /**
     * Exponential backoff with jitter
     */
    protected function exponentialBackoff(int $attempt): void
    {
        // Calculate exponential backoff: baseBackoff * 2^(attempt-1)
        $backoffMs = $this->baseBackoffMs * pow(2, $attempt - 1);
        
        // Add jitter (random variation ±25%)
        $jitter = $backoffMs * 0.25;
        $backoffMs = $backoffMs + rand(-$jitter, $jitter);
        
        // Cap at maximum 30 seconds
        $backoffMs = min($backoffMs, 30000);

        Log::info("Circuit breaker backoff", [
            'service' => $this->serviceName,
            'attempt' => $attempt,
            'backoff_ms' => $backoffMs
        ]);

        usleep($backoffMs * 1000); // Convert to microseconds
    }

    /**
     * Record successful execution
     */
    protected function recordSuccess(): void
    {
        $state = $this->getState();

        if ($state === self::STATE_HALF_OPEN) {
            $successCount = $this->incrementSuccessCount();
            
            if ($successCount >= $this->successThreshold) {
                $this->setState(self::STATE_CLOSED);
                $this->resetCounters();
                Log::info("Circuit breaker CLOSED", ['service' => $this->serviceName]);
            }
        } elseif ($state === self::STATE_CLOSED) {
            $this->resetFailureCount();
        }
    }

    /**
     * Record failed execution
     */
    protected function recordFailure(): void
    {
        $failureCount = $this->incrementFailureCount();

        if ($failureCount >= $this->failureThreshold) {
            $this->setState(self::STATE_OPEN);
            $this->setOpenTimestamp();
            Log::error("Circuit breaker OPENED", [
                'service' => $this->serviceName,
                'failure_count' => $failureCount
            ]);
        }
    }

    /**
     * Check if enough time has passed to attempt reset
     */
    protected function shouldAttemptReset(): bool
    {
        $openTimestamp = Cache::get($this->getOpenTimestampKey());
        
        if (!$openTimestamp) {
            return true;
        }

        return (time() - $openTimestamp) >= $this->timeout;
    }

    protected function getState(): string
    {
        return Cache::get($this->getStateKey(), self::STATE_CLOSED);
    }

    protected function setState(string $state): void
    {
        Cache::put($this->getStateKey(), $state, 3600); // 1 hour TTL
    }

    protected function incrementFailureCount(): int
    {
        $key = $this->getFailureCountKey();
        $count = Cache::get($key, 0) + 1;
        Cache::put($key, $count, 3600);
        return $count;
    }

    protected function resetFailureCount(): void
    {
        Cache::forget($this->getFailureCountKey());
    }

    protected function incrementSuccessCount(): int
    {
        $key = $this->getSuccessCountKey();
        $count = Cache::get($key, 0) + 1;
        Cache::put($key, $count, 3600);
        return $count;
    }

    protected function resetCounters(): void
    {
        Cache::forget($this->getFailureCountKey());
        Cache::forget($this->getSuccessCountKey());
    }

    protected function setOpenTimestamp(): void
    {
        Cache::put($this->getOpenTimestampKey(), time(), 3600);
    }

    protected function logCircuitOpen(): void
    {
        Log::warning("Circuit breaker is OPEN - request blocked", [
            'service' => $this->serviceName,
            'state' => self::STATE_OPEN
        ]);
    }

    protected function getStateKey(): string
    {
        return "circuit_breaker:{$this->serviceName}:state";
    }

    protected function getFailureCountKey(): string
    {
        return "circuit_breaker:{$this->serviceName}:failures";
    }

    protected function getSuccessCountKey(): string
    {
        return "circuit_breaker:{$this->serviceName}:successes";
    }

    protected function getOpenTimestampKey(): string
    {
        return "circuit_breaker:{$this->serviceName}:open_timestamp";
    }

    /**
     * Manually reset the circuit breaker
     */
    public function reset(): void
    {
        $this->setState(self::STATE_CLOSED);
        $this->resetCounters();
        Cache::forget($this->getOpenTimestampKey());
        
        Log::info("Circuit breaker manually reset", ['service' => $this->serviceName]);
    }

    /**
     * Get current circuit breaker status
     */
    public function getStatus(): array
    {
        return [
            'service' => $this->serviceName,
            'state' => $this->getState(),
            'failure_count' => Cache::get($this->getFailureCountKey(), 0),
            'success_count' => Cache::get($this->getSuccessCountKey(), 0),
            'open_timestamp' => Cache::get($this->getOpenTimestampKey()),
        ];
    }
}
