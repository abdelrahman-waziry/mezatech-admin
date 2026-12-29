<?php

namespace App\Models;

use App\Enums\Grading\AnnotationSource;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * One version of the labels for one photo.
 *
 * AI sets are never edited: a review creates a human set instead, and comparing
 * the two measures the AI. A human set without marks means the phone is clean.
 */
class AnnotationSet extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $attributes = [
        'is_current' => false,
    ];

    protected $casts = [
        'source' => AnnotationSource::class,
        'is_current' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::updating(function (AnnotationSet $set): void {
            $changes = array_diff(array_keys($set->getDirty()), ['is_current', 'updated_at']);

            if ($set->getOriginal('source') === AnnotationSource::AI && $changes !== []) {
                throw new LogicException('An AI annotation set cannot be edited.');
            }
        });

        static::deleting(function (AnnotationSet $set): void {
            if ($set->getOriginal('source') === AnnotationSource::AI) {
                throw new LogicException('An AI annotation set cannot be deleted.');
            }
        });
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(GradingImage::class, 'grading_image_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(GradingBatch::class, 'grading_batch_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function annotations(): HasMany
    {
        return $this->hasMany(Annotation::class);
    }

    /**
     * The marks in drawing order, ready to be placed over the photo.
     *
     * @return list<array<string, mixed>>
     */
    public function marksForScreen(): array
    {
        $types = config('grading.defect_types');

        return $this->annotations->sortBy('id')->values()->map(fn (Annotation $mark): array => [
            'id' => $mark->id,
            'label' => $types[$mark->defect_type]['label'] ?? $mark->defect_type,
            'confidence' => $mark->confidence === null ? null : (int) round($mark->confidence * 100),
            'x' => $mark->x,
            'y' => $mark->y,
            'width' => $mark->width,
            'height' => $mark->height,
            'points' => $mark->polygon === null ? null : collect($mark->polygon)->map(fn (array $point): string => implode(',', $point))->implode(' '),
        ])->all();
    }
}
