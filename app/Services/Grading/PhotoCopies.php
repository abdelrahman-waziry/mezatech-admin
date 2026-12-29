<?php

namespace App\Services\Grading;

use App\Exceptions\Grading\LabellingFailedException;
use App\Exceptions\Grading\LabellingRefusedException;
use App\Models\GradingImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Small upright copies for the screens, made the first time they are needed. Originals are only read. */
class PhotoCopies
{
    private const DISK = 'grading_derived';

    /** Longest side in pixels. */
    public const SIZES = ['thumb' => 400, 'review' => 2000];

    private const MAX_BYTES = 40 * 1024 * 1024;

    /**
     * @return string path on the private disk for copies
     *
     * @throws LabellingFailedException when the photo is missing or cannot be used
     */
    public function path(GradingImage $image, string $size): string
    {
        $path = $this->name($image, $size);
        $disk = Storage::disk(self::DISK);

        if ($disk->exists($path)) {
            return $path;
        }

        // The review copy is on this server already, so the original need not be fetched again.
        $review = $this->name($image, 'review');
        if ($size !== 'review' && $disk->exists($review)) {
            $bytes = (string) $disk->get($review);
            $orientation = 1;
        } else {
            $bytes = $this->original($image);
            $orientation = $image->orientation;
            $this->rememberSize($image, $bytes);
        }

        // Moved into place when complete, so nobody is ever served half a photo.
        $temporary = $path.'.'.Str::random(12).'.tmp';
        $stored = $disk->put($temporary, LabelerPhoto::prepare($bytes, self::SIZES[$size], $orientation)) && $disk->move($temporary, $path);

        // Someone else may have made the same copy a moment ago.
        if (! $stored && ! $disk->exists($path)) {
            throw new LabellingFailedException('The copy of the photo could not be saved.');
        }

        return $path;
    }

    private function original(GradingImage $image): string
    {
        if ($image->bytes > self::MAX_BYTES) {
            throw new LabellingRefusedException('The photo file is too large.');
        }

        $bytes = Storage::disk($image->disk)->get($image->path);

        if ($bytes === null) {
            throw new LabellingFailedException('The photo file is missing.');
        }

        return $bytes;
    }

    private function rememberSize(GradingImage $image, string $bytes): void
    {
        if ($image->width === null || $image->height === null) {
            [$width, $height] = LabelerPhoto::uprightSize($bytes);
            GradingImage::query()->whereKey($image->id)->toBase()->update(['width' => $width, 'height' => $height]);
        }
    }

    /** Changes with the file, so a replaced photo gets new copies. */
    private function name(GradingImage $image, string $size): string
    {
        $key = hash('sha256', $image->path_hash.$image->etag.$image->orientation);

        return "{$size}/".substr($key, 0, 2)."/{$key}.jpg";
    }
}
