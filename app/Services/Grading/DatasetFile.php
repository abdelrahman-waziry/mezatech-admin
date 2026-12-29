<?php

namespace App\Services\Grading;

use App\Models\GradingImage;
use App\Models\GradingReview;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** What every export of the dataset has in common: the checks, the layout of a photo and where files are kept. */
final class DatasetFile
{
    public const FOLDER = 'grading-exports';

    /** The private disk of this app. The bucket with the photos is read-only. */
    public const DISK = 'local';

    /** Only the real photos. Others are drawn samples. */
    public const PHOTO_DISK = 'grading';

    /**
     * Looks at every photo, not only the exported ones: a phone that is also a test phone would spoil the test.
     *
     * @throws RuntimeException
     */
    public static function refuseSharedDevices(): void
    {
        $devices = GradingImage::query()
            ->where('disk', self::PHOTO_DISK)
            ->whereNotNull('device_key')
            ->whereNotNull('split')
            ->groupBy('device_key')
            ->havingRaw('count(distinct split) > 1')
            ->orderBy('device_key')
            ->pluck('device_key');

        if ($devices->isNotEmpty()) {
            throw new RuntimeException("{$devices->count()} devices are in more than one split, for example: {$devices->take(5)->implode(', ')}.");
        }
    }

    /**
     * One photo in COCO, with our own fields added.
     *
     * @return array<string, mixed>
     */
    public static function image(GradingImage $image, ?GradingReview $review): array
    {
        return [
            'id' => $image->id,
            // Short and unique, for the copies that training and drawing tools work with.
            'file_name' => $image->id.'.'.strtolower(pathinfo($image->path, PATHINFO_EXTENSION)),
            // Upright. The file itself still has to be turned, as "orientation" says.
            'width' => $image->width,
            'height' => $image->height,
            'orientation' => (int) $image->orientation,
            'path' => $image->path,
            // The import keeps it in this column.
            'sha256' => $image->etag,
            'device_key' => $image->device_key,
            'device_model' => $image->device_model,
            'angle' => $image->angle,
            'split' => $image->split?->value,
            'review_outcome' => $review?->outcome->value,
        ];
    }

    /** @return list<array{id: int, name: string}> */
    public static function categories(): array
    {
        $types = array_keys(config('grading.defect_types'));

        return array_map(fn (string $type, int $index): array => ['id' => $index + 1, 'name' => $type], $types, array_keys($types));
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws RuntimeException
     */
    public static function write(string $path, array $data): void
    {
        if (! Storage::disk(self::DISK)->put($path, self::encode($data))) {
            throw new RuntimeException("{$path} could not be saved.");
        }
    }

    /** @param  array<string, mixed>  $data */
    public static function encode(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
