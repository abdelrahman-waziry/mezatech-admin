<?php

namespace App\Services\Grading;

use App\Exceptions\Grading\LabellingFailedException;
use RuntimeException;

/** Photos with the damage a person marked by hand, read from a COCO file that most drawing tools can export. */
final class TrialAnswers
{
    /**
     * @return array<string, list<array{defect_type: string, x: float, y: float, width: float, height: float}>> by full path
     *
     * @throws RuntimeException with every problem that was found
     */
    public static function read(string $file, string $folder): array
    {
        $coco = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        $root = realpath($folder);

        if (! is_array($coco) || ! is_array($coco['images'] ?? null) || ! is_array($coco['annotations'] ?? null) || ! is_array($coco['categories'] ?? null)) {
            throw new RuntimeException('The answers file is missing, or is not a COCO file with images, annotations and categories.');
        }
        if ($root === false || ! is_dir($root)) {
            throw new RuntimeException('The photo folder does not exist.');
        }

        $problems = [];
        $types = [];
        foreach ($coco['categories'] as $category) {
            $types[$category['id'] ?? ''] = strtolower(trim((string) ($category['name'] ?? '')));
        }

        $photos = [];
        $answers = [];
        foreach ($coco['images'] as $image) {
            $name = (string) ($image['file_name'] ?? '');
            $path = realpath($root.DIRECTORY_SEPARATOR.$name);

            if ($name === '' || $path === false || ! is_file($path) || ! str_starts_with($path, $root.DIRECTORY_SEPARATOR)) {
                $problems[] = "{$name}: not in the photo folder.";

                continue;
            }

            try {
                $size = LabelerPhoto::uprightSize((string) file_get_contents($path));
            } catch (LabellingFailedException $e) {
                $problems[] = "{$name}: {$e->getMessage()}";

                continue;
            }

            // Some tools ignore the rotation stored in a photo. Their boxes would be in the wrong place.
            if ($size !== [(int) ($image['width'] ?? 0), (int) ($image['height'] ?? 0)]) {
                $problems[] = "{$name}: the size in the answers file is not {$size[0]} by {$size[1]}.";

                continue;
            }

            $photos[$image['id'] ?? ''] = ['path' => $path, 'size' => $size, 'name' => $name];
            $answers[$path] = [];
        }

        foreach ($coco['annotations'] as $annotation) {
            $photo = $photos[$annotation['image_id'] ?? ''] ?? null;
            $type = $types[$annotation['category_id'] ?? ''] ?? '';
            $box = $annotation['bbox'] ?? null;

            if ($photo === null) {
                continue;
            }
            if (! array_key_exists($type, config('grading.defect_types'))) {
                $problems[] = "{$photo['name']}: unknown damage type \"{$type}\".";

                continue;
            }
            if (! is_array($box) || count(array_filter($box, 'is_numeric')) !== 4 || $box[2] <= 0 || $box[3] <= 0) {
                $problems[] = "{$photo['name']}: a mark without a box.";

                continue;
            }

            $answers[$photo['path']][] = [
                'defect_type' => $type,
                'x' => $box[0] / $photo['size'][0],
                'y' => $box[1] / $photo['size'][1],
                'width' => $box[2] / $photo['size'][0],
                'height' => $box[3] / $photo['size'][1],
            ];
        }

        if ($problems !== []) {
            throw new RuntimeException(implode("\n", array_unique($problems)));
        }
        if ($answers === []) {
            throw new RuntimeException('The answers file has no photos.');
        }

        return $answers;
    }
}
