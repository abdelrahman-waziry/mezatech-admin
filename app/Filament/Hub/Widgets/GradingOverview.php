<?php

namespace App\Filament\Hub\Widgets;

use App\Enums\Grading\ImageStatus;
use App\Filament\Hub\Pages\ReviewGradingImages;
use App\Filament\Hub\Resources\GradingImages\GradingImageResource;
use App\Models\GradingImage;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Gate;

class GradingOverview extends StatsOverviewWidget
{
    protected ?string $heading = 'Cosmetic grading';

    protected ?string $pollingInterval = null;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return Gate::allows('viewAny', GradingImage::class);
    }

    protected function getStats(): array
    {
        $counts = GradingImage::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $photos = fn (ImageStatus $status): string => GradingImageResource::getUrl('index', ['tab' => $status->value]);
        $stat = fn (string $label, ImageStatus $status, ?string $url = null): Stat => Stat::make($label, number_format($counts->get($status->value, 0)))
            ->url($url ?? $photos($status));

        return [
            $stat('Waiting for review', ImageStatus::NEEDS_REVIEW, ReviewGradingImages::canAccess() ? ReviewGradingImages::getUrl() : null),
            $stat('Being labelled', ImageStatus::QUEUED),
            $stat('Labelling failed', ImageStatus::FAILED),
            $stat('Not sent yet', ImageStatus::NEW),
        ];
    }
}
