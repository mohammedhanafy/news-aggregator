<?php

namespace App\Console\Commands;

use App\Services\CircuitBreaker\CircuitBreakerService;
use Illuminate\Console\Command;

class CircuitBreakerResetCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'circuit-breaker:reset {service?} {--all}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Manually reset circuit breakers (use with caution)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if ($this->option('all')) {
            $this->resetAllServices();
        } elseif ($service = $this->argument('service')) {
            $this->resetService($service);
        } else {
            $this->error('Please specify a service name or use --all flag');
            $this->line('Example: php artisan circuit-breaker:reset newsapi');
            $this->line('Example: php artisan circuit-breaker:reset --all');
            return 1;
        }

        return 0;
    }

    protected function resetAllServices(): void
    {
        $services = ['newsapi', 'guardian', 'nyt'];
        
        if (!$this->confirm('Are you sure you want to reset ALL circuit breakers?')) {
            $this->info('Reset cancelled.');
            return;
        }

        $this->info('Resetting all circuit breakers...');
        $this->line('');

        foreach ($services as $serviceName) {
            $this->resetService($serviceName, false);
        }

        $this->line('');
        $this->info('✓ All circuit breakers have been reset');
    }

    protected function resetService(string $serviceName, bool $confirm = true): void
    {
        if ($confirm && !$this->confirm("Reset circuit breaker for {$serviceName}?")) {
            $this->info('Reset cancelled.');
            return;
        }

        $breaker = new CircuitBreakerService($serviceName);
        
        // Get status before reset
        $beforeStatus = $breaker->getStatus();
        
        // Reset the circuit breaker
        $breaker->reset();
        
        $this->info("✓ Circuit breaker reset: {$serviceName}");
        
        if ($confirm) {
            $this->line("  Previous state: {$beforeStatus['state']}");
            $this->line("  Previous failures: {$beforeStatus['failure_count']}");
            $this->line('  New state: CLOSED');
        }
    }
}
