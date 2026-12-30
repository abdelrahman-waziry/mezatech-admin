<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\AnalyticsRequestResource;
use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Models\AnalyticsRequest;
use Filament\Widgets\ChartWidget;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;

class TrafficChart extends ChartWidget
{
    use UsesDashboardPeriod;

    protected ?string $heading = 'App requests per day';

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return AnalyticsRequestResource::canViewAny();
    }

    protected function getData(): array
    {
        $data = \Flowframe\Trend\Trend::model(AnalyticsRequest::class)
            ->between(
                start: $this->periodStart(),
                end: now(),
            )
            ->perDay()
            ->count();

        return [
            'datasets' => [
                [
                    'label' => 'Requests',
                    'data' => $data->map(fn (TrendValue $value) => $value->aggregate),
                ],
            ],
            'labels' => $data->map(fn (TrendValue $value) => $value->date),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
