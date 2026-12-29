<?php

namespace App\Models;

use App\Enums\Grading\DatasetSplit;
use App\Enums\Grading\ImageStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class GradingImage extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $attributes = [
        'status' => ImageStatus::NEW->value,
    ];

    protected $casts = [
        'split' => DatasetSplit::class,
        'status' => ImageStatus::class,
        'locked_until' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (GradingImage $image): void {
            $image->path_hash = self::hashPath($image->disk, $image->path);
        });
    }

    /** Identifies a photo. Bulk inserts skip model events and must set path_hash with this. */
    public static function hashPath(string $disk, string $path): string
    {
        return hash('sha256', $disk."\n".$path);
    }

    /** Photos that may go to a labeller: never test photos, nor ones already queued or labelled. */
    public function scopeSendable(Builder $query): void
    {
        $query->whereIn('status', [ImageStatus::NEW, ImageStatus::FAILED])
            ->where(fn (Builder $query) => $query->whereNull('split')->orWhere('split', '!=', DatasetSplit::TEST));
    }

    public function isSendable(): bool
    {
        return in_array($this->status, [ImageStatus::NEW, ImageStatus::FAILED], true)
            && $this->split !== DatasetSplit::TEST;
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function lockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    public function annotationSets(): HasMany
    {
        return $this->hasMany(AnnotationSet::class);
    }

    public function currentAnnotationSet(): HasOne
    {
        return $this->hasOne(AnnotationSet::class)->where('is_current', true);
    }

    public function batchItems(): HasMany
    {
        return $this->hasMany(GradingBatchItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(GradingReview::class);
    }
}
