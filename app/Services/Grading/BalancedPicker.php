<?php

namespace App\Services\Grading;

use App\Enums\Grading\DatasetSplit;
use App\Enums\Grading\ImageStatus;
use App\Models\GradingImage;

/** Picks new photos evenly across models, then angles, then phones. */
class BalancedPicker
{
    /** @return list<int> photo ids */
    public function pick(int $count): array
    {
        $photos = GradingImage::query()
            ->where('status', ImageStatus::NEW)
            ->where(fn ($query) => $query->whereNull('split')->orWhere('split', '!=', DatasetSplit::TEST))
            ->toBase()
            ->get(['id', 'device_model', 'angle', 'device_key'])
            ->shuffle()
            ->all();

        return array_map(
            fn (object $photo): int => (int) $photo->id,
            array_slice($this->spread($photos, ['device_model', 'angle', 'device_key']), 0, $count),
        );
    }

    /**
     * Orders photos so that any first part of the list is spread evenly.
     *
     * @param  list<object>  $photos
     * @param  list<string>  $fields
     * @return list<object>
     */
    private function spread(array $photos, array $fields): array
    {
        if ($fields === [] || count($photos) < 2) {
            return $photos;
        }

        $field = array_shift($fields);
        $groups = [];
        foreach ($photos as $photo) {
            // Photos of an unknown phone count as different phones.
            $key = $photo->{$field} ?? ($field === 'device_key' ? "photo {$photo->id}" : '');
            $groups["={$key}"][] = $photo;
        }
        $groups = array_map(fn (array $group): array => $this->spread($group, $fields), array_values($groups));

        // One from each group in turn.
        $ordered = [];
        for ($i = 0; $groups !== []; $i++) {
            foreach ($groups as $key => $group) {
                $ordered[] = $group[$i];
                if (! isset($group[$i + 1])) {
                    unset($groups[$key]);
                }
            }
        }

        return $ordered;
    }
}
