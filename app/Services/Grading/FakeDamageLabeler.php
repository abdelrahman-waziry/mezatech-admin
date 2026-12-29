<?php

namespace App\Services\Grading;

use App\Exceptions\Grading\LabellingFailedException;
use App\Models\GradingImage;
use App\Services\Grading\Contracts\DamageLabeler;
use Illuminate\Support\Facades\Storage;

/**
 * Made-up marks for building and testing the screens. The same photo always
 * gets the same marks, and about one photo in four gets none.
 */
class FakeDamageLabeler implements DamageLabeler
{
    public const PROVIDER = 'fake';

    public function provider(): string
    {
        return self::PROVIDER;
    }

    public function modelVersion(): string
    {
        return 'fake-1';
    }

    public function promptVersion(): string
    {
        return '1';
    }

    public function label(GradingImage $image): array
    {
        if (! Storage::disk($image->disk)->exists($image->path)) {
            throw new LabellingFailedException('The photo file is missing.');
        }

        $types = array_keys(config('grading.defect_types'));
        $marks = [];

        for ($i = 0; $i < $this->number($image, 'count') % 4; $i++) {
            $width = 0.05 + $this->fraction($image, "width{$i}") * 0.25;
            $height = 0.05 + $this->fraction($image, "height{$i}") * 0.25;

            $marks[] = [
                'defect_type' => $types[$this->number($image, "type{$i}") % count($types)],
                'x' => round($this->fraction($image, "x{$i}") * (1 - $width), 4),
                'y' => round($this->fraction($image, "y{$i}") * (1 - $height), 4),
                'width' => round($width, 4) - 0.0001,
                'height' => round($height, 4) - 0.0001,
                'confidence' => round(0.3 + $this->fraction($image, "confidence{$i}") * 0.69, 3),
            ];
        }

        return $marks;
    }

    private function number(GradingImage $image, string $purpose): int
    {
        return hexdec(substr(hash('sha256', $image->path_hash.$purpose), 0, 7));
    }

    private function fraction(GradingImage $image, string $purpose): float
    {
        return $this->number($image, $purpose) / 0xFFFFFFF;
    }
}
