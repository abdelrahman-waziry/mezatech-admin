<?php

namespace App\Console\Commands;

use App\Exceptions\Prices\PriceSyncException;
use App\Models\PriceSource;
use App\Services\Prices\PriceSyncService;
use Illuminate\Console\Command;

class SyncPrices extends Command
{
    protected $signature = 'prices:sync';

    protected $description = 'Queue a sync for every website that syncs weekly';

    public function handle(PriceSyncService $service): int
    {
        foreach (PriceSource::active()->where('sync_weekly', true)->get() as $source) {
            try {
                $service->start($source);
                $this->info("{$source->name}: queued.");
            } catch (PriceSyncException $exception) {
                $this->warn("{$source->name}: {$exception->getMessage()}");
            }
        }

        return self::SUCCESS;
    }
}
