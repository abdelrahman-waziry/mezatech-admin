<?php

namespace Tests\Feature;

use App\Enums\Grading\DatasetSplit;
use App\Enums\Grading\ImageStatus;
use App\Models\AnnotationSet;
use App\Models\GradingBatch;
use App\Models\GradingImage;
use App\Models\User;
use App\Services\Grading\FakeDamageLabeler;
use App\Services\Grading\LabelExport;
use App\Services\Grading\ReviewService;
use App\Services\Grading\TrialAnswers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GradingExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_a_reviewed_photo_is_exported_with_everything_training_needs(): void
    {
        $image = $this->approved(['crack'], [
            'path' => 'data/v1/images/a.JPG', 'etag' => str_repeat('a', 64), 'orientation' => 6, 'width' => 3000, 'height' => 4000,
            'device_key' => 'order-7', 'device_model' => 'iPhone 13', 'angle' => 'back',
        ]);

        [$coco, $summary] = $this->export();

        $this->assertEquals([[
            'id' => $image->id, 'file_name' => "{$image->id}.jpg", 'width' => 3000, 'height' => 4000, 'orientation' => 6,
            'path' => 'data/v1/images/a.JPG', 'sha256' => str_repeat('a', 64), 'device_key' => 'order-7',
            'device_model' => 'iPhone 13', 'angle' => 'back', 'split' => 'train', 'review_outcome' => 'approved',
        ]], $coco['images']);

        // 0 to 1 becomes pixels of the upright photo, and is not turned again.
        $mark = $coco['annotations'][0];
        $this->assertEquals([300, 800, 600, 1600], $mark['bbox']);
        $this->assertEquals(960000, $mark['area']);
        $this->assertSame($image->id, $mark['image_id']);
        $this->assertSame(0.6, $mark['ai_confidence']);
        $this->assertSame(['crack', 'scratch', 'dent'], array_column($coco['categories'], 'name'));
        $this->assertSame(1, $mark['category_id']);

        $this->assertSame(['train' => 1], $summary['photos_by_split']);
        $this->assertSame(['train' => 1], $summary['devices_by_split']);
        $this->assertSame(['train' => ['crack' => 1]], $summary['marks_by_split_and_type']);
        $this->assertSame(['openrouter, model-x, prompt 1-2000px' => 1], $summary['photos_by_labeller']);
    }

    public function test_clean_photos_are_kept_and_removed_marks_are_not(): void
    {
        $empty = $this->approved([]);
        $cleaned = $this->photo(['scratch']);
        $this->review()->approve($cleaned->id, $this->set($cleaned)->id, User::factory()->create(), $this->set($cleaned)->annotations->modelKeys());

        [$coco, $summary] = $this->export();

        $this->assertSame([$empty->id, $cleaned->id], array_column($coco['images'], 'id'));
        $this->assertSame(['approved', 'corrected'], array_column($coco['images'], 'review_outcome'));
        $this->assertSame([], $coco['annotations']);
        $this->assertSame(['train' => 2], $summary['clean_photos_by_split']);
    }

    public function test_photos_that_cannot_be_trusted_are_left_out_and_counted(): void
    {
        $good = $this->approved(['dent']);
        $user = User::factory()->create();

        // Has a current human set, but the missing damage is not in it.
        $incomplete = $this->photo(['crack']);
        $this->review()->reportMissedDamage($incomplete->id, $this->set($incomplete)->id, $user);
        $skipped = $this->photo(['crack']);
        $this->review()->skip($skipped->id, $this->set($skipped)->id, $user, 'blurry');
        $this->photo(['crack']);
        $this->approved(['crack'], provider: FakeDamageLabeler::PROVIDER);
        $this->approved(['crack'], provider: 'a-new-one');
        $this->approved(['crack'], ['disk' => 'grading_samples']);
        $this->approved(['crack'], ['split' => null]);
        $this->photo(['crack'])->update(['status' => ImageStatus::REVIEWED]);
        GradingImage::factory()->train()->create(['status' => ImageStatus::REVIEWED]);

        [$coco, $summary] = $this->export();

        $this->assertSame([$good->id], array_column($coco['images'], 'id'));
        $this->assertCount(1, $coco['annotations']);
        $this->assertEquals([
            'not reviewed: needs_drawing' => 1,
            'not reviewed: needs_review' => 1,
            'not reviewed: skipped' => 1,
            'the labels did not begin with a real labeller' => 2,
            'a generated sample' => 1,
            'no split' => 1,
            'the labels were not checked by a person' => 1,
            'no current labels' => 1,
        ], $summary['left_out']);
    }

    public function test_only_the_requested_splits_are_exported(): void
    {
        $this->approved(['dent']);
        $val = $this->approved(['dent'], ['split' => 'val']);

        $this->assertCount(2, $this->export()[0]['images']);
        $this->travel(1)->minutes();
        $this->assertSame([$val->id], array_column($this->export('val')[0]['images'], 'id'));
    }

    #[DataProvider('refusedSplits')]
    public function test_test_photos_and_unknown_splits_are_refused(string $split): void
    {
        $this->approved(['dent']);

        $this->artisan('grading:export', ['--split' => $split])->assertFailed();
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public static function refusedSplits(): array
    {
        return [['test'], ['train,test'], ['TEST'], ['holdout'], ['train,holdout'], ['']];
    }

    public function test_a_device_in_two_splits_stops_the_export(): void
    {
        $this->approved(['dent'], ['device_key' => 'order-9']);
        // Not exported itself, but the test would no longer be fair.
        GradingImage::factory()->test()->create(['device_key' => 'order-9']);

        $this->artisan('grading:export')->expectsOutputToContain('order-9')->assertFailed();
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    #[DataProvider('missingFields')]
    public function test_a_photo_without_size_or_rotation_stops_the_export(string $field): void
    {
        $this->approved(['dent'], [$field => null]);

        $this->artisan('grading:export')->expectsOutputToContain('no size or rotation')->assertFailed();
    }

    public static function missingFields(): array
    {
        return [['width'], ['height'], ['orientation']];
    }

    public function test_two_current_label_sets_stop_the_export(): void
    {
        $image = $this->approved(['dent']);
        AnnotationSet::factory()->human()->create(['grading_image_id' => $image->id]);

        $this->artisan('grading:export')->expectsOutputToContain('more than one current set')->assertFailed();
    }

    public function test_photos_without_a_device_or_hash_are_reported(): void
    {
        $this->approved(['dent'], ['device_key' => null, 'etag' => null]);

        [, $summary] = $this->export();

        $this->assertSame(1, $summary['photos_without_device']);
        $this->assertSame(1, $summary['photos_without_sha256']);
    }

    public function test_a_dry_run_writes_nothing(): void
    {
        $this->approved(['dent']);

        $this->artisan('grading:export', ['--dry-run' => true])->expectsOutputToContain('1 photos with 1 marks')->assertSuccessful();
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_nothing_to_export_is_a_failure(): void
    {
        $this->artisan('grading:export')->expectsOutputToContain('no photos to export')->assertFailed();
    }

    public function test_the_same_labels_have_the_same_version(): void
    {
        $this->approved(['dent']);
        $version = fn (): string => app(LabelExport::class)->collect([DatasetSplit::TRAIN])['summary']['data_version'];
        $first = $version();

        $this->travel(1)->days();
        $this->assertSame($first, $version());
        $this->approved([]);
        $this->assertNotSame($first, $version());
    }

    public function test_the_trial_tools_can_read_the_file(): void
    {
        $image = $this->approved(['scratch'], ['width' => 40, 'height' => 80]);
        $this->export();
        $folder = Storage::disk('local')->path('photos');
        mkdir($folder);
        imagejpeg(imagecreatetruecolor(40, 80), "{$folder}/{$image->id}.jpg");

        $answers = TrialAnswers::read(Storage::disk('local')->path($this->file('annotations.json')), $folder);

        $mark = array_values($answers)[0][0];
        $this->assertSame('scratch', $mark['defect_type']);
        $this->assertEqualsWithDelta(0.1, $mark['x'], 0.001);
        $this->assertEqualsWithDelta(0.4, $mark['height'], 0.001);
    }

    /** @return array{array<string, mixed>, array<string, mixed>} the labels and the summary */
    private function export(string $split = 'train,val'): array
    {
        $this->artisan('grading:export', ['--split' => $split])->assertSuccessful();

        return array_map(
            fn (string $name): array => json_decode(Storage::disk('local')->get($this->file($name)), true),
            ['annotations.json', 'summary.json'],
        );
    }

    /** The newest one. */
    private function file(string $name): string
    {
        return collect(Storage::disk('local')->allFiles('grading-exports'))->filter(fn (string $path): bool => basename($path) === $name)->sort()->last();
    }

    private function review(): ReviewService
    {
        return app(ReviewService::class);
    }

    private function set(GradingImage $image): AnnotationSet
    {
        return $image->currentAnnotationSet()->with('annotations')->firstOrFail();
    }

    /** @param  list<string>  $types */
    private function approved(array $types, array $fields = [], string $provider = 'openrouter'): GradingImage
    {
        $image = $this->photo($types, $fields, $provider);
        $this->review()->approve($image->id, $this->set($image)->id, User::factory()->create());

        return $image;
    }

    /**
     * Labelled and waiting for review.
     *
     * @param  list<string>  $types
     */
    private function photo(array $types, array $fields = [], string $provider = 'openrouter'): GradingImage
    {
        $image = GradingImage::factory()->train()->create([
            'status' => ImageStatus::NEEDS_REVIEW, 'orientation' => 1, 'device_key' => 'order-'.fake()->unique()->numberBetween(1000), ...$fields,
        ]);
        $batch = GradingBatch::factory()->create(['provider' => $provider, 'model_version' => 'model-x', 'prompt_version' => '1-2000px']);
        AnnotationSet::factory()->for($batch, 'batch')->create(['grading_image_id' => $image->id])->annotations()->createMany(array_map(
            fn (string $type): array => ['defect_type' => $type, 'x' => 0.1, 'y' => 0.2, 'width' => 0.2, 'height' => 0.4, 'confidence' => 0.6],
            $types,
        ));

        return $image;
    }
}
