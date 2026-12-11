<?php

namespace Otomaties\CarmanClient\Sync;

use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Runs one sync at a time. Syncs requested while another one is running, are queued and run right after it.
 * A burst of webhooks for the same record leads to at most two syncs of that record.
 */
class Runner
{
    private const LOCK = 'carman-client.sync';

    private const PENDING = 'carman-client.sync.queue';

    private const PENDING_LOCK = 'carman-client.sync.queue-lock';

    /**
     * Set while a sync runs. The lock itself can't be checked without taking it.
     */
    private const RUNNING = 'carman-client.sync.running';

    /**
     * The pending sync of everything, the other pending syncs are records as "{postType}:{id}"
     */
    private const FULL = '*';

    public function __construct(private Synchronizer $synchronizer) {}

    /**
     * Sync everything
     */
    public function run(): void
    {
        $this->request(self::FULL);
    }

    /**
     * Sync one record, e.g. after a webhook reported a change
     */
    public function runRecord(string $postType, int $id): void
    {
        $this->request("{$postType}:{$id}");
    }

    /**
     * Whether a sync is running or waiting to run
     */
    public function isSyncing(): bool
    {
        return Cache::has(self::RUNNING) || Cache::has(self::PENDING);
    }

    private function request(string $sync): void
    {
        $this->addPending($sync);
        $this->runAllPending();
    }

    private function runAllPending(): void
    {
        $lock = Cache::lock(self::LOCK, 600);

        if (! $lock->get()) {
            return;
        }

        Cache::put(self::RUNNING, true, 600);

        try {
            while ($pending = $this->pullPending()) {
                $this->runPending($pending);
            }
        } finally {
            Cache::forget(self::RUNNING);
            $lock->release();
        }

        // A sync can be requested between the last check and releasing the lock
        if (Cache::has(self::PENDING)) {
            $this->runAllPending();
        }
    }

    /**
     * @param  array<int, string>  $pending
     */
    private function runPending(array $pending): void
    {
        if (in_array(self::FULL, $pending, true)) {
            $this->synchronizer->sync();

            return;
        }

        foreach ($pending as $sync) {
            [$postType, $id] = explode(':', $sync);

            try {
                $this->synchronizer->syncRecord($postType, (int) $id);
            } catch (Throwable $e) {
                report($e);

                // Syncing everything leaves nothing out, e.g. when a record failed halfway through
                $this->synchronizer->sync();

                return;
            }
        }
    }

    private function addPending(string $sync): void
    {
        Cache::lock(self::PENDING_LOCK, 10)->block(5, function () use ($sync) {
            Cache::forever(self::PENDING, array_values(array_unique([...Cache::get(self::PENDING, []), $sync])));
        });
    }

    /**
     * @return array<int, string>
     */
    private function pullPending(): array
    {
        return Cache::lock(self::PENDING_LOCK, 10)->block(5, fn () => Cache::pull(self::PENDING, []));
    }
}
