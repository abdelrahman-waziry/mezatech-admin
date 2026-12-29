<?php

namespace Tests\Feature;

use App\Enums\Grading\BatchItemStatus;
use App\Enums\Grading\ImageStatus;
use App\Exceptions\Grading\LabellingFailedException;
use App\Exceptions\Grading\LabellingRefusedException;
use App\Filament\Hub\Resources\GradingImages\GradingImageResource;
use App\Jobs\LabelGradingImage;
use App\Models\GradingBatch;
use App\Models\GradingImage;
use App\Models\User;
use App\Services\Grading\Contracts\DamageLabeler;
use App\Services\Grading\FakeDamageLabeler;
use App\Services\Grading\LabelerPhoto;
use App\Services\Grading\LabelerSpending;
use App\Services\Grading\LabelingService;
use App\Services\Grading\MarkValidator;
use App\Services\Grading\OpenRouterDamageLabeler;
use App\Services\Grading\TrialScorer;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** No test here may reach the real service: that would cost money. */
class GradingOpenRouterTest extends TestCase
{
    use RefreshDatabase;

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Storage::fake('local');
        Storage::fake('photos');
        config(['grading.openrouter.key' => 'test-key', 'grading.openrouter.model' => 'maker/model']);
        $this->folder = sys_get_temp_dir().DIRECTORY_SEPARATOR.'grading-trial-'.bin2hex(random_bytes(6));
        File::makeDirectory($this->folder);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    public function test_the_fake_labeller_is_used_unless_openrouter_is_named_exactly(): void
    {
        $this->assertSame('fake', config('grading.labeler'));
        foreach (['fake', null, '', 'OpenRouter', 'true'] as $name) {
            config(['grading.labeler' => $name]);
            $this->assertInstanceOf(FakeDamageLabeler::class, app(DamageLabeler::class));
        }

        config(['grading.labeler' => 'openrouter']);
        $labeler = app(DamageLabeler::class);
        $this->assertInstanceOf(OpenRouterDamageLabeler::class, $labeler);
        $this->assertSame('maker/model', $labeler->modelVersion());
    }

    public function test_the_request_asks_for_privacy_a_price_limit_and_a_fixed_format(): void
    {
        config(['grading.openrouter.longest_side' => 200]);
        $this->answer([]);

        $this->labeler()->labelBytes($this->jpeg(300, 150));

        Http::assertSent(function (Request $request): bool {
            $body = $request->data();
            $image = $body['messages'][1]['content'][1]['image_url']['url'];
            $size = getimagesizefromstring(base64_decode(substr($image, strlen('data:image/jpeg;base64,'))));
            $this->assertSame([200, 100, IMAGETYPE_JPEG], array_slice($size, 0, 3));
            $this->assertSame([true, 'deny', true, ['prompt' => 5, 'completion' => 25]], [
                $body['provider']['zdr'], $body['provider']['data_collection'], $body['provider']['require_parameters'], $body['provider']['max_price'],
            ]);
            $schema = $body['response_format']['json_schema'];
            $this->assertTrue($schema['strict']);
            $this->assertSame(['crack', 'scratch', 'dent'], $schema['schema']['properties']['marks']['items']['properties']['defect_type']['enum']);
            $this->assertArrayNotHasKey('reasoning', $body);

            return $request->url() === 'https://openrouter.ai/api/v1/chat/completions'
                && $request->hasHeader('Authorization', 'Bearer test-key')
                && ! $request->hasHeader('HTTP-Referer');
        });
    }

    public function test_only_a_model_named_as_an_exception_may_keep_photos(): void
    {
        $this->assertSame([], config('grading.openrouter.may_keep_photos'));

        foreach (['maker/model' => false, 'maker/other' => true, 'maker/model:free' => true] as $exception => $private) {
            config(['grading.openrouter.may_keep_photos' => [$exception]]);
            $this->answer([]);
            $this->labeler()->labelBytes($this->jpeg(300, 150));

            $provider = collect(Http::recorded())->last()[0]->data()['provider'];
            $this->assertSame($private, $provider['zdr'] ?? false);
            $this->assertSame($private ? 'deny' : 'allow', $provider['data_collection']);
        }
    }

