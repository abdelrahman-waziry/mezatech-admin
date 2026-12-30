<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\TradeInRequests\TradeInRequestResource;
use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Models\TradeInRequest;
use Filament\Widgets\ChartWidget;

class TradeInStatusRatioWidget extends ChartWidget
{
    use UsesDashboardPeriod;

    private const STATUSES = ['pending' => 'Pending', 'accepted' => 'Accepted', 'confirmed' => 'Confirmed', 'rejected' => 'Rejected', 'closed' => 'Closed'];

    protected ?string $heading = 'Where these requests stand today';

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '320px';

    public static function canView(): bool
    {
        return TradeInRequestResource::canViewAny();
    }

    protected function getData(): array
    {
        $counts = TradeInRequest::query()->where('created_at', '>=', $this->periodStart())
            ->toBase()->selectRaw('status, COUNT(*) as requests')->groupBy('status')->pluck('requests', 'status');
        $counts = array_map(fn (string $status): int => (int) ($counts[$status] ?? 0), array_keys(self::STATUSES));

        return [
            'labels' => array_map(fn (string $label, int $count): string => "{$label} ({$count})", self::STATUSES, $counts),
            'datasets' => [[
                'label' => 'Requests',
                'data' => $counts,
                'backgroundColor' => '#257de0',
                'borderWidth' => 0,
                'borderRadius' => 4,
                'maxBarThickness' => 24,
            ]],
        ];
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
            'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]], 'y' => ['grid' => ['display' => false]]],
        ];
    }
}
