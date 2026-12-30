<?php

namespace Tests\Feature;

use App\Enums\Grading\ImageStatus;
use App\Models\AnnotationSet;
use App\Models\GradingBatch;
use App\Models\GradingImage;
use App\Models\User;
use App\Services\Grading\ReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GradingExportApiTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'a-key-that-is-long-enough-to-be-accepted';

    private const LABELS = '/api/v1/grading/export/labels';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['grading.export_key' => self::KEY]);
    }

    public function test_the_labels_match_their_version_and_the_command(): void
    {
        $image = $this->reviewed();
        $this->artisan('grading:export')->assertSuccessful();
        $file = collect(Storage::disk('local')->allFiles())->first(fn (string $path): bool => str_ends_with($path, 'annotations.json'));

        $answer = $this->withToken(self::KEY)->getJson(self::LABELS)->assertOk();

        $this->assertSame(Storage::disk('local')->get($file), $answer->json('annotations'));
        $this->assertSame(hash('sha256', $answer->json('annotations')), $answer->json('summary.data_version'));
        $this->assertSame([$image->id], array_column(json_decode($answer->json('annotations'), true)['images'], 'id'));
        $this->assertStringContainsString('no-store', $answer->headers->get('Cache-Control'));
    }

    public function test_it_changes_and_writes_nothing(): void
    {
        $image = $this->reviewed();
        $before = $image->fresh()->toArray();

        $this->withToken(self::KEY)->getJson(self::LABELS)->assertOk();

        $this->assertSame($before, $image->fresh()->toArray());
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->withToken(self::KEY)->postJson(self::LABELS)->assertStatus(405);
    }

    #[DataProvider('wrongKeys')]
    public function test_a_wrong_key_gets_nothing(?string $sent, ?string $set): void
    {
        config(['grading.export_key' => $set]);
        $this->reviewed();

        foreach ([self::LABELS, '/api/v1/grading/export/drawing/test'] as $url) {
            $request = $sent === null ? $this : $this->withToken($sent);
            $request->getJson($url)->assertUnauthorized()->assertExactJson(['message' => 'Unauthenticated.']);
        }
    }

    public static function wrongKeys(): array
    {
        return [
            'none sent' => [null, self::KEY],
            'another' => [self::KEY.'x', self::KEY],
            'not set on the server' => ['', null],
            'empty on the server' => ['', ''],
            'too short' => ['short', 'short'],
        ];
    }

    public function test_an_admin_login_is_not_enough(): void
    {
        $this->actingAs(User::factory()->create())->getJson(self::LABELS)->assertUnauthorized();
        $this->getJson(self::LABELS.'?key='.self::KEY)->assertUnauthorized();
    }

    public function test_untrustworthy_data_is_refused_with_the_reason(): void
    {
        $this->reviewed(['device_key' => 'order-9']);
        GradingImage::factory()->test()->create(['device_key' => 'order-9']);

        $answer = $this->withToken(self::KEY)->getJson(self::LABELS)->assertStatus(409);

        $this->assertStringContainsString('order-9', $answer->json('message'));
    }

    public function test_the_newest_drawing_list_is_sent_and_nothing_is_chosen(): void
    {
        $url = '/api/v1/grading/export/drawing/test';
        $this->withToken(self::KEY)->getJson($url)->assertNotFound();

        GradingImage::factory()->count(3)->test()->create(['angle' => 'front', 'orientation' => 1]);
        $this->artisan('grading:export-drawing', ['--count' => 1])->assertSuccessful();
        $this->travel(1)->minutes();
        $this->artisan('grading:export-drawing', ['--count' => 2])->assertSuccessful();
        $files = Storage::disk('local')->allFiles();

        $answer = $this->withToken(self::KEY)->getJson($url)->assertOk();

        $this->assertCount(2, json_decode($answer->json('to_draw'), true)['images']);
        $this->assertStringStartsWith('drawing-test-', $answer->json('name'));
        $this->assertSame($files, Storage::disk('local')->allFiles());
        $this->withToken(self::KEY)->getJson('/api/v1/grading/export/drawing/train')->assertNotFound();
        $this->withToken(self::KEY)->getJson('/api/v1/grading/export/drawing/..')->assertNotFound();
    }

    public function test_requests_are_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->withToken('wrong')->getJson(self::LABELS)->assertUnauthorized();
        }

        $this->withToken(self::KEY)->getJson(self::LABELS)->assertTooManyRequests();
    }

    private function reviewed(array $fields = []): GradingImage
    {
        $image = GradingImage::factory()->train()->create(['status' => ImageStatus::NEEDS_REVIEW, 'orientation' => 1, ...$fields]);
        $set = AnnotationSet::factory()->for(GradingBatch::factory()->create(['provider' => 'openrouter']), 'batch')->create(['grading_image_id' => $image->id]);
        $set->annotations()->create(['defect_type' => 'crack', 'x' => 0.1, 'y' => 0.2, 'width' => 0.2, 'height' => 0.4, 'confidence' => 0.6]);
        app(ReviewService::class)->approve($image->id, $set->id, User::factory()->create());

        return $image;
    }
}
