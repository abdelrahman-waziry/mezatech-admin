<?php

namespace App\Models;

use App\Traits\AuditablePrice;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaptopModel extends Model
{
    use AuditablePrice;

    protected $fillable = ['brand_id', 'name', 'base_value', 'not_working_price', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected $casts = [
        'brand_id' => 'integer',
        'base_value' => 'decimal:2',
        'not_working_price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}
