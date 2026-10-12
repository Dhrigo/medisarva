<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class SetupSigNoz extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'signoz:setup {--force : Force setup even if already configured}';

    /**
     * The description of the console command.
     *
     * @var string
     */
    protected $description = 'Setup SigNoz monitoring for the application';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('🚀 Setting up SigNoz Monitoring...');
        $this->newLine();

        // Check if already setup
        if (! $this->option('force') && $this->isAlreadySetup()) {
            $this->warn('⚠️  SigNoz appears to be already setup.');
            if (! $this->confirm('Do you want to continue anyway?')) {
                $this->info('Setup cancelled.');

                return 0;
            }
        }

        // Step 1: Check bootstrap/providers.php
        $this->line('Step 1: Checking bootstrap/providers.php...');
        if ($this->registerServiceProvider()) {
            $this->info('✅ Service provider registered');
        } else {
            $this->warn('⚠️  Service provider already registered or could not register');
        }

        // Step 2: Check bootstrap/app.php
        $this->line('Step 2: Checking bootstrap/app.php...');
        if ($this->registerMiddleware()) {
            $this->info('✅ Middleware registered');
        } else {
            $this->warn('⚠️  Middleware already registered or could not register');
        }

        // Step 3: Check .env
        $this->line('Step 3: Checking .env configuration...');
        $this->checkEnvConfiguration();

        // Step 4: Clear cache
        $this->line('Step 4: Clearing cache...');
        $this->call('config:clear');
        $this->call('cache:clear');
        $this->info('✅ Cache cleared');

        // Step 5: Verify setup
        $this->line('Step 5: Verifying setup...');
        $this->verifySetup();

        $this->newLine();
        $this->info('✅ SigNoz setup complete!');
        $this->newLine();

        $this->printNextSteps();

        return 0;
    }

    /**
     * Check if SigNoz is already setup
     */
    private function isAlreadySetup(): bool
    {
        $providersPath = base_path('bootstrap/providers.php');
        $appPath = base_path('bootstrap/app.php');

        $providersContent = File::get($providersPath);
        $appContent = File::get($appPath);

        $providerRegistered = str_contains($providersContent, 'SigNozServiceProvider');
        $middlewareRegistered = str_contains($appContent, 'TrackHttpRequests');

        return $providerRegistered && $middlewareRegistered;
    }

    /**
     * Register service provider in bootstrap/providers.php
     */
    private function registerServiceProvider(): bool
    {
        $providersPath = base_path('bootstrap/providers.php');
        $content = File::get($providersPath);

        // Check if already registered
        if (str_contains($content, 'SigNozServiceProvider')) {
            return false;
        }

        // Find the return array and add the provider
        $pattern = '/return \[([\s\S]*?)\];/';
        $replacement = 'return [
    \App\Providers\SigNozServiceProvider::class,
    $1
];';

        $newContent = preg_replace($pattern, $replacement, $content, 1);

        if ($newContent === $content) {
            return false;
        }

        File::put($providersPath, $newContent);

        return true;
    }

    /**
     * Register middleware in bootstrap/app.php
     */
    private function registerMiddleware(): bool
    {
        $appPath = base_path('bootstrap/app.php');
        $content = File::get($appPath);

        // Check if already registered
        if (str_contains($content, 'TrackHttpRequests')) {
            return false;
        }

        // Find the middleware web append and add the middleware
        $pattern = '/\$middleware->web\(append: \[([\s\S]*?)\]\);/';
        $replacement = '$middleware->web(append: [
            \App\Http\Middleware\TrackHttpRequests::class,
            $1
        ]);';

        $newContent = preg_replace($pattern, $replacement, $content, 1);

        if ($newContent === $content) {
            return false;
        }

        File::put($appPath, $newContent);

        return true;
    }

    /**
     * Check and display .env configuration
     */
    private function checkEnvConfiguration(): void
    {
        $envPath = base_path('.env');

        if (! File::exists($envPath)) {
            $this->warn('⚠️  .env file not found. Creating from .env.example...');
            if (File::exists(base_path('.env.example'))) {
                File::copy(base_path('.env.example'), $envPath);
                $this->info('✅ .env created from .env.example');
            }
        }

        // Check required variables
        $requiredVars = [
            'SIGNOZ_ENABLED' => 'true',
            'OTEL_SERVICE_NAME' => 'laravel-klinik-app',
            'OTEL_EXPORTER_OTLP_ENDPOINT' => 'http://localhost:4318',
        ];

        $envContent = File::get($envPath);
        $allSet = true;

        foreach ($requiredVars as $var => $defaultValue) {
            if (str_contains($envContent, $var)) {
                $this->info("✅ {$var} is set");
            } else {
                $this->warn("⚠️  {$var} not found. Adding with default value...");
                File::append($envPath, "\n{$var}={$defaultValue}\n");
                $allSet = false;
            }
        }

        if (! $allSet) {
            $this->info('✅ Missing variables added to .env');
        }
    }

    /**
     * Verify the setup
     */
    private function verifySetup(): void
    {
        $providersPath = base_path('bootstrap/providers.php');
        $appPath = base_path('bootstrap/app.php');
        $envPath = base_path('.env');

        $providersContent = File::get($providersPath);
        $appContent = File::get($appPath);
        $envContent = File::get($envPath);

        $checks = [
            'Service Provider registered' => str_contains($providersContent, 'SigNozServiceProvider'),
            'Middleware registered' => str_contains($appContent, 'TrackHttpRequests'),
            'SIGNOZ_ENABLED in .env' => str_contains($envContent, 'SIGNOZ_ENABLED'),
            'OTEL_SERVICE_NAME in .env' => str_contains($envContent, 'OTEL_SERVICE_NAME'),
            'OTEL_EXPORTER_OTLP_ENDPOINT in .env' => str_contains($envContent, 'OTEL_EXPORTER_OTLP_ENDPOINT'),
        ];

        foreach ($checks as $check => $passed) {
            if ($passed) {
                $this->info("✅ {$check}");
            } else {
                $this->error("❌ {$check}");
            }
        }
    }

    /**
     * Print next steps
     */
    private function printNextSteps(): void
    {
        $this->line('📋 Next Steps:');
        $this->newLine();

        $this->line('1. <fg=cyan>Verify .env configuration:</fg=cyan>');
        $this->line('   - SIGNOZ_ENABLED=true (for production)');
        $this->line('   - SIGNOZ_ENABLED=false (for local development with Telescope)');
        $this->line('   - OTEL_EXPORTER_OTLP_ENDPOINT=http://localhost:4318');
        $this->newLine();

        $this->line('2. <fg=cyan>Make sure SigNoz is running:</fg=cyan>');
        $this->line('   docker ps | grep signoz');
        $this->newLine();

        $this->line('3. <fg=cyan>Start using SigNoz:</fg=cyan>');
        $this->line('   Log::info("Event", ["data" => $value]);');
        $this->line('   track_patient_event("created", $patient->id, ["age" => $age]);');
        $this->line('   track_metric("active_patients", 150);');
        $this->newLine();

        $this->line('4. <fg=cyan>View data in SigNoz dashboard:</fg=cyan>');
        $this->line('   http://localhost:3301');
        $this->newLine();

        $this->line('📚 Documentation:');
        $this->line('   - SIGNOZ_README.md');
        $this->line('   - docs/SIGNOZ_QUICK_START.md');
        $this->line('   - docs/SIGNOZ_SETUP.md');
        $this->line('   - docs/SIGNOZ_USAGE_EXAMPLES.md');
        $this->line('   - docs/SIGNOZ_DEVELOPER_GUIDE.md');
    }
}
