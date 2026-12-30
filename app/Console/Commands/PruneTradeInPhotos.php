<?php

namespace App\Console\Commands;

use App\Models\TradeInPhoto;
use Illuminate\Console\Command;

class PruneTradeInPhotos extends Command
{
    public const KEEP_DAYS = 90;

    protected $signature = 'trade-in:prune-photos';

    protected $description = 'Delete customer photos of requests that have not changed for 90 days';

    public function handle(): int
    {
        $count = 0;
        TradeInPhoto::query()
            ->whereRelation('request', 'updated_at', '<', now()->subDays(self::KEEP_DAYS))
            ->eachById(function (TradeInPhoto $photo) use (&$count): void {
                // One at a time, so each file goes with its row.
                $photo->delete();
                $count++;
            });
        $this->info("Deleted {$count} photos.");

        return self::SUCCESS;
    }
}