    public function test_answers_become_valid_marks(): void
    {
        $this->answer([
            ['defect_type' => 'scratch', 'x_min' => 100, 'y_min' => 200, 'x_max' => 350, 'y_max' => 300, 'confidence' => 0.8],
            ['defect_type' => 'crack', 'x_min' => 1000, 'y_min' => 0, 'x_max' => 1000, 'y_max' => 1000, 'confidence' => 1],
        ]);

        $answer = $this->labeler()->labelBytes($this->jpeg());
        $marks = app(MarkValidator::class)->validate($answer['marks']);

        $this->assertSame([0.1, 0.2, 0.25, 0.1, 0.8], [$marks[0]['x'], $marks[0]['y'], $marks[0]['width'], $marks[0]['height'], $marks[0]['confidence']]);
        $this->assertSame([0.999, 0.001], [$marks[1]['x'], $marks[1]['width']]);
        $this->assertSame(0.0123, $answer['cost']);
    }

    #[DataProvider('badAnswers')]
    public function test_bad_answers_are_refused_without_another_try(array $body, int $status = 200): void
    {
        Http::fake(['openrouter.ai/*' => Http::response($body, $status)]);

        $this->assertThrows(fn () => $this->labeler()->labelBytes($this->jpeg()), LabellingRefusedException::class);
        Http::assertSentCount(1);
    }

    public static function badAnswers(): array
    {
        $mark = ['defect_type' => 'dent', 'x_min' => 1, 'y_min' => 1, 'x_max' => 9, 'y_max' => 9, 'confidence' => 0.5];
        $body = fn (mixed $content, string $reason = 'stop'): array => ['choices' => [['finish_reason' => $reason, 'message' => ['content' => is_string($content) ? $content : json_encode($content)]]]];

        return [
            'not json' => [$body('Sure! Here are the marks')],
            'no list' => [$body(['marks' => 'none'])],
            'empty object' => [[]],
            'outside the photo' => [$body(['marks' => [[...$mark, 'x_max' => 1001]]])],
            'inside out' => [$body(['marks' => [[...$mark, 'x_min' => 10]]])],
            'text as a number' => [$body(['marks' => [[...$mark, 'x_min' => '1']]])],
            'cut off' => [$body(['marks' => []], 'length')],
            'refused' => [$body(['marks' => []], 'content_filter')],
            'wrong key' => [['error' => ['code' => 401, 'message' => 'no']], 401],
            'no credit' => [['error' => ['code' => 402, 'message' => 'no']], 402],
            'no private provider' => [['error' => ['code' => 503, 'message' => 'no']], 503],
            'unknown model' => [['error' => ['code' => 400, 'message' => 'no']], 400],
        ];
    }

    #[DataProvider('passingProblems')]
    public function test_passing_problems_may_be_tried_again(array $body, int $status): void
    {
        Http::fake(['openrouter.ai/*' => Http::response($body, $status)]);

        try {
            $this->labeler()->labelBytes($this->jpeg());
            $this->fail('It should have failed.');
        } catch (LabellingFailedException $e) {
            $this->assertNotInstanceOf(LabellingRefusedException::class, $e);
        }
    }

    public static function passingProblems(): array
    {
        return [
            'too many requests' => [['error' => ['code' => 429, 'message' => 'slow down']], 429],
            'model down' => [['error' => ['code' => 502, 'message' => 'down']], 502],
            'overloaded' => [['error' => ['code' => 503, 'message' => 'busy', 'metadata' => ['error_type' => 'provider_overloaded']]], 503],
            'error inside a good response' => [['error' => ['code' => 502, 'message' => 'down']], 200],
        ];
    }

    public function test_a_failure_shows_and_logs_neither_the_key_nor_the_photo(): void
    {
        $logged = '';
        Log::listen(function ($message) use (&$logged): void {
            $logged .= $message->message.json_encode($message->context);
        });
        Http::fake(['openrouter.ai/*' => Http::response(['error' => ['code' => 401, 'message' => 'Invalid credentials']], 401)]);

        $this->assertThrows(
            fn () => $this->labeler()->labelBytes($this->jpeg()),
            fn (LabellingRefusedException $e): bool => ! str_contains($e->getMessage(), 'test-key'),
        );

        $this->assertStringContainsString('Invalid credentials', $logged);
        $this->assertStringNotContainsString('test-key', $logged);
        $this->assertStringNotContainsString('base64', $logged);
    }

