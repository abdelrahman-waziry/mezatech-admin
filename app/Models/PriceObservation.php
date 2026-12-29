<?php

namespace App\Models;

use App\Enums\Prices\PriceKind;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** One price seen once. The price itself never changes: a wrong one is left out, and stays visible. */
class PriceObservation extends Model
{
    public const TIMEZONE = 'Africa/Cairo';

    /** Written by PartPriceRecorder only. */
    protected $guarded = ['*'];

    protected $casts = [
        'amount' => 'decimal:2',
        'kind' => PriceKind::class,
        'observed_on' => 'date',
        'excluded_at' => 'datetime',
    ];

    /** The app runs on UTC, so just after midnight in Egypt its own date is still yesterday. */
    public static function today(): Carbon
    {
        return today(self::TIMEZONE);
    }

    /** Price collectors see their own prices. Editors see everyone's. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->can('Update:PriceObservation')) {
            $query->where('entered_by', $user->id);
        }
    }

    public function scopeCounted(Builder $query): void
    {
        $query->whereNull('excluded_at');
    }

    public function leaveOut(?User $user, string $reason): void
    {
        $this->forceFill(['excluded_at' => now(), 'excluded_by' => $user?->id, 'excluded_reason' => $reason])->save();
    }

    public function putBack(): void
    {
        $this->forceFill(['excluded_at' => null, 'excluded_by' => null, 'excluded_reason' => null])->save();
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(MarketItem::class, 'market_item_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(PriceSource::class, 'price_source_id');
    }

    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }
}
