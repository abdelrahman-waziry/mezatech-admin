<?php

namespace App\Support;

use GdImage;
use InvalidArgumentException;

/**
 * Turns an untrusted base64 photo into a clean image that is safe to store.
 *
 * The type comes from the bytes, never from what the sender claims, and the
 * photo is re-encoded so that metadata and anything appended to it is dropped.
 */
final class DiagnosticImage
{
    public const MAX_BYTES = 2 * 1024 * 1024;

    /** Decoding and rotating takes about 8 bytes a pixel, and PHP has 128 MB in production. */
    public const MAX_PIXELS = 6_000_000;

    /** Longest accepted string: MAX_BYTES as base64, plus room for the data URI prefix. */
    public const MAX_ENCODED_LENGTH = 2_796_300;

    private const EXTENSIONS = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];

    private function __construct(
        public readonly string $contents,
        public readonly string $extension,
    ) {}

    /**
     * @throws InvalidArgumentException when the data is not an acceptable image
     */
    public static function fromBase64(string $data): self
    {
        $data = preg_replace('/\Adata:[^,]{0,100},/', '', $data);
        $bytes = base64_decode($data, true);

        if ($bytes === false || $bytes === '') {
            throw new InvalidArgumentException('The image is not valid base64.');
        }

        if (strlen($bytes) > self::MAX_BYTES) {
            throw new InvalidArgumentException('The image is larger than 2 MB.');
        }

        // Reads the header only, so an oversized image is refused before it is decoded.
        $info = @getimagesizefromstring($bytes);
        $type = $info[2] ?? null;

        if (! isset(self::EXTENSIONS[$type])) {
            throw new InvalidArgumentException('The image must be a JPG, PNG or WebP.');
        }

        if ($info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > self::MAX_PIXELS) {
            throw new InvalidArgumentException('The image is larger than 6 megapixels.');
        }

        $image = @imagecreatefromstring($bytes);

        if ($image === false) {
            throw new InvalidArgumentException('The image could not be read.');
        }

        if ($type === IMAGETYPE_JPEG) {
            $image = self::applyOrientation($image, self::orientation($bytes));
        }

        return new self(self::encode($image, $type), self::EXTENSIONS[$type]);
    }

    private static function orientation(string $bytes): int
    {
        if (! function_exists('exif_read_data')) {
            return 1;
        }

        $stream = fopen('php://memory', 'r+b');
        fwrite($stream, $bytes);
        rewind($stream);
        $exif = @exif_read_data($stream);
        fclose($stream);

        return (int) ($exif['Orientation'] ?? 1);
    }

    private static function applyOrientation(GdImage $image, int $orientation): GdImage
    {
        // imagerotate() turns counter-clockwise.
        $angle = match ($orientation) {
            3, 4 => 180,
            5, 6 => 270,
            7, 8 => 90,
            default => 0,
        };

        if ($angle !== 0) {
            $image = imagerotate($image, $angle, 0);
        }

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        return $image;
    }

    private static function encode(GdImage $image, int $type): string
    {
        if ($type !== IMAGETYPE_JPEG) {
            imagepalettetotruecolor($image);
            imagealphablending($image, false);
            imagesavealpha($image, true);
        }

        ob_start();

        try {
            $encoded = match ($type) {
                IMAGETYPE_JPEG => imagejpeg($image, null, 90),
                IMAGETYPE_PNG => imagepng($image),
                IMAGETYPE_WEBP => imagewebp($image, null, 90),
            };
        } finally {
            $contents = ob_get_clean();
        }

        if (! $encoded || $contents === '' || $contents === false) {
            throw new InvalidArgumentException('The image could not be processed.');
        }

        return $contents;
    }
}
