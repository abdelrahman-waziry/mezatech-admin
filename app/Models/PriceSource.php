<?php

namespace App\Models;

use App\Enums\Prices\PriceSourceType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A shop or supplier that prices come from. Switched off instead of deleted, so its prices keep their source. */
class PriceSource extends Model
{
    protected $fillable = ['name', 'type', 'currency', 'location', 'notes', 'is_active'];

    protected $attributes = ['currency' => 'EGP', 'is_active' => true];

    protected $casts = ['type' => PriceSourceType::class, 'is_active' => 'boolean'];

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function observations(): HasMany
    {
        return $this->hasMany(PriceObservation::class);
    }
}
