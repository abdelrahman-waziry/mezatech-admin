<?php

namespace App\Jobs;

use App\Enums\Grading\AnnotationSource;
use App\Enums\Grading\BatchItemStatus;
use App\Enums\Grading\DatasetSplit;
use App\Enums\Grading\ImageStatus;
use App\Exceptions\Grading\LabellingFailedException;
use App\Exceptions\Grading\LabellingRefusedException;
use App\Models\GradingBatchItem;
use App\Models\GradingImage;
use App\Services\Grading\Contracts\DamageLabeler;
use App\Services\Grading\LabelingService;
use App\Services\Grading\MarkValidator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/** Labels one photo. Safe to run twice: only the first run stores a set. */
class LabelGradingImage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Below DB_QUEUE_RETRY_AFTER (90 by default, 660 in production), so a slow job is never started twice. */
    public int $timeout = 60;

    /** @var list<int> */
    public array $backoff = [10, 60];

    public function __construct(public readonly int $itemId)
    {
        $this->onQueue('grading');
    }

    public function handle(DamageLabeler $labeler, MarkValidator $validator, LabelingService $service): void
    {
        $item = GradingBatchItem::with(['image', 'batch'])->find($this->itemId);

        if ($item?->status !== BatchItemStatus::QUEUED) {
            return;
        }

        if ($item->image->split === DatasetSplit::TEST) {
            $this->fail(new LabellingFailedException('Test photos are never sent to a labeller.'));

            return;
        }

        // The settings may have changed since. A free test batch must never turn into a paid one.
        $batch = $item->batch;
        if ([$batch->provider, $batch->model_version, $batch->prompt_version] !== [$labeler->provider(), $labeler->modelVersion(), $labeler->promptVersion()]) {
            $this->fail(new LabellingFailedException('The labeller has changed since this batch was sent. Send the photo in a new batch.'));

            return;
        }

        try {
            $marks = $validator->validate($labeler->label($item->image));
        } catch (LabellingRefusedException $e) {
            // Trying again would not help, and may cost money.
            $this->fail($e);

            return;
        }

        DB::transaction(function () use ($marks): void {
            // Another run of this job may have finished while the labeller was working.
            $item = GradingBatchItem::query()->lockForUpdate()->findOrFail($this->itemId);
            if ($item->status !== BatchItemStatus::QUEUED) {
                return;
            }

            $image = GradingImage::query()->lockForUpdate()->findOrFail($item->grading_image_id);
            $image->annotationSets()->where('is_current', true)->update(['is_current' => false]);
            $image->annotationSets()->create([
                'grading_batch_id' => $item->grading_batch_id,
                'source' => AnnotationSource::AI,
                'is_current' => true,
            ])->annotations()->createMany($marks);

            $image->update(['status' => ImageStatus::NEEDS_REVIEW]);
            $item->update(['status' => BatchItemStatus::LABELLED, 'error' => null]);
        });

        $service->refreshProgress($item->batch);
    }

    public function failed(?Throwable $e): void
    {
        $item = GradingBatchItem::with('batch')->find($this->itemId);

        if ($item?->status !== BatchItemStatus::QUEUED) {
            return;
        }

        DB::transaction(function () use ($item, $e): void {
            $item->update([
                'status' => BatchItemStatus::FAILED,
                // Other messages can hold SQL or file paths. The queue worker logs those.
                'error' => $e instanceof LabellingFailedException
                    ? Str::limit($e->getMessage(), 250)
                    : 'Something went wrong. The details are in the application log.',
            ]);
            GradingImage::query()
                ->whereKey($item->grading_image_id)
                ->where('status', ImageStatus::QUEUED)
                ->update(['status' => ImageStatus::FAILED]);
        });

        app(LabelingService::class)->refreshProgress($item->batch);
    }
}
