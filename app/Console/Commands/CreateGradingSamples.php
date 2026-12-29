<?php

namespace App\Console\Commands;

use App\Enums\Grading\DatasetSplit;
use App\Models\Annotation;
use App\Models\AnnotationSet;
use App\Models\GradingBatch;
use App\Models\GradingBatchItem;
use App\Models\GradingImage;
use App\Models\GradingReview;
use GdImage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Drawn pictures for trying the grading screens without the real photos. */
class CreateGradingSamples extends Command
{
    protected $signature = 'grading:samples {--phones=16 : How many phones to draw} {--clear : Remove all samples instead}';

    protected $description = 'Create generated sample photos for the grading screens (not in production)';

    private const DISK = 'grading_samples';

    private const MODELS = ['iphone-12', 'iphone-13', 'iphone-14-pro', 'galaxy-s23'];

    private const ANGLES = ['front', 'back', 'left', 'right'];

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Sample photos cannot be created in production.');

            return self::FAILURE;
        }

        if ($this->option('clear')) {
            $this->clear();
            $this->info('Sample photos removed.');

            return self::SUCCESS;
        }

        $phones = max(1, min(100, (int) $this->option('phones')));

        for ($phone = 1; $phone <= $phones; $phone++) {
            $model = self::MODELS[$phone % count(self::MODELS)];

            foreach (self::ANGLES as $angle) {
                $path = "{$model}/{$angle}/sample-{$phone}.jpg";
                // The last phone is a test phone, to show that its photos cannot be sent.
                $split = $phones > 1 && $phone === $phones ? DatasetSplit::TEST : null;
                // One file is left out on purpose, to show a failure and a retry.
                $missing = $phone === 1 && $angle === 'right';

                if (! $missing) {
                    Storage::disk(self::DISK)->put($path, $this->draw($phone, $model, $angle));
                }

                GradingImage::firstOrCreate(
                    ['path_hash' => GradingImage::hashPath(self::DISK, $path)],
                    [
                        'disk' => self::DISK,
                        'path' => $path,
                        'width' => 600,
                        'height' => 800,
                        'device_model' => $model,
                        'angle' => $angle,
                        'device_key' => "sample-{$phone}",
                        'split' => $split,
                    ],
                );
            }
        }

        $this->info($phones * count(self::ANGLES).' sample photos are ready.');

        return self::SUCCESS;
    }

    private function clear(): void
    {
        DB::transaction(function (): void {
            $images = GradingImage::query()->where('disk', self::DISK)->select('id');
            $sets = AnnotationSet::query()->whereIn('grading_image_id', $images)->select('id');
            $batches = GradingBatchItem::query()->whereIn('grading_image_id', $images)->distinct()->pluck('grading_batch_id');

            // Query deletes skip the model rule that protects AI sets. These are only samples.
            GradingReview::query()->whereIn('grading_image_id', $images)->delete();
            Annotation::query()->whereIn('annotation_set_id', $sets)->delete();
            AnnotationSet::query()->whereIn('grading_image_id', $images)->update(['parent_id' => null]);
            AnnotationSet::query()->whereIn('grading_image_id', $images)->delete();
            GradingBatchItem::query()->whereIn('grading_image_id', $images)->delete();
            GradingBatch::query()->whereKey($batches)->whereDoesntHave('items')->whereDoesntHave('annotationSets')->delete();
            GradingImage::query()->where('disk', self::DISK)->delete();
        });

        foreach (self::MODELS as $model) {
            Storage::disk(self::DISK)->deleteDirectory($model);
        }
    }

    private function draw(int $phone, string $model, string $angle): string
    {
        $image = imagecreatetruecolor(600, 800);
        imagefill($image, 0, 0, $this->color($image, 214, 210, 202));

        $side = in_array($angle, ['left', 'right'], true);
        [$left, $right] = $side ? [265, 335] : [140, 460];
        $shades = [[52, 58, 70], [178, 60, 60], [64, 104, 150], [92, 124, 96]];
        $body = $shades[$phone % count($shades)];

        imagefilledrectangle($image, $left + 12, 92, $right + 12, 732, $this->color($image, 180, 176, 168));
        imagefilledrectangle($image, $left, 80, $right, 720, $this->color($image, ...$body));

        if ($angle === 'front') {
            imagefilledrectangle($image, $left + 14, 94, $right - 14, 706, $this->color($image, 20, 24, 32));
        } elseif ($angle === 'back') {
            imagefilledrectangle($image, $left + 20, 100, $left + 130, 210, $this->color($image, 30, 32, 38));
            foreach ([[50, 130], [100, 180]] as [$x, $y]) {
                imagefilledellipse($image, $left + $x, $y, 42, 42, $this->color($image, 90, 96, 110));
            }
        }

        // Some wear, different for each phone.
        mt_srand($phone * 100 + strlen($angle));
        imagesetthickness($image, 2);
        for ($i = 0; $i < $phone % 5; $i++) {
            $x = mt_rand($left + 10, $right - 10);
            $y = mt_rand(230, 690);
            imageline($image, $x, $y, min($right, $x + mt_rand(5, 60)), $y + mt_rand(-40, 40), $this->color($image, 225, 225, 230));
        }
        mt_srand();

        imagestring($image, 5, 20, 20, "SAMPLE {$phone}  {$model}  {$angle}", $this->color($image, 70, 70, 70));

        ob_start();
        imagejpeg($image, null, 85);

        return ob_get_clean();
    }

    private function color(GdImage $image, int $red, int $green, int $blue): int
    {
        return imagecolorallocate($image, $red, $green, $blue);
    }
}
