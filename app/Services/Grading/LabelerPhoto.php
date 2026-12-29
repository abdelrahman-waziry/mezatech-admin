<?php

namespace App\Services\Grading;

use App\Exceptions\Grading\LabellingRefusedException;
use App\Support\DiagnosticImage;

/** Turns an original photo into the copy that leaves the server: upright, smaller and without metadata. */
final class LabelerPhoto
{
    private const TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    private const MAX_PIXELS = 60_000_000;

    /**
     * @param  int|null  $orientation  EXIF value, for photos that no longer hold it themselves
     * @return string JPEG bytes
     *
     * @throws LabellingRefusedException
     */
    public static function prepare(string $bytes, int $longestSide, ?int $orientation = null): string
    {
        [$width, $height, $type] = self::info($bytes);

        $scale = min(1, $longestSide / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        // A decoded photo takes 4 bytes a pixel, and turning the copy needs a second one. Running out of memory would kill the whole worker.
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));
        $needed = $width * $height * 5 + $newWidth * $newHeight * 10;

        if ($width * $height > self::MAX_PIXELS || ($limit > 0 && memory_get_usage() + $needed > $limit)) {
            throw new LabellingRefusedException('The photo is too large to prepare. The worker needs more memory.');
        }

        $image = @imagecreatefromstring($bytes);

        if ($image === false) {
            throw new LabellingRefusedException('The photo could not be read.');
        }

        imagepalettetotruecolor($image);

        // On white, because JPEG has no transparency.
        $copy = imagecreatetruecolor($newWidth, $newHeight);
        imagefilledrectangle($copy, 0, 0, $newWidth, $newHeight, imagecolorallocate($copy, 255, 255, 255));
        imagecopyresampled($copy, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        unset($image);

        $orientation ??= $type === IMAGETYPE_JPEG ? self::orientation($bytes) : 1;
        $copy = DiagnosticImage::applyOrientation($copy, $orientation);

        ob_start();
        try {
            $encoded = imagejpeg($copy, null, 90);
        } finally {
            $jpeg = (string) ob_get_clean();
        }

        if (! $encoded || $jpeg === '') {
            throw new LabellingRefusedException('The photo could not be prepared.');
        }

        return $jpeg;
    }

    /**
     * Width and height the way people see the photo.
     *
     * @return array{int, int}
     *
     * @throws LabellingRefusedException
     */
    public static function uprightSize(string $bytes): array
    {
        [$width, $height, $type] = self::info($bytes);

        return $type === IMAGETYPE_JPEG && self::orientation($bytes) >= 5 ? [$height, $width] : [$width, $height];
    }

    /** @return array{int, int, int} */
    private static function info(string $bytes): array
    {
        $info = @getimagesizefromstring($bytes);

        if ($info === false || ! in_array($info[2], self::TYPES, true) || $info[0] < 1 || $info[1] < 1) {
            throw new LabellingRefusedException('The photo is not a JPG, PNG or WebP.');
        }

        return [$info[0], $info[1], $info[2]];
    }

    private static function orientation(string $bytes): int
    {
        // Without it, marks on a turned photo would end up in the wrong place.
        if (! function_exists('exif_read_data')) {
            throw new LabellingRefusedException('The server cannot read photo orientation. The PHP exif extension is missing.');
        }

        return DiagnosticImage::orientation($bytes);
    }
}
