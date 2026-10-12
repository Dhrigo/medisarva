<?php

namespace App\Services;

use App\Models\Module\Master\Data\Gudang\Daftar_Barang;
use App\Models\Settings\Web_Setting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

/**
 * Daftar Obat/Barang Synchronization Service
 *
 * This service handles master-slave synchronization for daftar barang data across multiple clinics.
 *
 * Architecture:
 * - Master Clinic: Writes data to Redis with key "daftar_obat:master:*"
 * - Slave Clinics: Read data from Redis key "daftar_obat:master:*"
 * - Each slave tracks its own sync progress using clinic-specific keys
 *
 * Redis Keys:
 * - daftar_obat:master:records - Hash of all daftar barang records (written by master, read by slaves)
 * - daftar_obat:master:actions - List of recent actions/changes (written by master, read by slaves)
 * - daftar_obat:{clinic_code}:last_applied_timestamp - Each slave's last sync timestamp
 *
 * Workflow:
 * 1. Master: syncAllToRedis() -> writes all data to Redis
 * 2. Slave: applyActionsFromRedis() -> reads and applies data from Redis
 * 3. Each slave tracks which actions it has already applied to avoid duplicates
 */
class DaftarObatSyncService
{
    protected $redis;

    protected $webSetting;

    public function __construct()
    {
        // Use default Redis connection
        $this->redis = Redis::connection('default');
        $this->webSetting = Web_Setting::first();

        // Log Redis connection info
        try {
            $ping = $this->redis->ping();

        } catch (\Exception $e) {
            Log::error('Redis connection failed', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Check if this instance is master
     */
    public function isMaster(): bool
    {
        return $this->webSetting && $this->webSetting->is_gudangutama_active == 1;
    }

    /**
     * Get the clinic code for synchronization
     */
    public function getClinicCode(): string
    {
        return $this->webSetting->kode_klinik ?? 'default';
    }

    /**
     * Generate Redis key for daftar obat data
     * Master writes to 'master' key, slaves read from 'master' key
     */
    protected function getRedisKey(string $action = 'data'): string
    {
        // Use 'master' as the key prefix for all instances
        // This allows slaves to read data written by master
        return "daftar_obat:master:{$action}";
    }

    /**
     * Get Redis key specific to this clinic (for tracking purposes)
     */
    protected function getClinicSpecificKey(string $action = 'data'): string
    {
        $clinicCode = $this->getClinicCode();

        return "daftar_obat:{$clinicCode}:{$action}";
    }

    /**
     * Sync data to Redis (Master only)
     */
    public function syncToRedis(Daftar_Barang $obat, string $action = 'create'): void
    {
        if (!$this->isMaster()) {

            return;
        }

        try {
            $clinicCode = $this->getClinicCode();
            $data = [
                'id' => $obat->id,
                'kode' => $obat->kode,
                'nama' => $obat->nama,
                'jenis_barang' => $obat->jenis_barang,
                'nama_dagang' => $obat->nama_dagang,
                'deskripsi' => $obat->deskripsi,
                'jenis_inventaris' => $obat->jenis_inventaris,
                'satuan' => $obat->satuan,
                'jenis_formularium' => $obat->jenis_formularium,
                'kfa_kode' => $obat->kfa_kode,
                'nama_industri' => $obat->nama_industri,
                'merek' => $obat->merek,
                'satuan_kecil' => $obat->satuan_kecil,
                'nilai_satuan_kecil' => $obat->nilai_satuan_kecil,
                'satuan_sedang' => $obat->satuan_sedang,
                'nilai_satuan_sedang' => $obat->nilai_satuan_sedang,
                'satuan_besar' => $obat->satuan_besar,
                'nilai_satuan_besar' => $obat->nilai_satuan_besar,
                'penyimpanan' => $obat->penyimpanan,
                'barcode' => $obat->barcode,
                'gudang_kategori' => $obat->gudang_kategori,
                'jenis_obat' => $obat->jenis_obat,
                'jenis_generik' => $obat->jenis_generik,
                'bentuk_obat' => $obat->bentuk_obat,
                'created_at' => $obat->created_at?->toISOString(),
                'updated_at' => $obat->updated_at?->toISOString(),
                'action' => $action,
                'clinic_code' => $clinicCode,
                'timestamp' => now()->toISOString(),
            ];

            $recordsKey = $this->getRedisKey('records');
            $actionsKey = $this->getRedisKey('actions');

            // Store individual record
            $hsetResult = $this->redis->hset($recordsKey, $obat->id, json_encode($data));

            // Add to action log
            $lpushResult = $this->redis->lpush($actionsKey, json_encode($data));

            // Keep only last 1000 actions
            $this->redis->ltrim($actionsKey, 0, 999);

            // Verify data was written
            $recordExists = $this->redis->hexists($recordsKey, $obat->id);
            


        } catch (\Exception $e) {
            Log::error('Failed to sync to Redis', [
                'obat_id' => $obat->id,
                'action' => $action,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Get all data from Redis (Non-master only)
     */
    public function getFromRedis(): array
    {
        if ($this->isMaster()) {

            return [];
        }

        try {
            $records = $this->redis->hgetall($this->getRedisKey('records'));
            $data = [];

            foreach ($records as $id => $recordJson) {
                $record = json_decode($recordJson, true);
                if ($record) {
                    $data[] = $record;
                }
            }


            return $data;

        } catch (\Exception $e) {
            Log::error('Failed to fetch from Redis', ['error' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * Get recent actions from Redis (Non-master only)
     */
    public function getRecentActions(int $limit = 100): array
    {
        if ($this->isMaster()) {
            return [];
        }

        try {
            $actions = $this->redis->lrange($this->getRedisKey('actions'), 0, $limit - 1);
            $data = [];

            foreach ($actions as $actionJson) {
                $action = json_decode($actionJson, true);
                if ($action) {
                    $data[] = $action;
                }
            }

            return $data;

        } catch (\Exception $e) {
            Log::error('Failed to fetch actions from Redis', ['error' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * Apply actions from Redis to local database (Non-master only)
     */
    public function applyActionsFromRedis(): int
    {
        if ($this->isMaster()) {

            return 0;
        }

        $appliedCount = 0;
        $actions = $this->getRecentActions(1000);
        

        
        // Get the last applied timestamp to avoid processing old actions
        $lastAppliedTimestamp = $this->getLastAppliedTimestamp();
        $newActions = [];
        


        foreach ($actions as $action) {
            $actionTimestamp = $action['timestamp'] ?? null;

            // Only process actions newer than the last applied timestamp
            if (! $lastAppliedTimestamp || ! $actionTimestamp ||
                strtotime($actionTimestamp) > strtotime($lastAppliedTimestamp)) {
                $newActions[] = $action;
            }
        }

        foreach ($newActions as $action) {
            try {
                switch ($action['action']) {
                    case 'create':
                    case 'update':
                        $this->createOrUpdateFromRedis($action);
                        $appliedCount++;
                        break;
                    case 'delete':
                        $this->deleteFromRedis($action);
                        $appliedCount++;
                        break;
                }
            } catch (\Exception $e) {
                Log::error('Failed to apply action from Redis', [
                    'action' => $action,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Update the last applied timestamp
        if ($appliedCount > 0) {
            $this->setLastAppliedTimestamp(now()->toISOString());
        }


        return $appliedCount;
    }

    /**
     * Get the last applied timestamp from Redis
     * Use clinic-specific key so each slave tracks its own progress
     */
    protected function getLastAppliedTimestamp(): ?string
    {
        try {
            return $this->redis->get($this->getClinicSpecificKey('last_applied_timestamp'));
        } catch (\Exception $e) {
            Log::error('Failed to get last applied timestamp', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Set the last applied timestamp in Redis
     * Use clinic-specific key so each slave tracks its own progress
     */
    protected function setLastAppliedTimestamp(string $timestamp): void
    {
        try {
            $this->redis->set($this->getClinicSpecificKey('last_applied_timestamp'), $timestamp);
        } catch (\Exception $e) {
            Log::error('Failed to set last applied timestamp', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Create or update record from Redis data
     * Uses 'kode' as unique identifier since it has unique constraint in database
     */
    protected function createOrUpdateFromRedis(array $data): void
    {
        $obat = Daftar_Barang::updateOrCreate(
            ['kode' => $data['kode']], // Use kode as unique identifier
            [
                'nama' => $data['nama'],
                'jenis_barang' => $data['jenis_barang'],
                'nama_dagang' => $data['nama_dagang'],
                'deskripsi' => $data['deskripsi'],
                'jenis_inventaris' => $data['jenis_inventaris'],
                'satuan' => $data['satuan'],
                'jenis_formularium' => $data['jenis_formularium'],
                'kfa_kode' => $data['kfa_kode'],
                'nama_industri' => $data['nama_industri'],
                'merek' => $data['merek'],
                'satuan_kecil' => $data['satuan_kecil'],
                'nilai_satuan_kecil' => $data['nilai_satuan_kecil'],
                'satuan_sedang' => $data['satuan_sedang'],
                'nilai_satuan_sedang' => $data['nilai_satuan_sedang'],
                'satuan_besar' => $data['satuan_besar'],
                'nilai_satuan_besar' => $data['nilai_satuan_besar'],
                'penyimpanan' => $data['penyimpanan'],
                'barcode' => $data['barcode'],
                'gudang_kategori' => $data['gudang_kategori'],
                'jenis_obat' => $data['jenis_obat'],
                'jenis_generik' => $data['jenis_generik'],
                'bentuk_obat' => $data['bentuk_obat'],
                'created_at' => $data['created_at'] ? \Carbon\Carbon::parse($data['created_at']) : now(),
                'updated_at' => $data['updated_at'] ? \Carbon\Carbon::parse($data['updated_at']) : now(),
            ]
        );
        

    }

    /**
     * Delete record from Redis data
     * Uses 'kode' as identifier since IDs may differ between master and slave
     */
    protected function deleteFromRedis(array $data): void
    {
        $deleted = Daftar_Barang::where('kode', $data['kode'])->delete();
        

    }

    /**
     * Clear only actions log (for fresh sync without losing records)
     */
    public function clearActionsLog(): void
    {
        try {
            if ($this->isMaster()) {
                // Only clear actions log, keep records intact
                $this->redis->del($this->getRedisKey('actions'));

            }
        } catch (\Exception $e) {
            Log::error('Failed to clear actions log', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Clear Redis data completely (for "Clear" button)
     * Master: clears global data (master key)
     * Slave: clears only its own tracking data
     */
    public function clearRedisData(): void
    {
        try {
            if ($this->isMaster()) {
                // Master clears global data completely
                $this->redis->del($this->getRedisKey('records'));
                $this->redis->del($this->getRedisKey('actions'));

            }

            // Clear clinic-specific tracking data
            $this->redis->del($this->getClinicSpecificKey('last_applied_timestamp'));

        } catch (\Exception $e) {
            Log::error('Failed to clear Redis data', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Force Redis to flush/persist data immediately
     */
    public function flushRedis(): void
    {
        try {
            // BGSAVE will save the dataset in background
            // This ensures data is persisted to disk
            $this->redis->bgsave();
        } catch (\Exception $e) {
            // If BGSAVE fails, just log it but don't throw error

        }
    }

    /**
     * Get sync status
     */
    public function getSyncStatus(): array
    {
        $isMaster = $this->isMaster();
        $clinicCode = $this->getClinicCode();

        $status = [
            'is_master' => $isMaster,
            'clinic_code' => $clinicCode,
            'redis_connected' => false,
            'records_count' => 0,
            'actions_count' => 0,
        ];

        try {
            $status['redis_connected'] = $this->redis->ping() === 'PONG';

            if ($status['redis_connected']) {
                $recordsKey = $this->getRedisKey('records');
                $actionsKey = $this->getRedisKey('actions');

                $status['records_count'] = $this->redis->hlen($recordsKey);
                $status['actions_count'] = $this->redis->llen($actionsKey);

                // Log for debugging

            }
        } catch (\Exception $e) {
            Log::error('Failed to get sync status', ['error' => $e->getMessage()]);
        }

        return $status;
    }
}
