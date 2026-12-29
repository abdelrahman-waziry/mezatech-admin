<?php

namespace App\Services\Grading;

use App\Enums\Audit\AuditAction;
use App\Enums\Grading\BatchItemStatus;
use App\Enums\Grading\BatchStatus;
use App\Enums\Grading\ImageStatus;
use App\Jobs\LabelGradingImage;
use App\Models\GradingBatch;
use App\Models\GradingBatchItem;
use App\Models\GradingImage;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\Grading\Contracts\DamageLabeler;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Sends photos for labelling, and sends failed ones again. */
class LabelingService
{
    public function __construct(
        private readonly DamageLabeler $labeler,
        private readonly AuditLogService $audit,
    ) {}

    /**
     * Test photos and photos that are already queued or labelled are left out.
     *
     * @param  list<int>  $imageIds
     *
     * @throws ValidationException when there are too many photos, or none that can be sent
     */
    public function send(array $imageIds, User $user): GradingBatch
    {
        $limit = (int) config('grading.max_batch_size');
        $imageIds = array_values(array_unique($imageIds));

        if (count($imageIds) > $limit) {
            throw ValidationException::withMessages(['photos' => "A batch can have at most {$limit} photos."]);
        }

        [$batch, $items] = DB::transaction(function () use ($imageIds, $user): array {
            // Locked, so two people sending the same photo cannot both queue it.
            $ids = GradingImage::query()
                ->whereKey($imageIds)
                ->sendable()
                ->orderBy('id')
                ->lockForUpdate()
                ->pluck('id');

            if ($ids->isEmpty()) {
                throw ValidationException::withMessages(['photos' => 'None of these photos can be sent for labelling.']);
            }

            $batch = GradingBatch::create([
                'created_by' => $user->id,
                'provider' => $this->labeler->provider(),
                'model_version' => $this->labeler->modelVersion(),
                'prompt_version' => $this->labeler->promptVersion(),
                'total' => $ids->count(),
            ]);

            $items = $ids->map(fn (int $id): GradingBatchItem => $batch->items()->create(['grading_image_id' => $id]));
            GradingImage::query()->whereKey($ids)->update(['status' => ImageStatus::QUEUED]);

            return [$batch, $items];
        });

        $items->each(fn (GradingBatchItem $item) => LabelGradingImage::dispatch($item->id));

        $this->audit->logResourceChange(AuditAction::SEND_GRADING_BATCH, 'GradingBatch', $batch->id, null, [
            'photos' => $items->count(),
            'provider' => $batch->provider,
        ]);

        return $batch->refresh();
    }

    /** Queues only the failed photos again. Returns how many. */
    public function retryFailed(GradingBatch $batch): int
    {
        $itemIds = DB::transaction(function () use ($batch): array {
            $items = $batch->items()
                ->where('status', BatchItemStatus::FAILED)
                // Not if the photo has been sent in a newer batch, or has become a test photo.
                ->whereHas('image', fn ($query) => $query->sendable()->where('status', ImageStatus::FAILED))
                ->lockForUpdate()
                ->get();

            GradingImage::query()->whereKey($items->pluck('grading_image_id'))->update(['status' => ImageStatus::QUEUED]);
            GradingBatchItem::query()->whereKey($items->modelKeys())->update(['status' => BatchItemStatus::QUEUED, 'error' => null]);
            $this->refreshProgress($batch);

            return $items->modelKeys();
        });

        foreach ($itemIds as $id) {
            LabelGradingImage::dispatch($id);
        }

        if ($itemIds !== []) {
            $this->audit->logResourceChange(AuditAction::RETRY_GRADING_BATCH, 'GradingBatch', $batch->id, null, [
                'photos' => count($itemIds),
            ]);
        }

        return count($itemIds);
    }

    /** Counted from the items every time, so running a job twice cannot skew it. */
    public function refreshProgress(GradingBatch $batch): void
    {
        DB::transaction(function () use ($batch): void {
            $locked = GradingBatch::query()->lockForUpdate()->findOrFail($batch->id);
            $counts = $locked->items()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

            $queued = (int) $counts->get(BatchItemStatus::QUEUED->value, 0);
            $labelled = (int) $counts->get(BatchItemStatus::LABELLED->value, 0);
            $failed = (int) $counts->get(BatchItemStatus::FAILED->value, 0);

            $locked->update([
                'processed' => $labelled + $failed,
                'failed' => $failed,
                'status' => match (true) {
                    $queued > 0 && $labelled + $failed === 0 => BatchStatus::QUEUED,
                    $queued > 0 => BatchStatus::PROCESSING,
                    $failed > 0 => BatchStatus::FAILED,
                    default => BatchStatus::COMPLETED,
                },
            ]);
        });
    }
}
