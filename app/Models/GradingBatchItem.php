<?php

namespace App\Models;

use App\Enums\Grading\BatchItemStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One photo in one batch. */
class GradingBatchItem extends Model
{
    protected $guarded = [];

    protected $attributes = [
        'status' => BatchItemStatus::QUEUED->value,
    ];

    protected $casts = [
        'status' => BatchItemStatus::class,
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(GradingBatch::class, 'grading_batch_id');
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(GradingImage::class, 'grading_image_id');
    }
}
