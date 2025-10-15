<?php

namespace App\Console\Commands;

use App\Services\CircuitBreaker\CircuitBreakerService;
use Illuminate\Console\Command;

class CircuitBreakerStatusCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'circuit-breaker:status {service?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check the status of circuit breakers for external API services';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $service = $this->argument('service');
        
        if ($service) {
            $this->showServiceStatus($service);
        } else {
            $this->showAllServicesStatus();
        }

        return 0;
    }

    protected function showAllServicesStatus(): void
    {
        $services = ['newsapi', 'guardian', 'nyt'];
        
        $this->info('Circuit Breaker Status for All Services');
        $this->line('');

        $rows = [];
        foreach ($services as $serviceName) {
            $breaker = new CircuitBreakerService($serviceName);
            $status = $breaker->getStatus();
            
            $stateColor = match($status['state']) {
                'closed' => '<fg=green>CLOSED</>',
                'open' => '<fg=red>OPEN</>',
                'half_open' => '<fg=yellow>HALF_OPEN</>',
                default => $status['state'],
            };

            $rows[] = [
                $status['service'],
                $stateColor,
                $status['failure_count'],
                $status['success_count'],
                $status['open_timestamp'] ? date('Y-m-d H:i:s', $status['open_timestamp']) : 'N/A',
            ];
        }

        $this->table(
            ['Service', 'State', 'Failures', 'Successes', 'Opened At'],
            $rows
        );

        $this->line('');
        $this->info('Legend:');
        $this->line('  <fg=green>CLOSED</>    - Service is healthy, requests going through');
        $this->line('  <fg=yellow>HALF_OPEN</> - Testing if service recovered');
        $this->line('  <fg=red>OPEN</>      - Service is failing, requests blocked');
    }

    protected function showServiceStatus(string $serviceName): void
    {
        $breaker = new CircuitBreakerService($serviceName);
        $status = $breaker->getStatus();

        $this->info("Circuit Breaker Status: {$serviceName}");
        $this->line('');
        
        $stateColor = match($status['state']) {
            'closed' => 'green',
            'open' => 'red',
            'half_open' => 'yellow',
            default => 'white',
        };

        $this->line("  State: <fg={$stateColor}>" . strtoupper($status['state']) . '</fg>');
        $this->line("  Failure Count: {$status['failure_count']}");
        $this->line("  Success Count: {$status['success_count']}");
        
        if ($status['open_timestamp']) {
            $openedAt = date('Y-m-d H:i:s', $status['open_timestamp']);
            $secondsAgo = time() - $status['open_timestamp'];
            $this->line("  Opened At: {$openedAt} ({$secondsAgo}s ago)");
        } else {
            $this->line("  Opened At: N/A");
        }

        $this->line('');

        if ($status['state'] === 'closed') {
            $this->info('✓ Service is healthy');
        } elseif ($status['state'] === 'open') {
            $this->warn('⚠ Service is down - requests being blocked');
        } else {
            $this->warn('⚡ Service is being tested for recovery');
        }
    }
}