    public function test_nothing_is_sent_without_a_key_or_a_model_or_a_readable_photo(): void
    {
        Http::fake();
        config(['grading.openrouter.key' => null]);
        $this->assertThrows(fn () => $this->labeler()->labelBytes($this->jpeg()), LabellingRefusedException::class);
        config(['grading.openrouter.key' => 'test-key']);
        $this->assertThrows(fn () => $this->labeler('')->labelBytes($this->jpeg()), LabellingRefusedException::class);
        $this->assertThrows(fn () => $this->labeler()->labelBytes('not a photo'), LabellingRefusedException::class);
        $this->assertThrows(fn () => $this->labeler()->label(new GradingImage(['disk' => 'photos', 'path' => 'gone.jpg'])), LabellingFailedException::class);

        Http::assertNothingSent();
        $this->assertDatabaseCount('grading_labeler_calls', 0);
    }

    public function test_the_daily_limit_stops_requests_before_they_are_sent(): void
    {
        $most = app(LabelerSpending::class)->mostPerCall();
        config(['grading.openrouter.daily_limit_usd' => $most * 1.05]);
        $this->answer([], cost: $most * 0.04);

        $this->labeler()->labelBytes($this->jpeg());
        $this->labeler()->labelBytes($this->jpeg());
        $this->assertThrows(fn () => $this->labeler()->labelBytes($this->jpeg()), LabellingRefusedException::class);
        Http::assertSentCount(2);

        $this->travel(1)->days();
        $this->labeler()->labelBytes($this->jpeg());
        Http::assertSentCount(3);
    }

    public function test_an_unknown_cost_counts_in_full_and_a_refused_request_is_free(): void
    {
        $spending = app(LabelerSpending::class);
        Http::fakeSequence('openrouter.ai/*')
            ->push(['error' => ['code' => 401]], 401)
            ->push(['error' => ['code' => 502]], 502)
            ->whenEmpty(fn () => throw new ConnectionException('timeout'));

        rescue(fn () => $this->labeler()->labelBytes($this->jpeg()), report: false);
        $this->assertEqualsWithDelta(0, $spending->today(), 1e-6);
        rescue(fn () => $this->labeler()->labelBytes($this->jpeg()), report: false);
        $this->assertEqualsWithDelta($spending->mostPerCall(), $spending->today(), 1e-6);
        $this->assertThrows(fn () => $this->labeler()->labelBytes($this->jpeg()), LabellingRefusedException::class);
        $this->assertEqualsWithDelta(2 * $spending->mostPerCall(), $spending->today(), 1e-6);
    }

    public function test_a_zero_or_broken_limit_blocks_everything(): void
    {
        Http::fake();
        foreach ([0, '', 'lots', -5] as $limit) {
            config(['grading.openrouter.daily_limit_usd' => $limit]);
            $this->assertThrows(fn () => $this->labeler()->labelBytes($this->jpeg()), LabellingRefusedException::class);
        }
        Http::assertNothingSent();
    }

    public function test_the_copy_that_leaves_is_upright_and_has_no_metadata(): void
    {
        // Stored on its side: the top left corner is red once it is turned.
        $source = imagecreatetruecolor(60, 40);
        imagefill($source, 0, 0, imagecolorallocate($source, 0, 0, 255));
        imagefilledrectangle($source, 0, 20, 29, 39, imagecolorallocate($source, 255, 0, 0));
        ob_start();
        imagejpeg($source, null, 95);
        $jpeg = ob_get_clean();
        $exif = "Exif\0\0MM\0*\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0\x06\0\0\0\0\0\0SECRET-IMEI";
        $jpeg = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);

        $copy = LabelerPhoto::prepare($jpeg, 2000);

