<?php

namespace App\Models;

use App\Enums\Grading\ReviewOutcome;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One decision by one reviewer. */
class GradingReview extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'outcome' => ReviewOutcome::class,
    ];

    public function image(): BelongsTo
    {
        return $this->belongsTo(GradingImage::class, 'grading_image_id');
    }

    public function reviewedSet(): BelongsTo
    {
        return $this->belongsTo(AnnotationSet::class, 'reviewed_set_id');
    }

    public function resultSet(): BelongsTo
    {
        return $this->belongsTo(AnnotationSet::class, 'result_set_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
