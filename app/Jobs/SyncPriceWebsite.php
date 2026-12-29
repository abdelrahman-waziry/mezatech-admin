<?php

namespace App\Jobs;

use App\Enums\Prices\SyncStatus;
use App\Models\PriceSyncRun;
use App\Services\Prices\PriceSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Reads the next few pages of a website, then queues itself for the rest. */
class SyncPriceWebsite implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Below DB_QUEUE_RETRY_AFTER (90 by default), so one run is never read twice at once. */
    public int $timeout = 60;

    public function __construct(public readonly int $runId)
    {
        $this->onQueue('prices');
    }

    public function handle(PriceSyncService $service): void
    {
        $run = PriceSyncRun::with('source')->find($this->runId);

        if ($run !== null && $service->work($run)) {
            self::dispatch($this->runId)->delay((int) ceil(config('prices.seconds_between_requests')));
        }
    }

    public function failed(): void
    {
        PriceSyncRun::find($this->runId)?->end(SyncStatus::FAILED, 'The sync stopped because of an error in the hub.');
    }
}
