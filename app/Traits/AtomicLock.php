<?php

namespace App\Traits;

use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

trait AtomicLock
{
    /**
     * Run a process with an atomic lock to prevent race conditions.
     *
     * @param  string  $key  Unique lock key (e.g., 'transaction:user:1')
     * @param  callable  $callback  Function to execute
     * @param  int  $lockTime  Seconds to hold the lock (default 10s)
     * @return mixed
     *
     * @throws ValidationException
     */
    protected function runAtomic(string $key, callable $callback, int $lockTime = 10)
    {
        // Use Laravel's atomic lock (Redis/Memcached/File)
        $lock = Cache::lock($key, $lockTime);

        if (! $lock->get()) {
            // If lock is already held, fail immediately (429 Too Many Requests style)
            // Or return a validation error
            throw ValidationException::withMessages([
                'atomic_lock' => ['Proses sedang berjalan, mohon tunggu sebentar.'],
            ]);
        }

        try {
            return $callback();
        } finally {
            // Always release the lock, even if exception occurs
            $lock->release();
        }
    }
}
