<?php

namespace Tests\Feature;

use App\Models\CosmeticReport;
use App\Models\DiagnosticDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DiagnosticUploadTest extends TestCase
{
    use RefreshDatabase;

    private const DEVICE = '00008110-000A1B2C3D4E5F60';

    private const STATION_VIEWS = ['front_face', 'back_chassis', 'left_edge', 'right_edge', 'top_profile', 'port_detail'];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_a_normal_station_report_is_saved_with_all_six_photos(): void
    {
        $photo = 'data:image/jpeg;base64,'.base64_encode($this->image('jpeg', 64, 48));

        $this->send(array_fill_keys(self::STATION_VIEWS, $photo), [
            'timestamp' => '2026-12-28T10:00:00.000Z',
            'grade' => 'B',
            'label' => 'Good',
            'color' => '#00ff00',
            'description' => 'Light wear',
            'overall_score' => 82,
            'total_defects' => 2,
            'defect_summary' => ['scratch' => 2],
            'image_scores' => ['front_face' => 80],
        ])->assertCreated()->assertJsonStructure(['message', 'report_id']);

        $report = CosmeticReport::sole();
        $this->assertSame('B', $report->grade);
        $this->assertEqualsCanonicalizing(self::STATION_VIEWS, array_keys($report->images));
        $this->assertCount(6, Storage::disk('public')->allFiles('cosmetic/'.self::DEVICE));

        foreach ($report->images as $view => $url) {
            $this->assertMatchesRegularExpression(
                '#/storage/cosmetic/'.self::DEVICE.'/\d+_'.$view.'_[a-z0-9]{12}\.jpg$#',
                $url,
            );
            Storage::disk('public')->assertExists(substr($url, strpos($url, 'cosmetic/')));
        }
    }

    public function test_a_report_without_photos_is_saved(): void
    {
        $this->send(null)->assertCreated();
        $this->assertSame([], CosmeticReport::sole()->images);
    }

    #[DataProvider('imageTypes')]
    public function test_the_extension_comes_from_the_image_and_not_from_the_sender(string $format, string $extension): void
    {
        $this->send(['front_face' => 'data:image/php;base64,'.base64_encode($this->image($format))])->assertCreated();

        $files = Storage::disk('public')->allFiles();
        $this->assertCount(1, $files);
        $this->assertStringEndsWith('.'.$extension, $files[0]);
        $this->assertSame('image/'.$format, getimagesizefromstring(Storage::disk('public')->get($files[0]))['mime']);
    }

    public static function imageTypes(): array
    {
        return ['jpeg' => ['jpeg', 'jpg'], 'png' => ['png', 'png'], 'webp' => ['webp', 'webp']];
    }

    #[DataProvider('notImages')]
    public function test_anything_that_is_not_an_allowed_image_is_refused(string $data): void
    {
        $this->assertRefused($this->send(['front_face' => $data]), 'images.front_face');
    }

    public static function notImages(): array
    {
        return [
            'php' => ['data:image/php;base64,'.base64_encode('<?php echo 1;')],
            'html' => ['data:image/jpeg;base64,'.base64_encode('<html></html>')],
            'svg' => ['data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg"/>')],
            'bad base64' => ['data:image/jpeg;base64,***'],
            'jpeg header only' => [base64_encode("\xFF\xD8\xFF\xE0<?php echo 1;")],
            'empty' => ['data:image/jpeg;base64,'],
        ];
    }

    public function test_a_real_gif_is_refused(): void
    {
        $this->assertRefused($this->send(['front_face' => base64_encode($this->image('gif'))]), 'images.front_face');
    }

    public function test_an_image_that_is_not_text_is_refused(): void
    {
        $this->assertRefused($this->send(['front_face' => ['x']]), 'images.front_face');
    }

    public function test_one_bad_image_rejects_the_whole_report(): void
    {
        $this->assertRefused($this->send([
            'front_face' => base64_encode($this->image('jpeg')),
            'back_chassis' => base64_encode('not an image'),
        ]), 'images.back_chassis');
    }

    public function test_code_hidden_after_the_image_data_is_removed(): void
    {
        $this->send(['front_face' => base64_encode($this->image('jpeg').'<?php echo 1;')])->assertCreated();

        $this->assertStringNotContainsString('<?php', Storage::disk('public')->get(Storage::disk('public')->allFiles()[0]));
    }

    #[DataProvider('orientations')]
    public function test_rotation_is_applied_and_metadata_is_dropped(int $orientation, int $width, int $height, string $redCorner): void
    {
        // Red in the top left corner of the stored pixels, blue elsewhere.
        $this->send(['front_face' => base64_encode($this->jpegWithOrientation($orientation))])->assertCreated();

        $saved = Storage::disk('public')->get(Storage::disk('public')->allFiles()[0]);
        $image = imagecreatefromstring($saved);
        $this->assertSame([$width, $height], [imagesx($image), imagesy($image)]);
        $this->assertStringNotContainsString('Exif', $saved);

        $corners = [
            'top left' => [4, 4],
            'top right' => [$width - 5, 4],
            'bottom left' => [4, $height - 5],
            'bottom right' => [$width - 5, $height - 5],
        ];
        foreach ($corners as $name => [$x, $y]) {
            $red = (imagecolorat($image, $x, $y) >> 16) & 0xFF;
            $this->assertSame($name === $redCorner, $red > 128, "{$name} for orientation {$orientation}");
        }
    }

    public static function orientations(): array
    {
        return [
            'upright' => [1, 64, 32, 'top left'],
            'mirrored' => [2, 64, 32, 'top right'],
            'upside down' => [3, 64, 32, 'bottom right'],
            'flipped' => [4, 64, 32, 'bottom left'],
            'transposed' => [5, 32, 64, 'top left'],
            'on its side' => [6, 32, 64, 'top right'],
            'transversed' => [7, 32, 64, 'bottom right'],
            'on its other side' => [8, 32, 64, 'bottom left'],
        ];
    }

    #[DataProvider('badDeviceIds')]
    public function test_unsafe_device_ids_are_refused(mixed $id): void
    {
        $this->assertRefused(
            $this->send(['front_face' => base64_encode($this->image('jpeg'))], ['device_id' => $id]),
            'device_id',
        );
        $this->postJson('/api/v1/diagnostics/hardware', ['device_id' => $id])
            ->assertUnprocessable()->assertJsonValidationErrors('device_id');
        $this->assertDatabaseCount('hardware_reports', 0);
    }

    public static function badDeviceIds(): array
    {
        return [
            'path' => ['../elsewhere'],
            'slash' => ['abcdefgh/ijkl'],
            'dots' => ['........'],
            'newline' => ["abcd\nefgh"],
            'too short' => ['abc'],
            'too long' => [str_repeat('a', 65)],
            'array' => [['abcdefgh']],
        ];
    }

    #[DataProvider('goodDeviceIds')]
    public function test_real_device_id_formats_are_accepted(string $id): void
    {
        $this->send(null, ['device_id' => $id])->assertCreated();
        $this->postJson('/api/v1/diagnostics/hardware', ['device_id' => $id])->assertCreated();
        $this->assertSame($id, DiagnosticDevice::sole()->uuid);
    }

    public static function goodDeviceIds(): array
    {
        return [
            'new iPhone' => [self::DEVICE],
            'old iPhone' => [str_repeat('0a', 20)],
            'uuid' => ['3f2504e0-4f89-41d3-9a0c-0305e82c3301'],
        ];
    }

    #[DataProvider('badViews')]
    public function test_unsafe_view_names_are_refused(string $view): void
    {
        $this->assertRefused($this->send([$view => base64_encode($this->image('jpeg'))]), 'images');
    }

    public static function badViews(): array
    {
        return [
            'path' => ['a/../../../other/x'],
            'dots' => ['front.php'],
            'capitals' => ['Front'],
            'newline' => ["front\n"],
            'too long' => [str_repeat('a', 41)],
        ];
    }

    public function test_too_many_images_are_refused(): void
    {
        $photo = base64_encode($this->image('jpeg'));
        $views = array_map(fn (int $i) => "view_{$i}", range(1, 9));

        $this->assertRefused($this->send(array_fill_keys($views, $photo)), 'images');
        $this->send(array_fill_keys(array_slice($views, 0, 8), $photo))->assertCreated();
    }

    public function test_an_image_over_two_megabytes_is_refused(): void
    {
        $image = $this->image('jpeg');
        $limit = 2 * 1024 * 1024;

        $this->assertRefused($this->send(['front_face' => base64_encode(str_pad($image, $limit + 1, "\0"))]), 'images.front_face');
        $this->send(['front_face' => 'data:image/jpeg;base64,'.base64_encode(str_pad($image, $limit, "\0"))])->assertCreated();
    }

    public function test_an_image_with_huge_dimensions_is_refused_before_it_is_decoded(): void
    {
        // Only a PNG header claiming 50000 x 50000 pixels.
        $header = 'IHDR'.pack('NNCCCCC', 50000, 50000, 8, 2, 0, 0, 0);
        $png = "\x89PNG\r\n\x1a\n".pack('N', 13).$header.pack('N', crc32($header));

        $response = $this->send(['front_face' => base64_encode($png)]);

        $this->assertRefused($response, 'images.front_face');
        $response->assertJsonFragment(['images.front_face' => ['The image is larger than 6 megapixels.']]);
    }

    public function test_both_endpoints_share_a_limit_of_thirty_requests_a_minute(): void
    {
        for ($i = 0; $i < 15; $i++) {
            $this->send(null)->assertCreated();
            $this->postJson('/api/v1/diagnostics/hardware', ['device_id' => self::DEVICE])->assertCreated();
        }

        $this->send(null)->assertTooManyRequests();
        $this->postJson('/api/v1/diagnostics/hardware', ['device_id' => self::DEVICE])->assertTooManyRequests();

        $this->travel(61)->seconds();
        $this->send(null)->assertCreated();
    }

    private function send(?array $images, array $extra = []): TestResponse
    {
        return $this->postJson('/api/v1/diagnostics/cosmetic', [
            'device_id' => self::DEVICE,
            'images' => $images,
            ...$extra,
        ]);
    }

    /** Refused with an error for the field, and nothing left behind. */
    private function assertRefused(TestResponse $response, string $field): void
    {
        $response->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertDatabaseCount('cosmetic_reports', 0);
        $this->assertDatabaseCount('diagnostic_devices', 0);
    }

    private function image(string $format, int $width = 16, int $height = 16): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 0, 0, 255));
        imagefilledrectangle($image, 0, 0, intdiv($width, 4) - 1, intdiv($height, 2) - 1, imagecolorallocate($image, 255, 0, 0));

        ob_start();
        ('image'.$format)($image);

        return ob_get_clean();
    }

    private function jpegWithOrientation(int $orientation): string
    {
        $exif = "Exif\0\0MM\0*".pack('N', 8).pack('n', 1).pack('nnNnn', 0x0112, 3, 1, $orientation, 0).pack('N', 0);
        $jpeg = $this->image('jpeg', 64, 32);

        return "\xFF\xD8\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
    }
}
