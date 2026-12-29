<?php

namespace Tests\Feature;

use App\Enums\Grading\ImageStatus;
use App\Models\Annotation;
use App\Models\AnnotationSet;
use App\Models\GradingImage;
use App\Models\User;
use App\Services\Grading\ReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GradingDrawingExportTest extends TestCase
{
    use RefreshDatabase;

    private const LIST = 'grading-exports/chosen-for-drawing-test.json';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_the_choice_is_balanced_across_sides_models_and_devices(): void
    {
        // Many photos of one model and one device, few of the others.
        foreach (range(1, 6) as $i) {
            $this->photo('front', 'common', 'order-1');
            $this->photo('back', 'common', 'order-1');
        }
        foreach (['front', 'back'] as $side) {
            $this->photo($side, 'rare', "order-rare-{$side}");
            $this->photo($side, 'other', "order-other-{$side}");
        }

        $images = collect($this->export(6)['images']);

        $this->assertEquals(['front' => 3, 'back' => 3], $images->countBy('angle')->all());
        $this->assertEquals(2, $images->where('device_model', 'rare')->count());
        $this->assertEquals(2, $images->where('device_model', 'other')->count());
        $this->assertCount(5, $images->unique('device_key'));
    }

    public function test_one_side_fills_up_when_the_other_runs_out(): void
    {
        $this->photo('front');
        $this->photos(5, 'back');

        $this->assertEquals(['front' => 1, 'back' => 3], collect($this->export(4)['images'])->countBy('angle')->all());
    }

    public function test_the_choice_is_repeatable_without_the_saved_list(): void
    {
        $this->photos(10, 'front');
        $this->photos(10, 'back');
        $first = $this->ids($this->export(8));

        $this->assertSame($first, $this->ids($this->export(8)));
        Storage::disk('local')->delete(self::LIST);
        $this->assertSame($first, $this->ids($this->export(8)));
    }

    public function test_earlier_choices_stay_when_more_are_added(): void
    {
        $this->photos(5, 'front');
        $this->photos(5, 'back');
        $first = $this->ids($this->export(6));

        // A later import brings photos that would otherwise have changed the choice.
        $this->photos(20, 'front');
        $this->photos(20, 'back');
        $more = $this->export(20);

        $this->assertSame($first, array_slice($this->ids($more), 0, 6));
        $this->assertCount(20, array_unique($this->ids($more)));
        $this->assertEquals(['front' => 10, 'back' => 10], collect($more['images'])->countBy('angle')->all());
        // Asking for fewer does not drop any.
        $this->assertSame($this->ids($more), $this->ids($this->export(3)));
    }

    public function test_only_usable_front_and_back_test_photos_are_chosen(): void
    {
        $good = $this->photo('front');
        $this->photo('left');
        $this->photo(null);
        $this->photo('front', fields: ['split' => 'train']);
        $this->photo('front', fields: ['split' => null]);
        $this->photo('front', fields: ['disk' => 'grading_samples']);
        $this->photo('front', fields: ['orientation' => null]);
        $this->photo('back', fields: ['width' => null]);

        $this->assertSame([$good->id], $this->ids($this->export(50)));
    }

    public function test_photos_that_miss_damage_are_exported_without_any_ai_marks(): void
    {
        $image = $this->photo('back', fields: ['split' => 'train', 'status' => ImageStatus::NEEDS_REVIEW]);
        $set = AnnotationSet::factory()->create(['grading_image_id' => $image->id]);
        Annotation::factory()->for($set, 'annotationSet')->create(['defect_type' => 'crack', 'confidence' => 0.77]);
        app(ReviewService::class)->reportMissedDamage($image->id, $set->id, User::factory()->create());
        $this->photo('back', fields: ['split' => 'train', 'status' => ImageStatus::REVIEWED]);

        $coco = $this->export(50, ['--split' => 'train', '--status' => 'needs_drawing']);

        $this->assertSame([$image->id], $this->ids($coco));
        $this->assertSame('missed_damage', $coco['images'][0]['review_outcome']);
        $this->assertSame([], $coco['annotations']);
        $this->assertStringNotContainsString('0.77', json_encode($coco));
        $this->assertStringNotContainsString('confidence', json_encode($coco));

        // It leaves the list once it no longer needs drawing.
        $image->update(['status' => ImageStatus::REVIEWED]);
        $this->artisan('grading:export-drawing', ['--split' => 'train', '--status' => 'needs_drawing'])->assertFailed();
    }

    public function test_a_chosen_test_photo_that_disappears_stops_the_export(): void
    {
        $image = $this->photo('front');
        $this->photo('back');
        $this->export(2);
        $list = Storage::disk('local')->get(self::LIST);
        $image->update(['split' => 'train']);

        $this->artisan('grading:export-drawing')->expectsOutputToContain('can no longer be used')->assertFailed();
        $this->assertSame($list, Storage::disk('local')->get(self::LIST));
    }

    public function test_a_damaged_list_is_not_replaced(): void
    {
        $this->photo('front');
        Storage::disk('local')->put(self::LIST, '{"photo_ids": [1,');

        $this->artisan('grading:export-drawing')->expectsOutputToContain('cannot be read')->assertFailed();
        $this->assertSame('{"photo_ids": [1,', Storage::disk('local')->get(self::LIST));
    }

    public function test_a_test_device_that_is_also_a_training_device_stops_the_export(): void
    {
        $this->photo('front', device: 'order-9');
        $this->photo('front', device: 'order-9', fields: ['split' => 'train']);

        $this->artisan('grading:export-drawing')->expectsOutputToContain('order-9')->assertFailed();
    }

    #[DataProvider('badOptions')]
    public function test_bad_options_are_refused(array $options): void
    {
        $this->photo('front');

        $this->artisan('grading:export-drawing', $options)->assertFailed();
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public static function badOptions(): array
    {
        return [
            [['--split' => 'holdout']],
            [['--split' => 'train']],
            [['--split' => 'train', '--status' => 'new']],
            [['--split' => 'test', '--status' => 'needs_drawing']],
            [['--count' => '0']],
            [['--count' => 'many']],
        ];
    }

    /** @return array<string, mixed> */
    private function export(int $count, array $options = []): array
    {
        // The folder is named after the time.
        $this->travel(1)->minutes();
        $this->artisan('grading:export-drawing', ['--count' => $count, ...$options])->assertSuccessful();
        $file = collect(Storage::disk('local')->allFiles('grading-exports'))->filter(fn (string $path): bool => basename($path) === 'to-draw.json')->sort()->last();

        return json_decode(Storage::disk('local')->get($file), true);
    }

    /** @return list<int> */
    private function ids(array $coco): array
    {
        return array_column($coco['images'], 'id');
    }

    private function photos(int $count, string $side): void
    {
        for ($i = 0; $i < $count; $i++) {
            $this->photo($side);
        }
    }

    private function photo(?string $side, string $model = 'iPhone 13', ?string $device = null, array $fields = []): GradingImage
    {
        return GradingImage::factory()->test()->create([
            'angle' => $side, 'device_model' => $model, 'orientation' => 1, 'device_key' => $device ?? 'order-'.fake()->unique()->uuid(), ...$fields,
        ]);
    }
}
