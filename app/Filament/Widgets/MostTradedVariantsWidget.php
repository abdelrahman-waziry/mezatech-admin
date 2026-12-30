<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\TradeInRequests\TradeInRequestResource;
use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Models\TradeInRequest;
use Filament\Widgets\ChartWidget;

class MostTradedVariantsWidget extends ChartWidget
{
    use UsesDashboardPeriod;

    private const SHOWN = 8;

    protected ?string $heading = 'Most requested devices';

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '320px';

    public static function canView(): bool
    {
        return TradeInRequestResource::canViewAny();
    }

    protected function getData(): array
    {
        $devices = TradeInRequest::query()->with('variant:id,name')
            ->selectRaw('variant_id, device_type, device_name, COUNT(*) as requests')
            ->where('created_at', '>=', $this->periodStart())
            ->groupBy('variant_id', 'device_type', 'device_name')
            ->orderByDesc('requests')->orderBy('variant_id')->orderBy('device_name')
            ->limit(self::SHOWN)->get();

        return [
            'labels' => $devices->map(fn (TradeInRequest $row): string|array => $this->lines($row->variantDisplayName()))->all() ?: ['No requests in this period'],
            'datasets' => [[
                'label' => 'Requests',
                'data' => $devices->pluck('requests')->all() ?: [0],
                'backgroundColor' => '#257de0',
                'borderWidth' => 0,
                'borderRadius' => 4,
                'maxBarThickness' => 24,
            ]],
        ];
    }

    /** The chart cuts off long names, but shows a list as several lines. */
    private function lines(string $name): string|array
    {
        $lines = explode("\n", wordwrap($name, 28, "\n"));

        return count($lines) === 1 ? $name : $lines;
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]], 'y' => ['grid' => ['display' => false], 'ticks' => ['autoSkip' => false]]],
        ];
    }
}
