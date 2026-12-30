<?php

namespace App\Filament\Widgets;

use App\Enums\RequestAttention;
use App\Filament\Resources\LaptopModels\LaptopModelResource;
use App\Filament\Resources\LaptopPriceRules\LaptopPriceRuleResource;
use App\Filament\Resources\TradeInRequests\TradeInRequestResource;
use App\Models\LaptopModel;
use App\Models\LaptopPriceRule;
use App\Models\TradeInRequest;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

/** What waits for somebody right now, whatever period is chosen. Each request number opens exactly what it counts. */
class TradeInAttention extends StatsOverviewWidget
{
    private const LATE_DAYS = 2;

    protected ?string $heading = 'Needs attention now';

    protected ?string $description = 'Click a card to see the details.';

    protected ?string $pollingInterval = '60s';

    protected int|array|null $columns = ['md' => 2, 'xl' => 3];

    public static function canView(): bool
    {
        return TradeInRequestResource::canViewAny();
    }

    protected function getStats(): array
    {
        $stats = array_map($this->requestStat(...), RequestAttention::cases());
        if (LaptopPriceRuleResource::canViewAny() && LaptopModelResource::canViewAny()) {
            $stats[] = $this->missingPrices();
        }

        return $stats;
    }

    private function requestStat(RequestAttention $kind): Stat
    {
        $row = $kind->apply(TradeInRequest::query())->toBase()
            ->selectRaw('COUNT(*) as total, MIN(created_at) as oldest, SUM(trade_in_quote) as value')->first();
        $count = (int) $row->total;
        $stat = Stat::make($kind->label(), number_format($count))
            ->url(TradeInRequestResource::getUrl('index', ['filters' => ['attention' => ['value' => $kind->value]]]));
        if ($count === 0) {
            return $stat->description('Nothing waiting')->color('gray');
        }

        $oldest = Carbon::parse($row->oldest, 'UTC');
        $value = 'Worth EGP '.number_format((float) $row->value);

        return match ($kind) {
            RequestAttention::PHONES_TO_ANSWER, RequestAttention::LAPTOPS_TO_PRICE => $stat
                ->description('Oldest came in '.$oldest->diffForHumans())
                ->color($oldest->lt(now()->subDays(self::LATE_DAYS)) ? 'danger' : 'warning'),
            RequestAttention::TO_CONFIRM => $stat->description($value)->color('info'),
            RequestAttention::EXPIRING => $stat->description("{$value}, within ".RequestAttention::EXPIRING_DAYS.' days')->color('warning'),
            RequestAttention::EXPIRED => $stat->description("{$value}, never answered")->color('gray'),
        };
    }

    private function missingPrices(): Stat
    {
        $models = LaptopModel::query()->where('is_active', true)->whereNull('base_value')->count();
        $answers = LaptopPriceRule::query()->missingPrice()->count();
        $url = $models > 0 ? LaptopModelResource::getUrl() : LaptopPriceRuleResource::getUrl('index', ['tab' => 'missing']);

        return Stat::make('Laptop prices still blank', number_format($models + $answers))
            ->description($models + $answers === 0 ? 'Every price is filled in' : "{$models} models, {$answers} answers. Blank prices send customers to manual review")
            ->color($models + $answers === 0 ? 'gray' : 'warning')
            ->url($url);
    }
}
