<?php

namespace App\Services\Grading;

use App\Enums\Grading\DatasetSplit;
use Illuminate\Support\Str;

/** One line of the dataset manifest. This is the only place that knows its layout. */
final class DatasetRecord
{
    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    private function __construct(
        public readonly string $path,
        public readonly string $category,
        public readonly ?string $brand,
        public readonly ?string $model,
        public readonly ?string $deviceKey,
        public readonly ?string $angle,
        public readonly DatasetSplit $split,
        public readonly ?string $sha256,
        public readonly ?int $bytes,
        public readonly ?int $width,
        public readonly ?int $height,
        public readonly int $orientation,
    ) {}

    /** @return self|string the record, or why it cannot be used */
    public static function parse(string $line): self|string
    {
        $row = json_decode($line, true);

        if (! is_array($row) || ! is_string($row['path'] ?? null)) {
            return 'the manifest line cannot be read';
        }
        if (($row['duplicate_of'] ?? null) !== null) {
            return 'a duplicate of another photo';
        }

        $path = $row['path'];
        if (! str_starts_with($path, 'images/') || in_array('..', explode('/', $path), true) || strlen($path) > 700) {
            return 'the path is not usable';
        }
        if (! in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::EXTENSIONS, true)) {
            return 'the file type is not supported';
        }

        // Without a split we cannot tell whether it is a test photo, and those must never be labelled.
        $split = DatasetSplit::tryFrom((string) ($row['split'] ?? ''));
        if ($split === null) {
            return 'the split is unknown';
        }

        $orientation = (int) ($row['exif_orientation'] ?? 1);
        $orientation = $orientation >= 1 && $orientation <= 8 ? $orientation : 1;
        $size = [self::positive($row['width'] ?? null), self::positive($row['height'] ?? null)];
        // The manifest has the size as stored. We keep the size as people see it.
        [$width, $height] = $orientation >= 5 ? array_reverse($size) : $size;

        return new self(
            path: $path,
            category: self::text($row['device_category'] ?? null) ?? 'unknown',
            brand: self::text($row['device_brand'] ?? null),
            model: self::text($row['device_model'] ?? null),
            // One repair order is one device.
            deviceKey: isset($row['order_id']) ? 'order-'.$row['order_id'] : null,
            angle: self::angle((string) ($row['form_question'] ?? '')),
            split: $split,
            sha256: self::text($row['sha256'] ?? null),
            bytes: self::positive($row['bytes'] ?? null),
            width: $width,
            height: $height,
            orientation: $orientation,
        );
    }

    /** The side the intake form asked for, as in "Take a Photo for the back of Device". */
    private static function angle(string $question): ?string
    {
        if (! preg_match('/\Atake a photo for the (front|back|left|right|up|top|bottom)( side frame)? of device\z/i', trim($question), $match)) {
            return null;
        }

        $side = strtolower($match[1]);

        return $side === 'up' ? 'top' : $side;
    }

    private static function text(mixed $value): ?string
    {
        $value = is_string($value) || is_int($value) ? trim((string) $value) : '';

        return $value === '' || strtolower($value) === 'unknown' ? null : Str::limit($value, 191, '');
    }

    private static function positive(mixed $value): ?int
    {
        return is_int($value) && $value > 0 ? $value : null;
    }
}
