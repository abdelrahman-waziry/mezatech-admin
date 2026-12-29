<?php

namespace App\Services\Prices;

use App\Enums\Prices\ListingStatus;
use App\Enums\Prices\PartQuality;
use App\Models\MarketItem;
use App\Models\Part;
use App\Models\PriceObservation;
use App\Models\SourceListing;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** What a person decided about a listing. A corrected match also corrects the prices it brought in. */
class ListingDecisions
{
    private const WRONG_MATCH = 'The listing was matched to another part';

    public function __construct(private readonly PartPriceRecorder $recorder, private readonly PriceSyncService $sync) {}

    /**
     * @param  Collection<int, Part>  $parts
     * @return int how many prices were saved now
     */
    public function match(SourceListing $listing, Collection $parts, PartQuality $quality, User $user): int
    {
        if ($parts->isEmpty()) {
            throw new InvalidArgumentException('Choose at least one part.');
        }

        return DB::transaction(function () use ($listing, $parts, $quality, $user): int {
            $listing = SourceListing::lockForUpdate()->findOrFail($listing->id);
            $listing->items()->sync($this->recorder->itemIds($parts, $quality));
            $this->decide($listing, ListingStatus::MATCHED, $user);
            $this->correctPrices($listing, $user);

            return $listing->in_stock ? $this->sync->record($listing->load(['items.part.product', 'source'])) : 0;
        });
    }

    public function ignore(SourceListing $listing, User $user): void
    {
        $this->clear($listing, ListingStatus::IGNORED, $user);
    }

    /** Back to the list, for example after ignoring the wrong one. */
    public function reopen(SourceListing $listing, User $user): void
    {
        $this->clear($listing, ListingStatus::PENDING, $user);
    }

    private function clear(SourceListing $listing, ListingStatus $status, User $user): void
    {
        DB::transaction(function () use ($listing, $status, $user): void {
            $listing = SourceListing::lockForUpdate()->findOrFail($listing->id);
            $listing->items()->detach();
            $this->decide($listing, $status, $user);
            $this->correctPrices($listing, $user);
        });
    }

    private function decide(SourceListing $listing, ListingStatus $status, User $user): void
    {
        $listing->update([
            'status' => $status,
            'matched_title' => $status === ListingStatus::MATCHED ? $listing->title : null,
            'decided_by' => $user->id,
            'decided_at' => now(),
        ]);
    }

    private function correctPrices(SourceListing $listing, User $user): void
    {
        $items = MarketItem::whereHas('listings', fn ($query) => $query->whereKey($listing->id))->pluck('id');

        $listing->observations()->counted()->whereNotIn('market_item_id', $items)->get()
            ->each(fn (PriceObservation $price) => $price->leaveOut($user, self::WRONG_MATCH));
        $listing->observations()->where('excluded_reason', self::WRONG_MATCH)->whereIn('market_item_id', $items)->get()
            ->each(fn (PriceObservation $price) => $price->putBack());
    }
}
