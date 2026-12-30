<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\TradeInRequests\TradeInRequestResource;
use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Models\PriceObservation;
use App\Models\TradeInRequest;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class TradeInTrend extends ChartWidget
{
    use UsesDashboardPeriod;

    /** These two pass the colour-blindness and contrast checks on light and dark. */
    private const COLORS = [TradeInRequest::PHONE => '#257de0', TradeInRequest::LAPTOP => '#e76624'];

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '280px';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return TradeInRequestResource::canViewAny();
    }

    public function getHeading(): string
    {
        return $this->days() === 90 ? 'Requests per week' : 'Requests per day';
    }

    protected function getData(): array
    {
        // Counted by day in Cairo, not by the server's day.
        $step = $this->days() === 90 ? 7 : 1;
        $today = now(PriceObservation::TIMEZONE)->startOfDay();
        $first = $today->copy()->subDays((int) ceil($this->days() / $step) * $step - 1);
        $labels = [];
        for ($day = $first->copy(); $day->lte($today); $day->addDays($step)) {
            $labels[] = $day->format('j M');
        }
        $counts = array_fill_keys(array_keys(self::COLORS), array_fill(0, count($labels), 0));

        $rows = TradeInRequest::query()->where('created_at', '>=', $first->copy()->utc())->toBase()->select('created_at', 'device_type')->cursor();
        foreach ($rows as $row) {
            $day = Carbon::parse($row->created_at, 'UTC')->setTimezone(PriceObservation::TIMEZONE)->startOfDay();
            // Rounded, because a day is 23 or 25 hours long when the clock changes.
            $slot = intdiv((int) round($first->diffInHours($day) / 24), $step);
            if (isset($counts[$row->device_type][$slot])) {
                $counts[$row->device_type][$slot]++;
            }
        }

        return [
            'labels' => $labels,
            'datasets' => array_map(fn (string $type): array => [
                'label' => $type === TradeInRequest::PHONE ? 'Phones' : 'Laptops',
                'data' => $counts[$type],
                'backgroundColor' => self::COLORS[$type],
                'borderWidth' => 0,
                'maxBarThickness' => 24,
            ], array_keys(self::COLORS)),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'interaction' => ['mode' => 'index', 'intersect' => false],
            'scales' => [
                'x' => ['stacked' => true, 'grid' => ['display' => false]],
                'y' => ['stacked' => true, 'beginAtZero' => true, 'ticks' => ['precision' => 0]],
            ],
        ];
    }
}
