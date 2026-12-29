<?php

namespace App\Services\Grading;

use App\Enums\Grading\AnnotationSource;
use App\Enums\Grading\DatasetSplit;
use App\Enums\Grading\ImageStatus;
use App\Models\Annotation;
use App\Models\AnnotationSet;
use App\Models\GradingImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Collects the labels that are good enough to train on, and counts why the others are not. */
class LabelExport
{
    /** Named one by one, so a new made-up labeller is left out until someone adds it here. */
    private const REAL_PROVIDERS = [OpenRouterDamageLabeler::PROVIDER];

    /**
     * @param  list<DatasetSplit>  $splits
     * @return array{coco: array<string, mixed>, summary: array<string, mixed>}
     *
     * @throws RuntimeException when the data cannot be trusted
     */
    public function collect(array $splits): array
    {
        if (in_array(DatasetSplit::TEST, $splits, true)) {
            throw new RuntimeException('Test photos are never exported with labels.');
        }

        // In one transaction, so a review that is saved meanwhile is either in all of it or in none.
        return DB::transaction(function () use ($splits): array {
            DatasetFile::refuseSharedDevices();

            $leftOut = $this->notReviewed($splits);
            $categories = DatasetFile::categories();
            $categoryIds = array_column($categories, 'id', 'name');
            $images = $annotations = $labellers = $devices = [];
            $counts = ['split' => [], 'side' => [], 'model' => [], 'type' => [], 'clean' => []];
            $withoutDevice = $withoutHash = 0;

            $reviewed = $this->photos($splits)
                ->where('status', ImageStatus::REVIEWED)
                ->with(['annotationSets' => fn ($query) => $query->where('is_current', true), 'annotationSets.annotations', 'annotationSets.parent.batch', 'reviews'])
                ->lazyById(500);

            foreach ($reviewed as $image) {
                $sets = $image->annotationSets;
                $set = $sets->first();
                $problem = $this->problem($image, $set);

                if ($problem !== null) {
                    $leftOut[$problem] = ($leftOut[$problem] ?? 0) + 1;

                    continue;
                }
                if ($sets->count() > 1) {
                    throw new RuntimeException("Photo {$image->id} has more than one current set of labels.");
                }
                if (! $image->width || ! $image->height || $image->orientation === null) {
                    throw new RuntimeException("Photo {$image->id} has no size or rotation, so its boxes cannot be placed. Run grading:import again.");
                }

                $batch = $set->parent->batch;
                $split = $image->split->value;
                $images[] = DatasetFile::image($image, $image->reviews->firstWhere('result_set_id', $set->id));

                foreach ($set->annotations->sortBy('id') as $mark) {
                    if (! isset($categoryIds[$mark->defect_type])) {
                        throw new RuntimeException("Photo {$image->id} has a mark of an unknown type: {$mark->defect_type}.");
                    }
                    $annotations[] = $this->annotation($mark, $image, $categoryIds[$mark->defect_type]);
                    $this->add($counts['type'], $split, $mark->defect_type);
                }

                $this->add($counts['side'], $split, $image->angle ?? 'unknown');
                $this->add($counts['model'], $split, $image->device_model ?? 'unknown');
                $counts['split'][$split] = ($counts['split'][$split] ?? 0) + 1;
                $counts['clean'][$split] = ($counts['clean'][$split] ?? 0) + (int) $set->annotations->isEmpty();
                $labeller = "{$batch->provider}, {$batch->model_version}, prompt {$batch->prompt_version}";
                $labellers[$labeller] = ($labellers[$labeller] ?? 0) + 1;
                $withoutHash += (int) ($image->etag === null);

                if ($image->device_key === null) {
                    $withoutDevice++;
                } else {
                    $devices[$split][$image->device_key] = true;
                }
            }

            $coco = [
                // No date, so the same labels always give the same file.
                'info' => ['description' => 'Phone damage, checked by a person. Boxes are pixels of the upright photo. A photo without marks is a clean phone.'],
                'images' => $images,
                'annotations' => $annotations,
                'categories' => $categories,
            ];

            return ['coco' => $coco, 'summary' => [
                'created_at' => now()->toIso8601String(),
                'data_version' => hash('sha256', DatasetFile::encode($coco)),
                'splits' => array_map(fn (DatasetSplit $split): string => $split->value, $splits),
                'photos' => count($images),
                'marks' => count($annotations),
                'photos_by_split' => $counts['split'],
                'clean_photos_by_split' => $counts['clean'],
                'devices_by_split' => array_map('count', $devices),
                'marks_by_split_and_type' => $counts['type'],
                'photos_by_split_and_side' => $counts['side'],
                'photos_by_split_and_model' => $counts['model'],
                'photos_by_labeller' => $labellers,
                'photos_without_device' => $withoutDevice,
                'photos_without_sha256' => $withoutHash,
                'left_out' => $leftOut,
            ]];
        });
    }

    /**
     * Photos in the asked splits, and those without a split, so that nothing goes missing unnoticed.
     *
     * @param  list<DatasetSplit>  $splits
     */
    private function photos(array $splits): Builder
    {
        return GradingImage::query()->where(fn ($query) => $query->whereIn('split', $splits)->orWhereNull('split'));
    }

    /**
     * Counted by the database: there can be far more of these than reviewed ones.
     *
     * @param  list<DatasetSplit>  $splits
     * @return array<string, int>
     */
    private function notReviewed(array $splits): array
    {
        return $this->photos($splits)
            ->where('status', '!=', ImageStatus::REVIEWED)
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->orderBy('status')
            ->pluck('total', 'status')
            ->mapWithKeys(fn (mixed $total, string $status): array => ["not reviewed: {$status}" => (int) $total])
            ->all();
    }

    /** Why a reviewed photo cannot be used. */
    private function problem(GradingImage $image, ?AnnotationSet $set): ?string
    {
        return match (true) {
            $image->disk !== DatasetFile::PHOTO_DISK => 'a generated sample',
            $image->split === null => 'no split',
            $set === null => 'no current labels',
            $set->source !== AnnotationSource::HUMAN => 'the labels were not checked by a person',
            ! in_array($set->parent?->batch?->provider, self::REAL_PROVIDERS, true) => 'the labels did not begin with a real labeller',
            default => null,
        };
    }

    /** @return array<string, mixed> */
    private function annotation(Annotation $mark, GradingImage $image, int $categoryId): array
    {
        $width = round($mark->width * $image->width, 2);
        $height = round($mark->height * $image->height, 2);

        return [
            'id' => $mark->id,
            'image_id' => $image->id,
            'category_id' => $categoryId,
            'bbox' => [round($mark->x * $image->width, 2), round($mark->y * $image->height, 2), $width, $height],
            'area' => round($width * $height, 2),
            'iscrowd' => 0,
            // How sure the AI was, not the person.
            'ai_confidence' => $mark->confidence,
        ];
    }

    /** @param  array<string, array<string, int>>  $counts */
    private function add(array &$counts, string $split, string $name): void
    {
        $counts[$split][$name] = ($counts[$split][$name] ?? 0) + 1;
    }
}
