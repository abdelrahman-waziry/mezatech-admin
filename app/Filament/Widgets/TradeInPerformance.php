<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\TradeInRequests\TradeInRequestResource;
use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Models\TradeInRequest;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

/** Requests that came in during the chosen period, against the same number of days before it. */
class TradeInPerformance extends StatsOverviewWidget
{
    use UsesDashboardPeriod;

    protected ?string $pollingInterval = null;

    protected int|array|null $columns = ['md' => 2, 'xl' => 4];

    public static function canView(): bool
    {
        return TradeInRequestResource::canViewAny();
    }

    protected function getHeading(): ?string
    {
        return 'Trade-in results: '.lcfirst($this->periodLabel());
    }

    protected function getDescription(): ?string
    {
        return "Requests that came in during this period, compared with the {$this->days()} days before.";
    }

    protected function getStats(): array
    {
        $now = $this->totals($this->periodStart(), now()->addSecond());
        $before = $this->totals($this->previousStart(), $this->periodStart());

        return [
            $this->compared(Stat::make('Requests', number_format($now->total)), $now->total, $before->total),
            $this->rateStat($now, $before),
            $this->compared(Stat::make('Value of accepted offers', 'EGP '.number_format($now->won_value)), $now->won_value, $before->won_value),
            // More or less money per device is neither good nor bad, so it has no colour.
            $this->compared(Stat::make('Average offer', $now->average === null ? '-' : 'EGP '.number_format($now->average)), $now->average, $before->average, false),
        ];
    }

    private function rateStat(object $now, object $before): Stat
    {
        $answered = $now->won + $now->rejected;
        $stat = Stat::make('Acceptance rate', $answered === 0 ? '-' : round($now->won / $answered * 100).'%');
        if ($answered === 0) {
            return $stat->description('No answered requests yet')->color('gray');
        }
        $text = "{$now->won} of {$answered} answered";
        $answeredBefore = $before->won + $before->rejected;
        if ($answeredBefore === 0) {
            return $stat->description($text)->color('gray');
        }
        $points = (int) round($now->won / $answered * 100) - (int) round($before->won / $answeredBefore * 100);

        return $stat->description($text.', '.($points === 0 ? 'same as before' : ($points > 0 ? 'up ' : 'down ').abs($points).' points'))
            ->color($points === 0 ? 'gray' : ($points > 0 ? 'success' : 'danger'));
    }

    private function compared(Stat $stat, ?float $now, ?float $before, bool $upIsGood = true): Stat
    {
        if (! $before || $now === null) {
            return $stat->description('Nothing to compare with yet')->color('gray');
        }
        $change = (int) round(($now - $before) / $before * 100);
        if ($change === 0) {
            return $stat->description('Same as before')->color('gray');
        }

        return $stat->description(($change > 0 ? 'Up ' : 'Down ').number_format(abs($change)).'%')
            ->descriptionIcon($change > 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
            ->color(! $upIsGood ? 'gray' : ($change > 0 ? 'success' : 'danger'));
    }

    /** A closed request does not say how it ended, so it is counted as a request but not as an answer. */
    private function totals(Carbon $from, Carbon $to): object
    {
        $row = TradeInRequest::query()->where('created_at', '>=', $from)->where('created_at', '<', $to)->toBase()
            ->selectRaw('COUNT(*) as total, AVG(trade_in_quote) as average')
            ->selectRaw("SUM(CASE WHEN status IN ('accepted', 'confirmed') THEN 1 ELSE 0 END) as won")
            ->selectRaw("SUM(CASE WHEN status IN ('accepted', 'confirmed') THEN trade_in_quote ELSE 0 END) as won_value")
            ->selectRaw("SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected")->first();

        return (object) [
            'total' => (int) $row->total, 'won' => (int) $row->won, 'rejected' => (int) $row->rejected,
            'won_value' => (float) $row->won_value, 'average' => $row->average === null ? null : (float) $row->average,
        ];
    }
}
