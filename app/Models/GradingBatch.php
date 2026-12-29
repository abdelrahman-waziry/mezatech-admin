<?php

namespace App\Models;

use App\Enums\Grading\BatchStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradingBatch extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $attributes = [
        'status' => BatchStatus::QUEUED->value,
        'total' => 0,
        'processed' => 0,
        'failed' => 0,
    ];

    protected $casts = [
        'status' => BatchStatus::class,
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(GradingBatchItem::class);
    }

    public function annotationSets(): HasMany
    {
        return $this->hasMany(AnnotationSet::class);
    }
}
