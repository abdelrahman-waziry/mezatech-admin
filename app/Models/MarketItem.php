<?php

namespace App\Models;

use App\Enums\Prices\PartQuality;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One thing with a market price: a part of a device, in one quality. */
class MarketItem extends Model
{
    /** "Functional device" and "Repaired before" are quote questions, not things a shop sells. */
    private const NOT_FOR_SALE = [0, 1];

    protected $fillable = ['part_id', 'product_id', 'device_name', 'part_name', 'quality'];

    protected $casts = ['quality' => PartQuality::class];

    /**
     * Parts a shop could sell. Linked by part and never by type, because the type
     * labels do not match the part names. Parts without a type never reach a quote.
     *
     * @return Builder<Part>
     */
    public static function sellableParts(): Builder
    {
        return Part::query()->whereNotNull('type')->whereNotIn('type', self::NOT_FOR_SALE)->whereNotNull('product_id');
    }

    /** @return array<int, string> devices that have parts a shop could sell */
    public static function deviceOptions(): array
    {
        return Product::whereIn('id', self::sellableParts()->select('product_id'))->orderBy('name')->pluck('name', 'id')->all();
    }

    /** @return array<int, string> */
    public static function partOptions(?int $productId): array
    {
        $parts = self::sellableParts()->where('product_id', $productId)->orderBy('name')->orderBy('id')->get(['id', 'name', 'type']);
        $repeated = $parts->countBy('name');

        return $parts->mapWithKeys(fn (Part $part): array => [
            $part->id => $repeated[$part->name] > 1 ? "{$part->name} (type {$part->type})" : $part->name,
        ])->all();
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    public function observations(): HasMany
    {
        return $this->hasMany(PriceObservation::class);
    }

    public function listings(): BelongsToMany
    {
        return $this->belongsToMany(SourceListing::class, 'source_listing_items');
    }

    public function label(): string
    {
        return "{$this->device_name}, {$this->part_name}, {$this->quality->getLabel()}";
    }
}
