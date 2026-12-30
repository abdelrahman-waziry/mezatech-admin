<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\AnalyticsEventResource;
use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Models\AnalyticsEvent;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class TradeInDemandChart extends ChartWidget
{
    use UsesDashboardPeriod;

    protected ?string $heading = 'Trade-ins started in the app, by model';

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return AnalyticsEventResource::canViewAny();
    }

    protected function getData(): array
    {
        $data = AnalyticsEvent::query()
            ->where('event_name', 'tradein_started')
            ->where('created_at', '>=', $this->periodStart())
            ->select('model', DB::raw('COUNT(*) as count'))
            ->groupBy('model')
            ->orderByDesc('count')
            ->limit(10)
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Started',
                    'data' => $data->pluck('count'),
                    'backgroundColor' => '#257de0',
                ],
            ],
            'labels' => $data->pluck('model'),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
