<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\AnalyticsRequestResource;
use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Models\AnalyticsRequest;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AnalyticsStatsOverview extends BaseWidget
{
    use UsesDashboardPeriod;

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return AnalyticsRequestResource::canViewAny();
    }

    protected function getStats(): array
    {
        $row = AnalyticsRequest::query()->where('created_at', '>=', $this->periodStart())->toBase()
            ->selectRaw('COUNT(*) as total, AVG(duration_ms) as duration, SUM(CASE WHEN status >= 400 THEN 1 ELSE 0 END) as failed')->first();
        $rate = $row->total > 0 ? $row->failed / $row->total * 100 : null;

        return [
            Stat::make('App requests', number_format($row->total))->description($this->periodLabel()),
            Stat::make('Average response time', $row->duration === null ? '-' : number_format((float) $row->duration).' ms')->description($this->periodLabel()),
            Stat::make('Failed requests', $rate === null ? '-' : number_format($rate, 1).'%')
                ->description(number_format((int) $row->failed).' ended in an error')
                ->color($rate > 1 ? 'danger' : 'gray'),
        ];
    }
}
