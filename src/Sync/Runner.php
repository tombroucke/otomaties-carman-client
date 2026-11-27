<?php

namespace Otomaties\CarmanClient\Sync;

use Illuminate\Support\Facades\Cache;

/**
 * Runs one sync at a time. A sync requested while another one is running, runs right after it,
 * so a burst of webhooks leads to at most two syncs.
 */
class Runner
{
    private const LOCK = 'carman-client.sync';

    private const PENDING = 'carman-client.sync.pending';

    public function __construct(private Synchronizer $synchronizer) {}

    public function run(): void
    {
        Cache::forever(self::PENDING, true);

        $lock = Cache::lock(self::LOCK, 600);

        if (! $lock->get()) {
            return;
        }

        try {
            while (Cache::pull(self::PENDING)) {
                $this->synchronizer->sync();
            }
        } finally {
            $lock->release();
        }

        // A sync can be requested between the last check and releasing the lock
        if (Cache::has(self::PENDING)) {
            $this->run();
        }
    }
}
