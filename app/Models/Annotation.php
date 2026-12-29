<?php

namespace App\Models;

use App\Enums\Grading\AnnotationSource;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** One damage mark. Coordinates are 0 to 1, relative to the upright image. */
class Annotation extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'x' => 'float',
        'y' => 'float',
        'width' => 'float',
        'height' => 'float',
        'polygon' => 'array',
        'confidence' => 'float',
    ];

    protected static function booted(): void
    {
        $refuseAiMarks = function (Annotation $annotation): void {
            $set = AnnotationSet::find($annotation->getOriginal('annotation_set_id'));

            if ($set?->source === AnnotationSource::AI) {
                throw new LogicException('The marks in an AI annotation set cannot be changed.');
            }
        };

        static::updating($refuseAiMarks);
        static::deleting($refuseAiMarks);
    }

    public function annotationSet(): BelongsTo
    {
        return $this->belongsTo(AnnotationSet::class);
    }
}
