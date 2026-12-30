<?php

namespace App\Models;

use App\Enums\Laptop\LaptopComponent;
use App\Traits\AuditablePrice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One answer and what it adds or takes off. Without a brand it applies to every brand. */
class LaptopPriceRule extends Model
{
    use AuditablePrice;

    protected $fillable = [
        'component', 'group', 'key', 'label', 'label_ar', 'brand_id', 'amount', 'needs_review', 'repair_key', 'is_active',
    ];

    protected $attributes = ['needs_review' => false, 'is_active' => true];

    protected $casts = [
        'component' => LaptopComponent::class,
        'brand_id' => 'integer',
        'amount' => 'decimal:2',
        'needs_review' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** Active answers that send customers to a person only because nobody set a price. */
    public function scopeMissingPrice(Builder $query): void
    {
        $query->where('is_active', true)->where('needs_review', false)->whereNull('amount');
    }
}
