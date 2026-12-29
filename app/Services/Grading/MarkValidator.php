<?php

namespace App\Services\Grading;

use App\Exceptions\Grading\InvalidMarksException;

/** Checks everything a labeller returns, and keeps only the fields we store. */
class MarkValidator
{
    private const MAX_MARKS = 200;

    /** Room for rounding when a box touches the edge of the photo. */
    private const TOLERANCE = 1e-6;

    /**
     * @return list<array<string, mixed>>
     *
     * @throws InvalidMarksException
     */
    public function validate(array $marks): array
    {
        if (! array_is_list($marks) || count($marks) > self::MAX_MARKS) {
            throw new InvalidMarksException('The labeller did not return a list of at most '.self::MAX_MARKS.' marks.');
        }

        return array_map(function (mixed $mark, int $index): array {
            $problem = is_array($mark) ? $this->problem($mark) : 'is not a mark';

            if ($problem !== null) {
                throw new InvalidMarksException('Mark '.($index + 1).' '.$problem.'.');
            }

            return [
                'defect_type' => $mark['defect_type'],
                'x' => (float) $mark['x'],
                'y' => (float) $mark['y'],
                'width' => (float) $mark['width'],
                'height' => (float) $mark['height'],
                'polygon' => $mark['polygon'] ?? null,
                'confidence' => (float) $mark['confidence'],
                'note' => $mark['note'] ?? null,
            ];
        }, $marks, array_keys($marks));
    }

    private function problem(array $mark): ?string
    {
        $type = $mark['defect_type'] ?? null;

        if (! is_string($type) || ! array_key_exists($type, config('grading.defect_types'))) {
            return 'has an unknown defect type';
        }

        foreach (['x', 'y', 'width', 'height', 'confidence'] as $field) {
            if (! $this->isFraction($mark[$field] ?? null)) {
                return "has a {$field} that is not between 0 and 1";
            }
        }

        if ($mark['width'] <= 0 || $mark['height'] <= 0) {
            return 'has an empty box';
        }

        if (1 + self::TOLERANCE < $mark['x'] + $mark['width'] || 1 + self::TOLERANCE < $mark['y'] + $mark['height']) {
            return 'reaches outside the photo';
        }

        if (! $this->isPolygon($mark['polygon'] ?? null)) {
            return 'has an invalid polygon';
        }

        return is_string($mark['note'] ?? '') ? null : 'has a note that is not text';
    }

    private function isPolygon(mixed $polygon): bool
    {
        if ($polygon === null) {
            return true;
        }

        if (! is_array($polygon) || ! array_is_list($polygon) || count($polygon) < 3) {
            return false;
        }

        foreach ($polygon as $point) {
            if (! is_array($point) || ! array_is_list($point) || count($point) !== 2
                || ! $this->isFraction($point[0]) || ! $this->isFraction($point[1])) {
                return false;
            }
        }

        return true;
    }

    private function isFraction(mixed $value): bool
    {
        // NAN fails both comparisons.
        return (is_int($value) || is_float($value)) && $value >= 0 && $value <= 1;
    }
}
