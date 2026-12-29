<?php

namespace Tests\Feature;

use App\Enums\Grading\AnnotationSource;
use App\Enums\Grading\BatchItemStatus;
use App\Enums\Grading\BatchStatus;
use App\Enums\Grading\ImageStatus;
use App\Exceptions\Grading\InvalidMarksException;
use App\Jobs\LabelGradingImage;
use App\Jobs\ProcessAuditLog;
use App\Models\AnnotationSet;
use App\Models\GradingBatch;
use App\Models\GradingImage;
use App\Models\User;
use App\Services\Grading\BalancedPicker;
use App\Services\Grading\Contracts\DamageLabeler;
use App\Services\Grading\FakeDamageLabeler;
use App\Services\Grading\LabelingService;
use App\Services\Grading\MarkValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GradingLabellingTest extends TestCase
{
    use RefreshDatabase;

    private const MARK = ['defect_type' => 'crack', 'x' => 0.1, 'y' => 0.2, 'width' => 0.3, 'height' => 0.4, 'confidence' => 0.9];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('grading');
        // The database queue behaves like production: jobs wait for a worker.
        config(['queue.default' => 'database', 'audit.async' => true]);
    }

    public function test_fifty_photos_go_from_selected_to_ready_for_review(): void
    {
        $batch = $this->send($this->photos(50));

        $this->assertSame(BatchStatus::QUEUED, $batch->status);
        $this->assertSame(50, $batch->total);
        $this->assertSame(['fake', 'fake-1', '1'], [$batch->provider, $batch->model_version, $batch->prompt_version]);
        $this->assertSame(50, GradingImage::where('status', ImageStatus::QUEUED)->count());
        $this->assertSame(50, DB::table('jobs')->where('queue', 'grading')->count());

        $this->work();

        $batch->refresh();
        $this->assertSame([BatchStatus::COMPLETED, 50, 0], [$batch->status, $batch->processed, $batch->failed]);
        $this->assertSame(50, GradingImage::where('status', ImageStatus::NEEDS_REVIEW)->count());
        $this->assertSame(50, AnnotationSet::where(['source' => 'ai', 'is_current' => true])->count());
    }

    public function test_the_job_times_out_before_the_queue_would_start_it_again(): void
    {
        $this->assertLessThan(config('queue.connections.database.retry_after'), (new LabelGradingImage(1))->timeout);
        $this->assertLessThan(90, (new LabelGradingImage(1))->timeout);
    }

    public function test_the_normal_worker_leaves_labelling_jobs_alone(): void
    {
        $this->send($this->photos(1));

        Artisan::call('queue:work', ['--stop-when-empty' => true, '--sleep' => 0]);

        $this->assertSame(1, DB::table('jobs')->where('queue', 'grading')->count());
    }

    public function test_a_batch_over_the_limit_is_refused(): void
    {
        config(['grading.max_batch_size' => 3]);
        $photos = $this->photos(4);

        $this->assertThrows(fn () => $this->send($photos), ValidationException::class);
        $this->assertDatabaseCount('grading_batches', 0);
        $this->assertSame(4, GradingImage::where('status', ImageStatus::NEW)->count());

        $this->assertSame(3, $this->send($photos->take(3))->total);
    }

    public function test_test_photos_and_photos_already_sent_are_left_out(): void
    {
        $new = $this->photos(1)->first();
        $failed = $this->photos(1, ['status' => ImageStatus::FAILED])->first();
        $blocked = $this->photos(1, ['split' => 'test'])
            ->concat($this->photos(1, ['split' => 'test', 'status' => ImageStatus::FAILED]));
        foreach ([ImageStatus::QUEUED, ImageStatus::NEEDS_REVIEW, ImageStatus::NEEDS_DRAWING, ImageStatus::REVIEWED, ImageStatus::SKIPPED] as $status) {
            $blocked = $blocked->concat($this->photos(1, ['status' => $status]));
        }

        $blocked->each(fn (GradingImage $image) => $this->assertFalse($image->isSendable()));
        $batch = $this->send($blocked->concat([$new, $failed]));

        $this->assertEqualsCanonicalizing([$new->id, $failed->id], $batch->items->pluck('grading_image_id')->all());
        $this->assertThrows(fn () => $this->send($blocked), ValidationException::class);
        $this->assertDatabaseCount('grading_batches', 1);
    }

    public function test_the_job_refuses_a_photo_that_became_a_test_photo(): void
    {
        $photo = $this->photos(1)->first();
        $batch = $this->send(collect([$photo]));
        $photo->update(['split' => 'test']);

        $this->work();

        $this->assertDatabaseCount('annotation_sets', 0);
        $this->assertSame(ImageStatus::FAILED, $photo->fresh()->status);
        $this->assertSame(0, app(LabelingService::class)->retryFailed($batch->fresh()));
    }

    public function test_running_a_job_twice_does_not_create_two_sets(): void
    {
        $batch = $this->send($this->photos(1));
        $item = $batch->items->first();

        $this->runJob($item->id);
        $this->runJob($item->id);

        $this->assertDatabaseCount('annotation_sets', 1);
        $this->assertSame(1, $batch->fresh()->processed);
    }

    public function test_two_runs_at_the_same_time_do_not_create_two_sets(): void
    {
        $batch = $this->send($this->photos(1));
        $itemId = $batch->items->first()->id;

        // While the first run waits for its labeller, a second run starts and finishes.
        $this->labelWith(function () use ($itemId): array {
            $this->labelWith(fn (): array => [self::MARK]);
            $this->runJob($itemId);

            return [self::MARK, self::MARK];
        });
        $this->runJob($itemId);

        $this->assertDatabaseCount('annotation_sets', 1);
        $this->assertDatabaseCount('annotations', 1);
    }

    public function test_a_failure_is_recorded_and_only_failed_photos_are_retried(): void
    {
        $good = $this->photos(2);
        $bad = GradingImage::factory()->create();
        $batch = $this->send($good->concat([$bad]));

        $this->work(tries: 3);

        $batch->refresh();
        $this->assertSame([BatchStatus::FAILED, 3, 1], [$batch->status, $batch->processed, $batch->failed]);
        $this->assertSame(ImageStatus::FAILED, $bad->fresh()->status);
        $this->assertSame('The photo file is missing.', $batch->items()->where('status', BatchItemStatus::FAILED)->sole()->error);

        Storage::disk('grading')->put($bad->path, 'x');
        $this->assertSame(1, app(LabelingService::class)->retryFailed($batch));
        $this->assertSame([BatchStatus::PROCESSING, 0], [$batch->fresh()->status, $batch->fresh()->failed]);
        $this->assertSame(1, DB::table('jobs')->where('queue', 'grading')->count());

        $this->work();

        $this->assertSame([BatchStatus::COMPLETED, 3, 0], [$batch->fresh()->status, $batch->fresh()->processed, $batch->fresh()->failed]);
        $this->assertSame(ImageStatus::NEEDS_REVIEW, $bad->fresh()->status);
        $this->assertDatabaseCount('annotation_sets', 3);
        $this->assertSame(0, app(LabelingService::class)->retryFailed($batch->fresh()));
    }

    public function test_a_failed_photo_sent_again_elsewhere_is_not_retried(): void
    {
        $photo = GradingImage::factory()->create();
        $first = $this->send(collect([$photo]));
        $this->work(tries: 3);
        $this->send(collect([$photo->fresh()]));

        $this->assertSame(0, app(LabelingService::class)->retryFailed($first->fresh()));
    }

    public function test_unexpected_errors_are_not_shown_to_reviewers(): void
    {
        $batch = $this->send($this->photos(1));
        $this->labelWith(fn () => throw new \RuntimeException('SQLSTATE secret C:/path'));

        $this->work(tries: 3);

        $this->assertSame('Something went wrong. The details are in the application log.', $batch->items()->sole()->error);
    }

    #[DataProvider('badMarks')]
    public function test_bad_labeller_output_is_refused(mixed $marks): void
    {
        $photo = $this->photos(1)->first();
        $batch = $this->send(collect([$photo]));
        $this->labelWith(fn (): array => $marks);

        $this->work();

        $this->assertDatabaseCount('annotation_sets', 0);
        $this->assertDatabaseCount('annotations', 0);
        $this->assertSame(ImageStatus::FAILED, $photo->fresh()->status);
        $this->assertSame(1, $batch->fresh()->failed);
        // Not tried again: the answer would be the same.
        $this->assertSame(0, DB::table('jobs')->where('queue', 'grading')->count());
    }

    public static function badMarks(): array
    {
        $mark = self::MARK;

        return [
            'unknown type' => [[['defect_type' => 'rust'] + $mark]],
            'no type' => [[array_diff_key($mark, ['defect_type' => 1])]],
            'x below 0' => [[['x' => -0.1] + $mark]],
            'y above 1' => [[['y' => 1.1] + $mark]],
            'x as text' => [[['x' => '0.1'] + $mark]],
            'not a number' => [[['x' => NAN] + $mark]],
            'outside the photo' => [[['x' => 0.8] + $mark]],
            'empty box' => [[['width' => 0] + $mark]],
            'confidence above 1' => [[['confidence' => 90] + $mark]],
            'no confidence' => [[array_diff_key($mark, ['confidence' => 1])]],
            'polygon with two points' => [[$mark + ['polygon' => [[0, 0], [1, 1]]]]],
            'polygon outside' => [[$mark + ['polygon' => [[0, 0], [1, 1], [0, 2]]]]],
            'note that is not text' => [[$mark + ['note' => ['x']]]],
            'not a mark' => [['crack']],
            'not a list' => [['marks' => [$mark]]],
            'one bad among good' => [[$mark, ['x' => 5] + $mark]],
        ];
    }

    public function test_good_marks_are_kept_without_unknown_fields(): void
    {
        $polygon = [[0, 0], [1, 0.5], [0, 1]];
        $marks = (new MarkValidator)->validate([[...self::MARK, 'x' => 0.7, 'polygon' => $polygon, 'id' => 99]]);

        $this->assertSame($polygon, $marks[0]['polygon']);
        $this->assertArrayNotHasKey('id', $marks[0]);
        $this->assertSame([], (new MarkValidator)->validate([]));
        $this->assertThrows(fn () => (new MarkValidator)->validate(array_fill(0, 201, self::MARK)), InvalidMarksException::class);
    }

    public function test_the_fake_labeller_is_repeatable_valid_and_sometimes_finds_nothing(): void
    {
        $labeler = new FakeDamageLabeler;
        $results = $this->photos(200)->map(function (GradingImage $image) use ($labeler): int {
            $marks = $labeler->label($image);
            $this->assertSame($marks, $labeler->label($image->fresh()));

            return count((new MarkValidator)->validate($marks));
        });

        $clean = $results->filter(fn (int $count) => $count === 0)->count();
        $this->assertGreaterThan(20, $clean);
        $this->assertLessThan(90, $clean);
    }

    public function test_sending_and_retrying_are_written_to_the_audit_log(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $this->actingAs($user);
        request()->setLaravelSession(app('session.store'));

        $batch = app(LabelingService::class)->send($this->photos(1)->modelKeys(), $user);
        $batch->items()->update(['status' => BatchItemStatus::FAILED]);
        GradingImage::query()->update(['status' => ImageStatus::FAILED]);
        app(LabelingService::class)->retryFailed($batch);

        Queue::assertPushed(ProcessAuditLog::class, 2);
        Queue::assertPushedOn('grading', LabelGradingImage::class);
    }

    public function test_a_balanced_set_is_spread_over_models_angles_and_phones(): void
    {
        // One model has far more photos than the others.
        foreach (['a' => 30, 'b' => 6, 'c' => 6] as $model => $phones) {
            for ($phone = 0; $phone < $phones; $phone++) {
                foreach (['front', 'back'] as $angle) {
                    GradingImage::factory()->count(2)->create([
                        'device_model' => $model, 'angle' => $angle, 'device_key' => "{$model}{$phone}",
                    ]);
                }
            }
        }
        $test = GradingImage::factory()->test()->create(['device_model' => 'only-test']);
        $used = GradingImage::factory()->create(['device_model' => 'only-used', 'status' => ImageStatus::REVIEWED]);

        $picked = GradingImage::findMany(app(BalancedPicker::class)->pick(24));

        $this->assertCount(24, $picked);
        $this->assertSame(['a' => 8, 'b' => 8, 'c' => 8], $picked->countBy('device_model')->sortKeys()->all());
        foreach ($picked->groupBy(['device_model', 'angle'])->flatten(1) as $group) {
            $this->assertCount(4, $group);
            $this->assertCount(4, $group->unique('device_key'));
        }
        $this->assertFalse($picked->contains($test) || $picked->contains($used));
    }

    public function test_a_balanced_set_can_ask_for_more_than_there_is(): void
    {
        $photos = $this->photos(3, ['device_key' => null, 'device_model' => null]);

        $this->assertEqualsCanonicalizing($photos->modelKeys(), app(BalancedPicker::class)->pick(50));
        GradingImage::query()->update(['status' => ImageStatus::QUEUED]);
        $this->assertSame([], app(BalancedPicker::class)->pick(50));
    }

    public function test_samples_can_be_created_twice_and_cleared(): void
    {
        Storage::fake('grading_samples');
        $real = $this->photos(1)->first();

        $this->artisan('grading:samples', ['--phones' => 2])->assertSuccessful();
        $this->artisan('grading:samples', ['--phones' => 2])->assertSuccessful();
        $this->assertSame(9, GradingImage::count());
        $this->assertCount(7, Storage::disk('grading_samples')->allFiles());

        $batch = $this->send(GradingImage::where('disk', 'grading_samples')->get()->concat([$real]));
        $this->work(tries: 3);
        $this->assertSame([5, 1], [$batch->fresh()->total, $batch->fresh()->failed]);

        $this->artisan('grading:samples', ['--clear' => true])->assertSuccessful();
        $this->assertTrue(GradingImage::sole()->is($real));
        $this->assertSame(1, AnnotationSet::where('source', AnnotationSource::AI)->count());
        $this->assertSame([], Storage::disk('grading_samples')->allFiles());
        $this->assertSame(1, GradingBatch::count());
    }

    public function test_samples_are_refused_in_production(): void
    {
        $this->app['env'] = 'production';
        $this->artisan('grading:samples')->assertFailed();
        $this->assertSame(0, GradingImage::count());
    }

    /** @return Collection<int, GradingImage> photos whose files exist */
    private function photos(int $count, array $attributes = []): Collection
    {
        return GradingImage::factory()->count($count)->create($attributes)
            ->each(fn (GradingImage $image) => Storage::disk('grading')->put($image->path, 'x'));
    }

    private function send(Collection $photos): GradingBatch
    {
        return app(LabelingService::class)->send($photos->pluck('id')->all(), User::factory()->create());
    }

    private function runJob(int $itemId): void
    {
        $this->app->call([new LabelGradingImage($itemId), 'handle']);
    }

    /** Runs the grading worker until the queue is empty, moving time on so that retries are due. */
    private function work(int $tries = 1): void
    {
        for ($i = 0; $i < $tries; $i++) {
            Artisan::call('queue:work', ['--queue' => 'grading', '--stop-when-empty' => true, '--sleep' => 0]);
            if ($tries > 1) {
                $this->travel(2)->minutes();
            }
        }
    }

    /** Replaces the labeller, under the name the batches were sent with. */
    private function labelWith(callable $label): void
    {
        $this->app->bind(DamageLabeler::class, fn () => new class($label) implements DamageLabeler
        {
            public function __construct(private $label) {}

            public function provider(): string
            {
                return 'fake';
            }

            public function modelVersion(): string
            {
                return 'fake-1';
            }

            public function promptVersion(): string
            {
                return '1';
            }

            public function label(GradingImage $image): array
            {
                return ($this->label)();
            }
        });
    }
}
