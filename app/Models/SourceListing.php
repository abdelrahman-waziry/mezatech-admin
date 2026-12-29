<?php

namespace App\Models;

use App\Enums\Prices\ListingHint;
use App\Enums\Prices\ListingStatus;
use App\Enums\Prices\PartQuality;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One product on a website. A person decides once which part it is. */
class SourceListing extends Model
{
    protected $guarded = [];

    protected $casts = [
        'devices' => 'array',
        'amount' => 'decimal:2',
        'in_stock' => 'boolean',
        'status' => ListingStatus::class,
        'hint' => ListingHint::class,
        'suggested_part_ids' => 'array',
        'suggested_quality' => PartQuality::class,
        'decided_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];

    /** Worth a person's time. The other pending ones are set aside. */
    public function scopeToMatch(Builder $query): void
    {
        $query->where('status', ListingStatus::PENDING)->whereIn('hint', [ListingHint::PART, ListingHint::UNSURE]);
    }

    public function scopeSetAside(Builder $query): void
    {
        $query->where('status', ListingStatus::PENDING)->whereNotIn('hint', [ListingHint::PART, ListingHint::UNSURE]);
    }

    public function wasRenamed(): bool
    {
        return $this->status === ListingStatus::PENDING && $this->matched_title !== null && $this->matched_title !== $this->title;
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(PriceSource::class, 'price_source_id');
    }

    public function items(): BelongsToMany
    {
        return $this->belongsToMany(MarketItem::class, 'source_listing_items');
    }

    public function observations(): HasMany
    {
        return $this->hasMany(PriceObservation::class);
    }
}
