<?php

namespace App\Models;

use App\Enums\Prices\PriceSourceType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A shop or supplier that prices come from. Switched off instead of deleted, so its prices keep their source. */
class PriceSource extends Model
{
    protected $fillable = ['name', 'type', 'currency', 'location', 'notes', 'is_active', 'website', 'sync_weekly', 'terms_note'];

    protected $attributes = ['currency' => 'EGP', 'is_active' => true, 'sync_weekly' => false];

    protected $casts = ['type' => PriceSourceType::class, 'is_active' => 'boolean', 'sync_weekly' => 'boolean', 'terms_checked_at' => 'datetime'];

    protected static function booted(): void
    {
        static::saving(function (PriceSource $source): void {
            if ($source->type !== PriceSourceType::WEBSITE) {
                $source->website = $source->terms_note = null;
            }
            if ($source->isDirty('terms_note')) {
                $checked = filled($source->terms_note);
                $source->terms_checked_at = $checked ? now() : null;
                $source->terms_checked_by = $checked ? auth()->id() : null;
            }
            // Nothing is read from a website before a person has checked that it is allowed.
            if ($source->terms_checked_at === null) {
                $source->sync_weekly = false;
            }
        });
    }

    public function isSyncable(): bool
    {
        return $this->type === PriceSourceType::WEBSITE && $this->is_active && $this->website !== null && $this->terms_checked_at !== null;
    }

    /** Sources whose prices people type or upload. */
    public function scopeManual(Builder $query): void
    {
        $query->where('type', '!=', PriceSourceType::WEBSITE);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function observations(): HasMany
    {
        return $this->hasMany(PriceObservation::class);
    }
}
