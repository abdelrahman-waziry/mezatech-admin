<?php

namespace App\Services\Grading;

/** Compares the marks of a model with the marks a person drew. */
final class TrialScorer
{
    /** Low on purpose: a box around a thin scratch rarely matches exactly. */
    public const MIN_OVERLAP = 0.3;

    /**
     * @param  list<array{0: list<array<string, mixed>>, 1: list<array<string, mixed>>}>  $photos  the answers and the model's marks of each photo
     * @return array{damage: int, found: int, false_marks: int, right_type: int, overlap: float|null, clean: int, clean_flagged: int}
     */
    public static function score(array $photos): array
    {
        $score = ['damage' => 0, 'found' => 0, 'false_marks' => 0, 'right_type' => 0, 'overlap' => null, 'clean' => 0, 'clean_flagged' => 0];
        $overlaps = [];

        foreach ($photos as [$answers, $marks]) {
            $pairs = [];
            foreach ($answers as $a => $answer) {
                foreach ($marks as $m => $mark) {
                    $overlap = self::overlap($answer, $mark);
                    if ($overlap >= self::MIN_OVERLAP) {
                        $pairs[] = [$overlap, $a, $m];
                    }
                }
            }

            // Best pairs first, and every answer and mark counts once.
            rsort($pairs);
            $usedAnswers = $usedMarks = [];
            foreach ($pairs as [$overlap, $a, $m]) {
                if (isset($usedAnswers[$a]) || isset($usedMarks[$m])) {
                    continue;
                }
                $usedAnswers[$a] = $usedMarks[$m] = true;
                $overlaps[] = $overlap;
                $score['right_type'] += (int) ($answers[$a]['defect_type'] === $marks[$m]['defect_type']);
            }

            $score['damage'] += count($answers);
            $score['found'] += count($usedAnswers);
            $score['false_marks'] += count($marks) - count($usedMarks);
            $score['clean'] += (int) ($answers === []);
            $score['clean_flagged'] += (int) ($answers === [] && $marks !== []);
        }

        $score['overlap'] = $overlaps === [] ? null : array_sum($overlaps) / count($overlaps);

        return $score;
    }

    /** Shared area divided by total area: 1 is a perfect match, 0 is no overlap. */
    private static function overlap(array $a, array $b): float
    {
        $width = min($a['x'] + $a['width'], $b['x'] + $b['width']) - max($a['x'], $b['x']);
        $height = min($a['y'] + $a['height'], $b['y'] + $b['height']) - max($a['y'], $b['y']);

        if ($width <= 0 || $height <= 0) {
            return 0.0;
        }

        $shared = $width * $height;

        return $shared / ($a['width'] * $a['height'] + $b['width'] * $b['height'] - $shared);
    }
}
