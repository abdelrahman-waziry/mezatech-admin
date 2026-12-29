<?php

namespace App\Services\Grading;

/** Picks photos to draw by hand: half front and half back, on as many different phones and models as possible. */
final class DrawingPicker
{
    public const SIDES = ['front', 'back'];

    /**
     * The same photos always give the same choice. What was kept from before counts towards the balance.
     *
     * @param  list<object{id: int, path_hash: string, angle: string, device_key: string|null, device_model: string|null}>  $photos  including the kept ones
     * @param  list<int>  $kept
     * @return list<int> the kept ids first, then new ones up to the count
     */
    public static function pick(array $photos, array $kept, int $count): array
    {
        // The hash of the path is a random order that never changes.
        usort($photos, fn (object $a, object $b): int => $a->path_hash <=> $b->path_hash);

        $sides = array_fill_keys(self::SIDES, 0);
        $pools = array_fill_keys(self::SIDES, []);
        $devices = $models = [];
        $take = function (object $photo) use (&$sides, &$devices, &$models): void {
            $sides[$photo->angle]++;
            $device = self::device($photo);
            $devices[$device] = ($devices[$device] ?? 0) + 1;
            $model = "{$photo->angle} {$photo->device_model}";
            $models[$model] = ($models[$model] ?? 0) + 1;
        };

        $isKept = array_flip($kept);
        foreach ($photos as $photo) {
            isset($isKept[$photo->id]) ? $take($photo) : $pools[$photo->angle][] = $photo;
        }

        $picked = $kept;
        while (count($picked) < $count && array_filter($pools) !== []) {
            // The side with the fewest so far, as long as it has photos left.
            $open = array_intersect_key($sides, array_filter($pools));
            $side = array_search(min($open), $open, true);

            $best = $bestScore = null;
            foreach ($pools[$side] as $key => $photo) {
                $score = [$devices[self::device($photo)] ?? 0, $models["{$side} {$photo->device_model}"] ?? 0];
                if ($bestScore === null || $score < $bestScore) {
                    [$best, $bestScore] = [$key, $score];
                }
            }

            $take($pools[$side][$best]);
            $picked[] = (int) $pools[$side][$best]->id;
            unset($pools[$side][$best]);
        }

        return $picked;
    }

    /** Photos of an unknown phone count as different phones. */
    private static function device(object $photo): string
    {
        return $photo->device_key === null ? "photo {$photo->id}" : "device {$photo->device_key}";
    }
}
