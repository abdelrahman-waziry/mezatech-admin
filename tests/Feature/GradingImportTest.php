<?php

namespace Tests\Feature;

use App\Enums\Grading\DatasetSplit;
use App\Enums\Grading\ImageStatus;
use App\Models\GradingImage;
use App\Models\User;
use App\Services\Grading\DatasetRecord;
use App\Services\Grading\PhotoCopies;
use App\Services\Grading\ProductMatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GradingImportTest extends TestCase
{
    use RefreshDatabase;

    private const ROOT = 'data/v1';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('grading');
        Storage::fake('grading_derived');
        config(['grading.dataset_path' => self::ROOT.'/', 'filesystems.disks.grading.driver' => 'local']);
    }

    #[DataProvider('questions')]
    public function test_the_side_comes_from_the_form(?string $question, ?string $angle): void
    {
        $this->assertSame($angle, DatasetRecord::parse($this->line(['form_question' => $question]))->angle);
    }

    public static function questions(): array
    {
        return [
            ['Take a Photo for The front of Device', 'front'],
            ['Take a Photo for the back of Device', 'back'],
            ['Take a Photo for the up of Device', 'top'],
            ['Take a Photo for The top side frame of Device', 'top'],
            ['Take a Photo for The left side frame of Device', 'left'],
            ['Take a Photo for The Device', null],
            ['Payment Receipts', null],
            [null, null],
        ];
    }

    #[DataProvider('badRecords')]
    public function test_unusable_records_are_explained(array $change, string $reason): void
    {
        $this->assertSame($reason, DatasetRecord::parse($this->line($change)));
    }

    public static function badRecords(): array
    {
        return [
            [['duplicate_of' => 'x'], 'a duplicate of another photo'],
            [['path' => 'images/../secret.jpg'], 'the path is not usable'],
            [['path' => 'orders.jsonl.gz'], 'the path is not usable'],
            [['path' => 'images/apple/a.heic'], 'the file type is not supported'],
            [['split' => null], 'the split is unknown'],
            [['split' => 'holdout'], 'the split is unknown'],
            [['path' => null], 'the manifest line cannot be read'],
        ];
    }

    public function test_products_match_only_on_the_same_name(): void
    {
        $ids = [];
        foreach (['iPhone 16 Pro', 'iPhone 16', 'Galaxy S22', 'Galaxy S22+', 'Samsung Galaxy S25 Ultra ', 'Twin', 'twin'] as $name) {
            $ids[$name] = $this->product($name);
        }
        $match = fn (?string $brand, ?string $model): ?int => app(ProductMatcher::class)->match($brand, $model)['id'] ?? null;

        $this->assertSame($ids['iPhone 16 Pro'], $match('Apple', '16 Pro'));
        $this->assertSame($ids['iPhone 16'], $match('Apple', 'iPhone 16'));
        $this->assertSame($ids['iPhone 16'], $match('apple', 'Apple iphone-16'));
        $this->assertSame($ids['Galaxy S22'], $match('Samsung', 'Samsung S22'));
        $this->assertSame($ids['Galaxy S22+'], $match('Samsung', 'S22 Plus'));
        $this->assertSame($ids['Samsung Galaxy S25 Ultra '], $match('Samsung', 'Galaxy S25 Ultra'));
        foreach ([['Apple', '16 Pro Max'], ['Samsung', '16 Pro'], ['Other', 'twin'], [null, null], ['Apple', 'iPhone']] as [$brand, $model]) {
            $this->assertNull($match($brand, $model));
        }
    }

    public function test_a_dry_run_reports_and_saves_nothing(): void
    {
        $this->manifest([[], ['form_question' => 'Payment Receipts'], ['device_category' => 'laptop'], ['device_category' => null]], [['duplicate_of' => 'x']]);

        $this->artisan('grading:import', ['--dry-run' => true])
            ->expectsOutputToContain('1 photos of 1 devices')
            ->expectsOutputToContain('New: 1.')
            ->expectsOutputToContain('no side of the device was asked for')
            ->expectsOutputToContain('another kind of device: laptop')
            ->expectsOutputToContain('a duplicate of another photo')
            ->expectsOutputToContain('Nothing was saved')
            ->assertSuccessful();

        $this->assertDatabaseCount('grading_images', 0);
    }

    public function test_the_manifest_decides_model_device_side_and_split(): void
    {
        $product = $this->product('iPhone 13 Pro');
        $this->manifest([['device_model' => '13 pro', 'split' => 'test', 'exif_orientation' => 6, 'width' => 300, 'height' => 200]]);

        $this->artisan('grading:import')->assertSuccessful();

        $photo = GradingImage::sole();
        $this->assertSame(['grading', self::ROOT.'/images/apple/x/7/0.jpg', 'iPhone 13 Pro', $product, 'order-7', 'front', DatasetSplit::TEST, ImageStatus::NEW], [
            $photo->disk, $photo->path, $photo->device_model, $photo->product_id, $photo->device_key, $photo->angle, $photo->split, $photo->status,
        ]);
        $this->assertSame([6, 200, 300], [$photo->orientation, $photo->width, $photo->height]);
        $this->assertSame(GradingImage::hashPath('grading', $photo->path), $photo->path_hash);
        $this->assertFalse($photo->isSendable());
    }

    public function test_importing_twice_adds_nothing_and_keeps_all_work(): void
    {
        $this->manifest([[], []]);
        $this->artisan('grading:import')->assertSuccessful();
        $photo = GradingImage::orderBy('id')->first();
        $photo->update(['status' => ImageStatus::REVIEWED, 'split' => DatasetSplit::TEST]);

        $this->manifest([[], [], []]);
        $this->artisan('grading:import')->expectsOutputToContain('New: 1. Changed: 0. Already known: 2.')->assertSuccessful();

        $this->assertDatabaseCount('grading_images', 3);
        $this->assertSame([ImageStatus::REVIEWED, DatasetSplit::TEST], [$photo->fresh()->status, $photo->fresh()->split]);
    }

    public function test_the_import_can_be_narrowed_and_widened(): void
    {
        $this->manifest([[], [], ['form_question' => null], ['device_category' => 'tablet']]);

        $this->artisan('grading:import', ['--limit' => '1'])->assertSuccessful();
        $this->assertDatabaseCount('grading_images', 1);
        $this->artisan('grading:import', ['--category' => 'tablet'])->assertSuccessful();
        $this->assertDatabaseCount('grading_images', 2);
        $this->artisan('grading:import', ['--any-photo' => true])->assertSuccessful();
        $this->assertDatabaseCount('grading_images', 4);
        $this->artisan('grading:import', ['--limit' => 'many'])->assertFailed();
    }

    public function test_a_long_import_shows_progress(): void
    {
        $this->manifest(array_fill(0, 501, []));

        $this->artisan('grading:import')->expectsOutputToContain('500 photos so far')->assertSuccessful();
        $this->assertDatabaseCount('grading_images', 501);
    }

    public function test_a_missing_manifest_is_a_failure(): void
    {
        $this->artisan('grading:import')->expectsOutputToContain('The import stopped')->assertFailed();
    }

    public function test_a_stored_rotation_is_applied_to_the_copies(): void
    {
        $photo = $this->photo(600, 300);
        $photo->update(['orientation' => 6]);

        foreach (['review' => [300, 600], 'thumb' => [200, 400]] as $size => $expected) {
            $copy = Storage::disk('grading_derived')->get(app(PhotoCopies::class)->path($photo, $size));
            $this->assertSame($expected, array_slice(getimagesizefromstring($copy), 0, 2));
        }
    }

    public function test_missing_settings_are_named_and_nothing_is_contacted(): void
    {
        config(['filesystems.disks.grading' => ['driver' => 's3', 'key' => '', 'secret' => 'x', 'bucket' => 'b', 'endpoint' => 'https://example.test']]);

        $this->artisan('grading:import')->expectsOutputToContain('GRADING_R2_ACCESS_KEY_ID')->assertFailed();
    }

    public function test_the_bucket_disk_refuses_to_write_or_delete(): void
    {
        $config = require config_path('filesystems.php');
        $this->assertTrue($config['disks']['grading']['read-only']);
        $this->assertNotSame('public', $config['disks']['grading_derived']['visibility'] ?? null);

        Storage::disk('grading')->put('a.jpg', 'original');
        $disk = Storage::build(['driver' => 'local', 'root' => Storage::disk('grading')->path(''), 'read-only' => true, 'throw' => false]);

        $this->assertFalse($disk->put('a.jpg', 'changed'));
        $this->assertFalse($disk->delete('a.jpg'));
        $this->assertSame('original', $disk->get('a.jpg'));
    }

    public function test_copies_are_small_and_the_original_is_read_once(): void
    {
        $photo = $this->photo(1000, 500);
        $original = Storage::disk('grading')->get($photo->path);
        $copies = app(PhotoCopies::class);

        $review = $copies->path($photo, 'review');
        $this->assertSame($original, Storage::disk('grading')->get($photo->path));
        $this->assertSame([1000, 500], [$photo->fresh()->width, $photo->fresh()->height]);

        // The thumbnail comes from the review copy.
        Storage::disk('grading')->delete($photo->path);
        $thumb = $copies->path($photo, 'thumb');
        $size = getimagesizefromstring(Storage::disk('grading_derived')->get($thumb));
        $this->assertSame([400, 200], [$size[0], $size[1]]);
        $this->assertSame($review, $copies->path($photo, 'review'));
        $this->assertSame([], array_filter(Storage::disk('grading_derived')->allFiles(), fn (string $file): bool => str_ends_with($file, '.tmp')));
    }

    public function test_a_replaced_photo_gets_new_copies(): void
    {
        $photo = $this->photo();
        $before = app(PhotoCopies::class)->path($photo, 'thumb');
        $photo->update(['etag' => 'other']);

        $this->assertNotSame($before, app(PhotoCopies::class)->path($photo, 'thumb'));
    }

    public function test_the_route_serves_only_known_sizes_to_people_with_access(): void
    {
        Permission::findOrCreate('View:GradingImage', 'web');
        $photo = $this->photo(1000, 500);
        $url = fn (array $query): string => route('filament.hub.grading.photo', ['image' => $photo, ...$query]);

        $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate('editor', 'web')));
        $this->get($url(['size' => 'thumb']))->assertForbidden();
        $this->assertSame([], Storage::disk('grading_derived')->allFiles());

        $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate('editor', 'web'))->givePermissionTo('View:GradingImage'));
        $this->get($url(['size' => 'thumb']))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get($url([]))->assertOk();
        $this->get($url(['size' => 'original']))->assertNotFound();
        $this->get($url(['size' => ['thumb']]))->assertNotFound();
    }

    /** @param  list<array<string, mixed>>  ...$parts  what is different from a normal line */
    private function manifest(array ...$parts): void
    {
        $number = 0;
        foreach ($parts as $index => $records) {
            $lines = array_map(function (array $record) use (&$number): string {
                return $this->line(['path' => 'images/apple/x/7/'.$number++.'.jpg', ...$record]);
            }, $records);
            Storage::disk('grading')->put(sprintf('%s/manifest/part-%05d.jsonl.gz', self::ROOT, $index + 1), gzencode(implode("\n", $lines)."\n"));
        }
    }

    private function line(array $change = []): string
    {
        return json_encode([
            'path' => 'images/apple/x/7/a.jpg', 'order_id' => 7, 'device_brand' => 'Apple', 'device_category' => 'phone',
            'device_model' => 'iPhone 13', 'form_question' => 'Take a Photo for The front of Device', 'split' => 'train',
            'width' => 1536, 'height' => 2048, 'bytes' => 500000, 'sha256' => 'abc', 'exif_orientation' => 1, 'duplicate_of' => null,
            ...$change,
        ]);
    }

    private function photo(int $width = 60, int $height = 40): GradingImage
    {
        $photo = GradingImage::factory()->create(['width' => null, 'height' => null]);
        ob_start();
        imagejpeg(imagecreatetruecolor($width, $height));
        Storage::disk('grading')->put($photo->path, ob_get_clean());

        return $photo;
    }

    private function product(string $name): int
    {
        return DB::table('products')->insertGetId([
            'name' => $name, 'sku' => uniqid(), 'minimum_buying_price' => 0, 'waste_price' => 0,
        ]);
    }
}
