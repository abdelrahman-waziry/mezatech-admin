<?php

namespace App\Filament\Hub\Pages;

use App\Exceptions\Grading\ReviewConflictException;
use App\Models\GradingImage;
use App\Models\GradingReview;
use App\Services\Grading\FakeDamageLabeler;
use App\Services\Grading\ReviewService;
use BackedEnum;
use Closure;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;

/** One photo at a time. There is no bulk approve on purpose. */
class ReviewGradingImages extends Page
{
    protected static ?string $slug = 'cosmetic-grading/review';

    protected static ?string $title = 'Review';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static \UnitEnum|string|null $navigationGroup = 'Cosmetic Grading';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.review-grading-images';

    #[Locked]
    public ?int $imageId = null;

    #[Locked]
    public ?int $setId = null;

    #[Locked]
    public int $startedAt = 0;

    #[Locked]
    public ?int $lastReviewId = null;

    /** Custom pages are open to everyone in the panel unless they say otherwise. */
    public static function canAccess(): bool
    {
        return Gate::allows('View:ReviewGradingImages') && Gate::allows('update', GradingImage::class);
    }

    public function mount(ReviewService $reviews): void
    {
        $this->show($reviews->claimNext(auth()->user()));
    }

    public function loadNext(ReviewService $reviews): void
    {
        abort_unless(static::canAccess(), 403);

        $this->show($reviews->claimNext(auth()->user()));
    }

    /** @param  array<mixed>  $removedIds */
    public function approve(ReviewService $reviews, int $imageId, array $removedIds = []): void
    {
        $this->decide($imageId, fn (): GradingReview => $reviews->approve(
            $this->imageId, $this->setId, auth()->user(), $this->ids($removedIds), $this->secondsSpent(),
        ));
    }

    /** @param  array<mixed>  $removedIds */
    public function missedDamage(ReviewService $reviews, int $imageId, array $removedIds = []): void
    {
        $this->decide($imageId, fn (): GradingReview => $reviews->reportMissedDamage(
            $this->imageId, $this->setId, auth()->user(), $this->ids($removedIds), $this->secondsSpent(),
        ));
    }

    public function skip(ReviewService $reviews, int $imageId, string $reason): void
    {
        abort_unless(array_key_exists($reason, config('grading.review.skip_reasons')), 422);

        $this->decide($imageId, fn (): GradingReview => $reviews->skip(
            $this->imageId, $this->setId, auth()->user(), $reason, $this->secondsSpent(),
        ));
    }

    public function undo(ReviewService $reviews): void
    {
        abort_unless(static::canAccess(), 403);

        if ($this->lastReviewId === null) {
            return;
        }

        try {
            $this->show($reviews->undo($this->lastReviewId, auth()->user()));
        } catch (ReviewConflictException $e) {
            Notification::make()->warning()->title('Could not undo')->body($e->getMessage())->send();
        }

        $this->lastReviewId = null;
    }

    protected function getViewData(): array
    {
        $image = $this->imageId === null ? null : GradingImage::with(['currentAnnotationSet.annotations', 'currentAnnotationSet.batch'])->find($this->imageId);

        return [
            'image' => $image,
            'marks' => $image?->currentAnnotationSet?->marksForScreen() ?? [],
            'isFake' => $image?->currentAnnotationSet?->batch?->provider === FakeDamageLabeler::PROVIDER,
            'remaining' => app(ReviewService::class)->remaining(),
            'skipReasons' => config('grading.review.skip_reasons'),
            'lastReview' => $this->lastReviewId === null ? null : GradingReview::find($this->lastReviewId),
        ];
    }

    /** @param  Closure(): GradingReview  $decision */
    private function decide(int $imageId, Closure $decision): void
    {
        abort_unless(static::canAccess(), 403);

        // A second press that arrives late must not decide the next photo, which nobody has looked at yet.
        if ($this->imageId === null || $imageId !== $this->imageId) {
            return;
        }

        try {
            $this->lastReviewId = $decision()->id;
        } catch (ReviewConflictException $e) {
            Notification::make()->warning()->title('Not saved')->body($e->getMessage())->persistent()->send();
        }

        $this->show(app(ReviewService::class)->claimNext(auth()->user()));
    }

    private function show(?GradingImage $image): void
    {
        $this->imageId = $image?->id;
        $this->setId = $image?->currentAnnotationSet()->value('id');
        $this->startedAt = now()->getTimestamp();
    }

    private function secondsSpent(): int
    {
        return max(0, now()->getTimestamp() - $this->startedAt);
    }

    /**
     * @param  array<mixed>  $ids
     * @return list<int>
     */
    private function ids(array $ids): array
    {
        abort_unless(array_filter($ids, 'is_int') === $ids, 422);

        return array_values(array_unique($ids));
    }
}
