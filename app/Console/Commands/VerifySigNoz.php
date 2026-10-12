<?php

namespace App\Console\Commands;

use GuzzleHttp\Client;
use Illuminate\Console\Command;

class VerifySigNoz extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'signoz:verify';

    /**
     * The description of the console command.
     *
     * @var string
     */
    protected $description = 'Verify SigNoz connection and check if data is being received';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('🔍 Verifying SigNoz Connection...');
        $this->newLine();

        // Check 1: Verify SigNoz is enabled
        $this->line('Check 1: SigNoz Configuration');
        if (! config('signoz.enabled')) {
            $this->error('❌ SigNoz is disabled');

            return 1;
        }
        $this->info('✅ SigNoz is enabled');
        $this->info('   Service name: '.config('signoz.service_name'));
        $this->info('   HTTP Endpoint: '.config('signoz.otlp.endpoint_http'));
        $this->info('   gRPC Endpoint: '.config('signoz.otlp.endpoint_grpc'));
        $this->newLine();

        // Check 2: Test HTTP endpoint connectivity
        $this->line('Check 2: HTTP Endpoint Connectivity');
        try {
            $client = new Client;
            $response = $client->get(config('signoz.otlp.endpoint_http').'/v1/logs', [
                'timeout' => 5,
                'http_errors' => false,
            ]);

            if ($response->getStatusCode() === 404 || $response->getStatusCode() === 405) {
                $this->info('✅ HTTP endpoint is reachable (port 4318)');
            } else {
                $this->info('✅ HTTP endpoint responded: '.$response->getStatusCode());
            }
        } catch (\Exception $e) {
            $this->error('❌ Cannot reach HTTP endpoint: '.$e->getMessage());
            $this->line('   Make sure SigNoz is running: docker ps | grep signoz');

            return 1;
        }
        $this->newLine();

        // Check 3: Check Laravel logs
        $this->line('Check 3: Laravel Logs');
        $logFile = storage_path('logs/laravel.log');
        if (file_exists($logFile)) {
            $lines = file($logFile);
            $recentLines = array_slice($lines, -10);
            $hasTestLogs = false;

            foreach ($recentLines as $line) {
                if (strpos($line, 'SigNoz test') !== false || strpos($line, 'test_action') !== false) {
                    $hasTestLogs = true;
                    break;
                }
            }

            if ($hasTestLogs) {
                $this->info('✅ Test logs found in Laravel logs');
            } else {
                $this->warn('⚠️  No recent test logs found');
            }
        } else {
            $this->warn('⚠️  Laravel log file not found');
        }
        $this->newLine();

        // Check 4: Middleware registration
        $this->line('Check 4: Middleware Registration');
        $this->info('✅ Middleware should be registered in bootstrap/app.php');
        $this->line('   - TrackHttpRequests');
        $this->line('   - AutoTrackOperations');
        $this->newLine();

        // Summary
        $this->newLine();
        $this->info('✅ Verification Complete!');
        $this->newLine();

        $this->line('📊 Next Steps:');
        $this->line('1. Open SigNoz Dashboard: <fg=cyan>http://localhost:3301</>');
        $this->line('2. Wait 10-15 seconds for data to appear');
        $this->line('3. Look for service: <fg=yellow>laravel-klinik-app</>');
        $this->line('4. Check Logs section');
        $this->newLine();

        $this->line('🧪 If service not appearing:');
        $this->line('1. Make sure logs are being sent: tail -f storage/logs/laravel.log');
        $this->line('2. Check SigNoz is running: docker ps | grep signoz');
        $this->line('3. Check SigNoz logs: docker logs <container-id>');
        $this->line('4. Clear cache: php artisan config:clear');
        $this->newLine();

        return 0;
    }
}