        $this->assertSame([40, 60], LabelerPhoto::uprightSize($jpeg));
        $this->assertSame([40, 60], array_slice(getimagesizefromstring($copy), 0, 2));
        $this->assertGreaterThan(200, imagecolorat(imagecreatefromstring($copy), 5, 5) >> 16);
        $this->assertStringNotContainsString('SECRET-IMEI', $copy);
    }

    public function test_a_photo_that_does_not_fit_in_memory_is_refused_before_it_is_opened(): void
    {
        // Only the header is real: 60 megapixels in a file of a few bytes.
        $png = "\x89PNG\r\n\x1a\n".pack('N', 13).'IHDR'.pack('NNC5', 10000, 6001, 8, 2, 0, 0, 0).'0000';

        $this->assertThrows(fn () => LabelerPhoto::prepare($png, 2000), LabellingRefusedException::class, 'too large');
    }

    public function test_a_batch_is_labelled_through_openrouter(): void
    {
        config(['grading.labeler' => 'openrouter']);
        Queue::fake();
        $this->answer([['defect_type' => 'dent', 'x_min' => 10, 'y_min' => 10, 'x_max' => 90, 'y_max' => 90, 'confidence' => 0.6]]);
        $batch = $this->send();

        $this->runJob($batch);

        $this->assertSame(['openrouter', 'maker/model'], [$batch->provider, $batch->model_version]);
        $photo = GradingImage::sole();
        $this->assertSame(ImageStatus::NEEDS_REVIEW, $photo->status);
        $this->assertSame('dent', $photo->currentAnnotationSet->annotations->sole()->defect_type);
    }

    public function test_a_batch_sent_with_other_settings_is_never_processed(): void
    {
        Http::fake();
        Queue::fake();
        $batch = $this->send();
        config(['grading.labeler' => 'openrouter']);

        $this->runJob($batch);

        Http::assertNothingSent();
        $item = $batch->items()->sole();
        $this->assertSame(BatchItemStatus::FAILED, $item->status);
        $this->assertStringContainsString('new batch', $item->error);
        $this->assertTrue(GradingImage::sole()->isSendable());
    }

    public function test_the_screens_say_that_labelling_costs_money(): void
    {
        foreach (['ViewAny:GradingImage', 'View:GradingImage'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        Filament::setCurrentPanel(Filament::getPanel('hub'));
        $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate('editor', 'web'))->givePermissionTo(['ViewAny:GradingImage', 'View:GradingImage']));
        Http::fake();

        $this->get(GradingImageResource::getUrl())->assertOk()->assertDontSee('Paid labelling is on');
        config(['grading.labeler' => 'openrouter']);
        $this->get(GradingImageResource::getUrl())->assertOk()
            ->assertSee('Paid labelling is on')->assertSee('maker/model')->assertSee('$0.00 of $5.00');
    }

    public function test_the_comparison_sends_nothing_without_run(): void
    {
        Http::fake();
        $answers = $this->trial();

        $this->artisan('grading:compare-models', ['photos' => $this->folder, 'answers' => $answers, '--models' => 'a/one,b/two'])
            ->expectsOutputToContain('4 requests to send')
            ->expectsOutputToContain('Nothing was sent')
            ->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_the_comparison_scores_models_and_never_pays_twice(): void
    {
        $answers = $this->trial();
        Http::fake(['openrouter.ai/*' => fn (Request $request) => Http::response($this->body(
            // The first model is right about everything, the second marks damage on every photo in the wrong place.
            $request['model'] === 'a/one'
                ? (str_contains($this->colour($request), 'dark') ? [['defect_type' => 'scratch', 'x_min' => 100, 'y_min' => 100, 'x_max' => 300, 'y_max' => 300, 'confidence' => 0.9]] : [])
                : [['defect_type' => 'dent', 'x_min' => 700, 'y_min' => 700, 'x_max' => 900, 'y_max' => 900, 'confidence' => 0.9]],
        ))]);
        $command = ['photos' => $this->folder, 'answers' => $answers, '--models' => 'a/one,b/two', '--run' => true];

        $this->artisan('grading:compare-models', $command)
            ->expectsTable(['Model', 'Answered', 'Damage found', 'False marks', 'Right type', 'Box match', 'Clean phones flagged', 'Cost per photo', 'Time'], [
                ['a/one', '2 of 2', '1 of 1 (100%)', 0, '1 of 1 (100%)', '100%', '0 of 1 (0%)', '$0.0123', '0 s'],
                ['b/two', '2 of 2', '0 of 1 (0%)', 2, '-', '-', '1 of 1 (100%)', '$0.0123', '0 s'],
            ])->assertSuccessful();
        Http::assertSentCount(4);

        $this->artisan('grading:compare-models', $command)->expectsOutputToContain('0 requests to send, 4 already answered')->assertSuccessful();
        Http::assertSentCount(4);
    }

    public function test_the_comparison_stops_at_the_daily_limit(): void
    {
        config(['grading.openrouter.daily_limit_usd' => app(LabelerSpending::class)->mostPerCall() + 0.001]);
        $this->answer([]);

        $this->artisan('grading:compare-models', ['photos' => $this->folder, 'answers' => $this->trial(), '--models' => 'a/one,b/two', '--run' => true])
            ->expectsOutputToContain('daily limit')
            ->assertSuccessful();

        Http::assertSentCount(1);
    }

    #[DataProvider('badTrials')]
    public function test_a_wrong_answers_file_is_explained(callable $change, string $message): void
    {
        Http::fake();
        $answers = $this->trial($change);

        $this->artisan('grading:compare-models', ['photos' => $this->folder, 'answers' => $answers, '--models' => 'a/one', '--run' => true])
            ->expectsOutputToContain($message)->assertFailed();
        Http::assertNothingSent();
    }

    public static function badTrials(): array
    {
        return [
            'unknown type' => [fn (array $coco) => [...$coco, 'categories' => [['id' => 5, 'name' => 'stain']]], 'unknown damage type "stain"'],
            'wrong size' => [function (array $coco) {
                $coco['images'][0]['width'] = 7;

                return $coco;
            }, 'is not 100 by 200'],
            'outside the folder' => [function (array $coco) {
                $coco['images'][0]['file_name'] = '../secret.jpg';

                return $coco;
            }, 'not in the photo folder'],
            'not coco' => [fn (array $coco) => ['hello' => 1], 'not a COCO file'],
        ];
    }

    public function test_each_piece_of_damage_and_each_mark_counts_once(): void
    {
        $box = fn (float $x, string $type = 'dent'): array => ['defect_type' => $type, 'x' => $x, 'y' => 0.1, 'width' => 0.2, 'height' => 0.2];

        $score = TrialScorer::score([[[$box(0.1), $box(0.6)], [$box(0.1), $box(0.12), $box(0.6, 'crack')]], [[], []]]);

        $this->assertSame([2, 2, 1, 1, 1, 0], [$score['damage'], $score['found'], $score['false_marks'], $score['right_type'], $score['clean'], $score['clean_flagged']]);
    }

    private function labeler(string $model = 'maker/model'): OpenRouterDamageLabeler
    {
        return app(OpenRouterDamageLabeler::class, ['model' => $model]);
    }

    private function answer(array $marks, float $cost = 0.0123): void
    {
        Http::fake(['openrouter.ai/*' => Http::response($this->body($marks, $cost))]);
    }

    private function body(array $marks, float $cost = 0.0123): array
    {
        return [
            'choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode(['marks' => $marks])]]],
            'usage' => ['cost' => $cost, 'prompt_tokens' => 1500, 'completion_tokens' => 80],
        ];
    }

    private function jpeg(int $width = 100, int $height = 200, int $shade = 200): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefilledrectangle($image, 0, 0, $width, $height, imagecolorallocate($image, $shade, $shade, $shade));
        ob_start();
        imagejpeg($image);

        return ob_get_clean();
    }

    private function colour(Request $request): string
    {
        $photo = base64_decode(explode(',', $request['messages'][1]['content'][1]['image_url']['url'])[1]);

        return (imagecolorat(imagecreatefromstring($photo), 1, 1) & 0xFF) < 100 ? 'dark' : 'light';
    }

    /** One damaged phone and one clean one. */
    private function trial(?callable $change = null): string
    {
        File::put($this->folder.'/damaged.jpg', $this->jpeg(shade: 20));
        File::put($this->folder.'/clean.jpg', $this->jpeg(shade: 220));
        $coco = [
            'images' => [
                ['id' => 1, 'file_name' => 'damaged.jpg', 'width' => 100, 'height' => 200],
                ['id' => 2, 'file_name' => 'clean.jpg', 'width' => 100, 'height' => 200],
            ],
            'categories' => [['id' => 5, 'name' => 'Scratch']],
            'annotations' => [['id' => 1, 'image_id' => 1, 'category_id' => 5, 'bbox' => [10, 20, 20, 40]]],
        ];
        File::put($this->folder.'/answers.json', json_encode($change ? $change($coco) : $coco));

        return $this->folder.'/answers.json';
    }

    private function send(): GradingBatch
    {
        Storage::disk('photos')->put('a.jpg', $this->jpeg());
        $photo = GradingImage::factory()->create(['disk' => 'photos', 'path' => 'a.jpg']);

        return app(LabelingService::class)->send([$photo->id], User::factory()->create());
    }

    private function runJob(GradingBatch $batch): void
    {
        $job = (new LabelGradingImage($batch->items()->sole()->id))->withFakeQueueInteractions();
        app()->call([$job, 'handle']);
        if ($job->job->hasFailed()) {
            $job->failed($job->job->failedWith);
        }
    }
}
