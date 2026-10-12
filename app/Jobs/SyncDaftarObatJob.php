<?php

namespace App\Jobs;

use App\Services\DaftarObatSyncService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncDaftarObatJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            $syncService = new DaftarObatSyncService;

            if (! $syncService->isMaster()) {
                // Non-master: apply actions from Redis
                $syncService->applyActionsFromRedis();
            }
            // Master: no action needed, data is already synced to Redis on CRUD operations
        } catch (\Exception $e) {
            Log::error('Background sync failed', ['error' => $e->getMessage()]);
            throw $e;
        }
    }
}
