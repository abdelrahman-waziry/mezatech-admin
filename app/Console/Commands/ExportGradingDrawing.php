<?php

namespace App\Console\Commands;

use App\Enums\Grading\DatasetSplit;
use App\Enums\Grading\ImageStatus;
use App\Models\GradingImage;
use App\Services\Grading\DatasetFile;
use App\Services\Grading\DrawingPicker;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** Lists photos for a person to draw on. The marks of the AI are never in it, so they cannot influence anyone. */
class ExportGradingDrawing extends Command
{
    protected $signature = 'grading:export-drawing
        {--split=test : test, train or val}
        {--status= : For train and val, only needs_drawing}
        {--count=150 : How many photos in total, with the ones chosen before}';

    protected $description = 'Export a list of photos that need their damage drawn by hand';

    public function handle(): int
    {
        $split = DatasetSplit::tryFrom((string) $this->option('split'));
        $status = $this->option('status') ?: null;
        $count = (string) $this->option('count');

        if ($split === null) {
            $this->error('--split must be test, train or val.');

            return self::FAILURE;
        }
        // Drawing on other training photos would be work that a review does faster.
        if ($split === DatasetSplit::TEST ? $status !== null : $status !== ImageStatus::NEEDS_DRAWING->value) {
            $this->error('Use --status=needs_drawing with train or val, and no --status with test.');

            return self::FAILURE;
        }
        if (! ctype_digit($count) || (int) $count < 1) {
            $this->error('--count must be a number above 0.');

            return self::FAILURE;
        }

        try {
            DatasetFile::refuseSharedDevices();

            return $this->export($split, (int) $count);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    private function export(DatasetSplit $split, int $count): int
    {
        $list = DatasetFile::FOLDER."/chosen-for-drawing-{$split->value}.json";
        $before = $this->chosenBefore($list);
        $photos = $this->drawable($split)->toBase()->get(['id', 'path_hash', 'angle', 'device_key', 'device_model'])->all();
        $kept = array_values(array_intersect($before, array_map(fn (object $photo): int => (int) $photo->id, $photos)));
        $gone = count($before) - count($kept);

        // The test set must not change unnoticed. Training photos leave the list when they no longer need drawing.
        if ($gone > 0 && $split === DatasetSplit::TEST) {
            throw new RuntimeException("{$gone} test photos that were chosen before can no longer be used. Find out why first: the list is in {$list}.");
        }

        $chosen = DrawingPicker::pick($photos, $kept, $count);

        if ($chosen === []) {
            $this->error('There are no photos to draw.');

            return self::FAILURE;
        }

        $images = GradingImage::query()->whereKey($chosen)->with('reviews')->get()->keyBy('id');
        $folder = DatasetFile::FOLDER."/drawing-{$split->value}-".now()->format('Y-m-d-His');
        DatasetFile::write("{$folder}/to-draw.json", [
            'info' => ['description' => 'Photos to draw on. Nothing is drawn yet: a photo without marks here does not mean a clean phone.'],
            'images' => array_map(fn (int $id): array => DatasetFile::image($images[$id], $images[$id]->reviews->sortBy('id')->last()), $chosen),
            'annotations' => [],
            'categories' => DatasetFile::categories(),
        ]);
        DatasetFile::write($list, ['photo_ids' => $chosen]);

        $this->report($split, $images->countBy('angle')->all(), count($chosen), count($kept), $count, count($photos));
        $this->info("Saved in private storage: {$folder}");

        return self::SUCCESS;
    }

    /** Without a size and rotation nobody can tell where a drawn box belongs. */
    private function drawable(DatasetSplit $split): Builder
    {
        return GradingImage::query()
            ->where('disk', DatasetFile::PHOTO_DISK)
            ->where('split', $split)
            ->when($split !== DatasetSplit::TEST, fn (Builder $query) => $query->where('status', ImageStatus::NEEDS_DRAWING))
            ->whereIn('angle', DrawingPicker::SIDES)
            ->whereNotNull(['width', 'height', 'orientation']);
    }

    /**
     * @return list<int>
     *
     * @throws RuntimeException when the list is damaged: starting over would replace photos that may be drawn already
     */
    private function chosenBefore(string $list): array
    {
        $disk = Storage::disk(DatasetFile::DISK);

        if (! $disk->exists($list)) {
            return [];
        }

        $ids = json_decode((string) $disk->get($list), true)['photo_ids'] ?? null;

        if (! is_array($ids) || array_filter($ids, 'is_int') !== $ids) {
            throw new RuntimeException("The list of photos chosen before cannot be read: {$list}.");
        }

        return $ids;
    }

    /** @param  array<string, int>  $sides */
    private function report(DatasetSplit $split, array $sides, int $total, int $kept, int $asked, int $available): void
    {
        $this->info("{$total} {$split->value} photos to draw: {$kept} chosen before and ".($total - $kept).' new.');
        $this->table(['Side', 'Photos'], array_map(fn (string $side): array => [$side, $sides[$side] ?? 0], DrawingPicker::SIDES));

        if ($total < $asked) {
            $this->warn("You asked for {$asked}, but only {$available} front and back photos can be used.");
        }
        if ($kept > $asked) {
            $this->warn("You asked for {$asked}, but photos that were chosen before always stay.");
        }
    }
}
