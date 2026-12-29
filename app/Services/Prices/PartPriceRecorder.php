<?php

namespace App\Services\Prices;

use App\Enums\Prices\PartQuality;
use App\Enums\Prices\PriceKind;
use App\Models\MarketItem;
use App\Models\Part;
use App\Models\PriceObservation;
use App\Models\PriceSource;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** The only place that saves collected prices. It never touches a live price. */
class PartPriceRecorder
{
    private const CHUNK = 500;

    /** @return array{0: PriceObservation, 1: bool} the price, and whether it is new */
    public function record(
        Part $part, PartQuality $quality, float $amount, PriceSource $source, PriceKind $kind,
        CarbonInterface $date, User $user, ?string $receipt = null, ?string $note = null,
    ): array {
        $rows = [['part' => $part, 'quality' => $quality, 'amount' => $amount, 'note' => $note]];
        $saved = $this->recordMany($rows, $source, $kind, $date, $user, $receipt);
        $item = MarketItem::where('part_id', $part->id)->where('quality', $quality)->sole();
        $price = PriceObservation::where('fingerprint', $this->fingerprint($item->id, $source, $amount, $kind, $date))->sole();

        return [$price, $saved === 1];
    }

    /**
     * Saves all rows or none. Prices that were saved before are skipped.
     *
     * @param  list<array{part: Part, quality: PartQuality, amount: float, note: ?string, listing?: int}>  $rows
     * @return int how many were new
     */
    public function recordMany(
        array $rows, PriceSource $source, PriceKind $kind, CarbonInterface $date, ?User $user,
        ?string $receipt = null, ?string $uploadId = null,
    ): int {
        foreach ($rows as $row) {
            if ($row['amount'] <= 0) {
                throw new InvalidArgumentException('A price must be more than zero.');
            }
        }

        return DB::transaction(function () use ($rows, $source, $kind, $date, $user, $receipt, $uploadId): int {
            $items = $this->items($rows);
            $now = now();
            $prices = array_map(function (array $row) use ($items, $source, $kind, $date, $user, $receipt, $uploadId, $now): array {
                $itemId = $items[$row['part']->id.'|'.$row['quality']->value];

                return [
                    'market_item_id' => $itemId,
                    'price_source_id' => $source->id,
                    'amount' => number_format($row['amount'], 2, '.', ''),
                    'currency' => $source->currency,
                    'kind' => $kind->value,
                    'observed_on' => $date->toDateString(),
                    'entered_by' => $user?->id,
                    'receipt_path' => $receipt,
                    'note' => $row['note'],
                    'upload_id' => $uploadId,
                    'source_listing_id' => $row['listing'] ?? null,
                    'fingerprint' => $this->fingerprint($itemId, $source, $row['amount'], $kind, $date),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }, $rows);

            return array_sum(array_map(
                fn (array $chunk): int => PriceObservation::query()->toBase()->insertOrIgnore($chunk),
                array_chunk($prices, self::CHUNK),
            ));
        });
    }

    /**
     * @param  Collection<int, Part>  $parts
     * @return list<int>
     */
    public function itemIds(Collection $parts, PartQuality $quality): array
    {
        $rows = $parts->map(fn (Part $part): array => ['part' => $part, 'quality' => $quality])->values()->all();
        $items = $this->items($rows);

        return array_map(fn (array $row): int => $items[$row['part']->id.'|'.$quality->value], $rows);
    }

    /**
     * @param  list<array{part: Part, quality: PartQuality}>  $rows
     * @return array<string, int> market item ids by "part|quality"
     */
    private function items(array $rows): array
    {
        $now = now();
        $ids = [];
        foreach (array_chunk($rows, self::CHUNK) as $chunk) {
            MarketItem::query()->toBase()->insertOrIgnore(array_map(fn (array $row): array => [
                'part_id' => $row['part']->id,
                'product_id' => $row['part']->product_id,
                'device_name' => $row['part']->product->name,
                'part_name' => $row['part']->name,
                'quality' => $row['quality']->value,
                'created_at' => $now,
                'updated_at' => $now,
            ], $chunk));
            foreach (MarketItem::whereIn('part_id', array_map(fn (array $row): int => $row['part']->id, $chunk))->get() as $item) {
                $ids[$item->part_id.'|'.$item->quality->value] = $item->id;
            }
        }

        return $ids;
    }

    private function fingerprint(int $itemId, PriceSource $source, float $amount, PriceKind $kind, CarbonInterface $date): string
    {
        return hash('sha256', implode('|', [
            $itemId, $source->id, number_format($amount, 2, '.', ''), $source->currency, $kind->value, $date->toDateString(),
        ]));
    }
}
