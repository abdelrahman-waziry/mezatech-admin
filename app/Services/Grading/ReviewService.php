<?php

namespace App\Services\Grading;

use App\Enums\Grading\AnnotationSource;
use App\Enums\Grading\DatasetSplit;
use App\Enums\Grading\ImageStatus;
use App\Enums\Grading\ReviewOutcome;
use App\Exceptions\Grading\ReviewConflictException;
use App\Models\Annotation;
use App\Models\AnnotationSet;
use App\Models\GradingImage;
use App\Models\GradingReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Hands out photos to reviewers one at a time, and stores what they decide. */
class ReviewService
{
    /** The photo this person already has, or the next free one. It is theirs for a few minutes. */
    public function claimNext(User $user): ?GradingImage
    {
        $mine = $this->reviewable()->where('locked_by', $user->id)->orderBy('id')->first();

        if ($mine !== null && $this->claim($mine, $user)) {
            return $mine->refresh();
        }

        // Someone else may take a candidate first. Then the next one is tried.
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $candidate = $this->candidate($user);

            if ($candidate === null) {
                return null;
            }

            if ($this->claim($candidate, $user)) {
                return $candidate->refresh();
            }
        }

        return null;
    }

    public function remaining(): int
    {
        return $this->reviewable()->count();
    }

    /**
     * Every remaining mark is right and nothing is missing.
     *
     * @param  list<int>  $removedIds  marks the reviewer took out
     *
     * @throws ReviewConflictException
     */
    public function approve(int $imageId, int $setId, User $user, array $removedIds = [], int $seconds = 0): GradingReview
    {
        return $this->decide(
            $imageId, $setId, $user, $removedIds === [] ? ReviewOutcome::APPROVED : ReviewOutcome::CORRECTED, $seconds, $removedIds,
        );
    }

    /**
     * Keeps the right marks, and passes the photo on so the missing ones can be drawn.
     *
     * @param  list<int>  $removedIds
     *
     * @throws ReviewConflictException
     */
    public function reportMissedDamage(int $imageId, int $setId, User $user, array $removedIds = [], int $seconds = 0): GradingReview
    {
        return $this->decide($imageId, $setId, $user, ReviewOutcome::MISSED_DAMAGE, $seconds, $removedIds);
    }

    /** @throws ReviewConflictException */
    public function skip(int $imageId, int $setId, User $user, string $reason, int $seconds = 0): GradingReview
    {
        return $this->decide($imageId, $setId, $user, ReviewOutcome::SKIPPED, $seconds, reason: $reason);
    }

    /**
     * Takes back a decision and gives the photo to the same person again.
     *
     * @throws ReviewConflictException when something has happened to the photo since
     */
    public function undo(int $reviewId, User $user): GradingImage
    {
        return DB::transaction(function () use ($reviewId, $user): GradingImage {
            $review = GradingReview::query()->whereKey($reviewId)->where('user_id', $user->id)->first();
            $image = $review ? GradingImage::query()->lockForUpdate()->find($review->grading_image_id) : null;

            // Read again now that the photo is locked: a second undo may have been faster.
            if ($image === null || ! GradingReview::query()->whereKey($reviewId)->exists()) {
                throw new ReviewConflictException('This decision was already undone.');
            }

            $currentSetId = $image->currentAnnotationSet()->value('id');

            if ($image->status !== $this->statusAfter($review->outcome)
                || $image->split === DatasetSplit::TEST
                || $currentSetId !== ($review->result_set_id ?? $review->reviewed_set_id)
                || $image->reviews()->where('id', '>', $review->id)->exists()) {
                throw new ReviewConflictException('This photo has changed since your decision, so it cannot be undone.');
            }

            $review->delete();
            if ($review->result_set_id !== null) {
                AnnotationSet::findOrFail($review->result_set_id)->delete();
                AnnotationSet::findOrFail($review->reviewed_set_id)->update(['is_current' => true]);
            }

            // Whatever they were looking at goes back to the others.
            GradingImage::query()->where('locked_by', $user->id)->update(['locked_by' => null, 'locked_until' => null]);
            $image->update([
                'status' => ImageStatus::NEEDS_REVIEW,
                'locked_by' => $user->id,
                'locked_until' => $this->lockEnd(),
            ]);

            return $image;
        });
    }

    /** @param  list<int>  $removedIds */
    private function decide(
        int $imageId,
        int $setId,
        User $user,
        ReviewOutcome $outcome,
        int $seconds,
        array $removedIds = [],
        ?string $reason = null,
    ): GradingReview {
        return DB::transaction(function () use ($imageId, $setId, $user, $outcome, $seconds, $removedIds, $reason): GradingReview {
            $image = GradingImage::query()->lockForUpdate()->findOrFail($imageId);
            $set = $image->currentAnnotationSet;

            if ($image->status !== ImageStatus::NEEDS_REVIEW
                || $image->split === DatasetSplit::TEST
                || $set?->id !== $setId
                || $set->source !== AnnotationSource::AI) {
                throw new ReviewConflictException('This photo was already decided. Your decision was not saved.');
            }

            // An expired lock is fine as long as nobody else has taken the photo.
            if ($image->locked_by !== $user->id && $image->locked_until?->isFuture()) {
                throw new ReviewConflictException('Your time on this photo ran out and someone else has it now. Your decision was not saved.');
            }

            $kept = $this->keptMarks($set, $removedIds);
            $result = null;

            if ($outcome !== ReviewOutcome::SKIPPED) {
                $set->update(['is_current' => false]);
                $result = $image->annotationSets()->create([
                    'source' => AnnotationSource::HUMAN,
                    'parent_id' => $set->id,
                    'created_by' => $user->id,
                    'is_current' => true,
                ]);
                $result->annotations()->createMany($kept->map->only([
                    'defect_type', 'x', 'y', 'width', 'height', 'polygon', 'confidence', 'note',
                ]));
            }

            $image->update(['status' => $this->statusAfter($outcome), 'locked_by' => null, 'locked_until' => null]);

            return $image->reviews()->create([
                'reviewed_set_id' => $set->id,
                'result_set_id' => $result?->id,
                'user_id' => $user->id,
                'outcome' => $outcome,
                'seconds_spent' => max(0, $seconds),
                'skip_reason' => $reason,
            ]);
        });
    }

    /**
     * @param  list<int>  $removedIds
     * @return Collection<int, Annotation>
     */
    private function keptMarks(AnnotationSet $set, array $removedIds): Collection
    {
        $marks = $set->annotations()->orderBy('id')->get();

        if (array_diff($removedIds, $marks->modelKeys()) !== []) {
            throw new ReviewConflictException('The marks on this photo have changed. Your decision was not saved.');
        }

        return $marks->except($removedIds)->values();
    }

    private function statusAfter(ReviewOutcome $outcome): ImageStatus
    {
        return match ($outcome) {
            ReviewOutcome::APPROVED, ReviewOutcome::CORRECTED => ImageStatus::REVIEWED,
            ReviewOutcome::MISSED_DAMAGE => ImageStatus::NEEDS_DRAWING,
            ReviewOutcome::SKIPPED => ImageStatus::SKIPPED,
        };
    }

    private function reviewable(): Builder
    {
        return GradingImage::query()
            ->where('status', ImageStatus::NEEDS_REVIEW)
            ->where(fn (Builder $query) => $query->whereNull('split')->orWhere('split', '!=', DatasetSplit::TEST))
            ->whereHas('currentAnnotationSet', fn (Builder $query) => $query->where('source', AnnotationSource::AI));
    }

    private function free(Builder $query): Builder
    {
        return $query->where(fn (Builder $query) => $query->whereNull('locked_until')->orWhere('locked_until', '<=', now()));
    }

    /** Lowest confidence first, with a photo without marks in every few: that is where missed damage hides. */
    private function candidate(User $user): ?GradingImage
    {
        $marked = fn (): ?GradingImage => $this->free($this->reviewable())
            ->whereHas('currentAnnotationSet.annotations')
            ->orderBy(Annotation::query()
                ->selectRaw('min(annotations.confidence)')
                ->join('annotation_sets', 'annotation_sets.id', '=', 'annotations.annotation_set_id')
                ->whereColumn('annotation_sets.grading_image_id', 'grading_images.id')
                ->where('annotation_sets.is_current', true))
            ->orderBy('id')
            ->first();
        $empty = fn (): ?GradingImage => $this->free($this->reviewable())
            ->whereDoesntHave('currentAnnotationSet.annotations')
            ->orderBy('id')
            ->first();

        $every = max(2, (int) config('grading.review.empty_photo_every'));
        $emptyIsDue = GradingReview::query()->where('user_id', $user->id)->count() % $every === $every - 1;

        return $emptyIsDue ? ($empty() ?? $marked()) : ($marked() ?? $empty());
    }

    /** One statement, so of two people asking for the same photo only one gets it. */
    private function claim(GradingImage $image, User $user): bool
    {
        GradingImage::query()
            ->whereKey($image->id)
            ->where('status', ImageStatus::NEEDS_REVIEW)
            ->where(fn (Builder $query) => $query
                ->where('locked_by', $user->id)
                ->orWhereNull('locked_until')
                ->orWhere('locked_until', '<=', now()))
            ->update(['locked_by' => $user->id, 'locked_until' => $this->lockEnd()]);

        // Not the number of updated rows: MySQL reports 0 when the values were the same already.
        return GradingImage::query()
            ->whereKey($image->id)
            ->where('status', ImageStatus::NEEDS_REVIEW)
            ->where('locked_by', $user->id)
            ->exists();
    }

    private function lockEnd(): \DateTimeInterface
    {
        return now()->addMinutes((int) config('grading.review.lock_minutes'));
    }
}
