<?php

namespace App\Services\Prices;

use App\Enums\Prices\ListingStatus;
use App\Enums\Prices\PriceKind;
use App\Enums\Prices\SyncStatus;
use App\Exceptions\Prices\PriceSyncException;
use App\Jobs\SyncPriceWebsite;
use App\Models\PriceObservation;
use App\Models\PriceSource;
use App\Models\PriceSyncRun;
use App\Models\SourceListing;
use App\Models\User;
use App\Services\Prices\Websites\ListedProduct;
use App\Services\Prices\Websites\PriceWebsite;
use Illuminate\Support\Facades\DB;

/** Reads a website in short jobs. Prices are saved only when the whole run looks healthy. */
class PriceSyncService
{
    private const UNREADABLE_IN_A_ROW = 10;

    private const UNREADABLE_SHARE = 0.2;

    /** Finding less than this share of the last run means the website has probably changed. */
    private const LEAST_SHARE = 0.5;

    public function __construct(private readonly ListingMatcher $matcher, private readonly PartPriceRecorder $recorder) {}

    public function start(PriceSource $source, ?User $user = null): PriceSyncRun
    {
        $run = DB::transaction(function () use ($source, $user): PriceSyncRun {
            $source = PriceSource::lockForUpdate()->findOrFail($source->id);
            if (! $source->isSyncable()) {
                throw new PriceSyncException('Record that the website\'s terms were checked, and keep the source in use, before syncing.');
            }
            foreach (PriceSyncRun::where('price_source_id', $source->id)->where('status', SyncStatus::RUNNING)->get() as $running) {
                if ($running->isAlive()) {
                    throw new PriceSyncException('A sync is already running for this website.');
                }
                $running->end(SyncStatus::FAILED, 'The sync stopped without finishing.');
            }

            return PriceSyncRun::create(['price_source_id' => $source->id, 'started_by' => $user?->id, 'status' => SyncStatus::RUNNING]);
        });
        SyncPriceWebsite::dispatch($run->id)->afterCommit();

        return $run;
    }

    /** @return bool whether there is more to read */
    public function work(PriceSyncRun $run): bool
    {
        if ($run->status !== SyncStatus::RUNNING) {
            return false;
        }

        try {
            if (! $run->source->isSyncable()) {
                throw new PriceSyncException('The source was switched off.');
            }
            $website = PriceWebsite::for($run->source->website);
            $deadline = microtime(true) + config('prices.seconds_per_job');

            if ($run->pages === null) {
                $pages = array_slice($website->pages(), 0, config('prices.max_pages'));
                $run->update(['pages' => $pages, 'pages_total' => count($pages)]);
            }

            while ($run->position < $run->pages_total) {
                if (microtime(true) >= $deadline) {
                    return true;
                }
                $this->read($run, $website);
                // Someone may have pressed Stop.
                if (PriceSyncRun::whereKey($run->id)->value('status') !== SyncStatus::RUNNING) {
                    return false;
                }
            }
            $this->finish($run);
        } catch (PriceSyncException $exception) {
            $run->end(SyncStatus::FAILED, $exception->getMessage());
        }

        return false;
    }

    private function read(PriceSyncRun $run, PriceWebsite $website): void
    {
        $product = $website->product($run->pages[$run->position]);
        if ($product?->amount !== null) {
            $this->remember($run, $product);
        }

        $run->update([
            'position' => $run->position + 1,
            'products_found' => $run->products_found + ($product !== null ? 1 : 0),
            'pages_unreadable' => $run->pages_unreadable + ($product === null ? 1 : 0),
            'unreadable_in_a_row' => $product === null ? $run->unreadable_in_a_row + 1 : 0,
        ]);
        if ($run->unreadable_in_a_row >= self::UNREADABLE_IN_A_ROW) {
            throw new PriceSyncException(self::UNREADABLE_IN_A_ROW.' pages in a row could not be read. The website may be down or may have changed.');
        }
    }

    private function remember(PriceSyncRun $run, ListedProduct $product): void
    {
        $listing = SourceListing::firstOrNew(['price_source_id' => $run->price_source_id, 'external_id' => $product->externalId]);
        $listing->fill([
            'url' => $product->url, 'title' => $product->title, 'devices' => $product->devices, 'amount' => $product->amount,
            'currency' => $product->currency, 'in_stock' => $product->inStock, 'last_run_id' => $run->id, 'last_seen_at' => now(),
        ]);

        // The shop may have put another product on the same page, so a person looks again.
        if ($listing->status === null || ($listing->status === ListingStatus::MATCHED && $listing->matched_title !== $product->title)) {
            $listing->status = ListingStatus::PENDING;
        }
        if ($listing->status === ListingStatus::PENDING) {
            $listing->fill($this->matcher->suggest($product->title, $product->devices));
        }
        $listing->save();
    }

    private function finish(PriceSyncRun $run): void
    {
        if ($run->pages_unreadable > $run->pages_total * self::UNREADABLE_SHARE) {
            throw new PriceSyncException("{$run->pages_unreadable} of {$run->pages_total} pages could not be read, so no prices were saved.");
        }
        $before = PriceSyncRun::where('price_source_id', $run->price_source_id)->where('status', SyncStatus::SUCCEEDED)->latest('id')->value('products_found');
        if ($before !== null && $run->products_found < $before * self::LEAST_SHARE) {
            throw new PriceSyncException("Only {$run->products_found} products were found, and {$before} the time before, so no prices were saved.");
        }

        DB::transaction(function () use ($run): void {
            $saved = 0;
            SourceListing::where('last_run_id', $run->id)->where('status', ListingStatus::MATCHED)->where('in_stock', true)
                ->with(['items.part.product', 'source'])->chunkById(200, function ($listings) use (&$saved): void {
                    foreach ($listings as $listing) {
                        $saved += $this->record($listing);
                    }
                });
            $run->update(['prices_saved' => $saved]);
            $run->end(SyncStatus::SUCCEEDED);
        });
    }

    /** Saves the price of a matched listing for the day it was seen. */
    public function record(SourceListing $listing): int
    {
        // The part may have been deleted from the catalogue since.
        $rows = $listing->items->filter(fn ($item): bool => $item->part?->product !== null)->map(fn ($item): array => [
            'part' => $item->part, 'quality' => $item->quality, 'amount' => (float) $listing->amount, 'note' => null, 'listing' => $listing->id,
        ])->values()->all();

        return $rows === [] ? 0 : $this->recorder->recordMany(
            $rows, $listing->source, PriceKind::LISTED, $listing->last_seen_at->copy()->setTimezone(PriceObservation::TIMEZONE), null,
        );
    }
}
