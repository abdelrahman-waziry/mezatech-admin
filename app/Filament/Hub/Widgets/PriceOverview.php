<?php

namespace App\Filament\Hub\Widgets;

use App\Filament\Hub\Pages\AddPartPrices;
use App\Filament\Hub\Resources\PriceObservations\PriceObservationResource;
use App\Filament\Hub\Resources\PriceSources\PriceSourceResource;
use App\Models\PriceObservation;
use App\Models\PriceSource;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Gate;

class PriceOverview extends StatsOverviewWidget
{
    protected static ?int $sort = -1;

    protected ?string $heading = 'Part prices';

    protected ?string $pollingInterval = null;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return Gate::allows('viewAny', PriceObservation::class);
    }

    protected function getStats(): array
    {
        $added = fn ($since): string => number_format(PriceObservation::query()->visibleTo(auth()->user())->counted()->where('created_at', '>=', $since)->count());

        return [
            Stat::make('Added today', $added(PriceObservation::today()->utc()))->url(AddPartPrices::canAccess() ? AddPartPrices::getUrl() : null),
            Stat::make('Added in the last 7 days', $added(PriceObservation::today()->subDays(6)->utc()))->url(PriceObservationResource::getUrl()),
            Stat::make('Shops and suppliers in use', number_format(PriceSource::active()->count()))
                ->url(PriceSourceResource::canAccess() ? PriceSourceResource::getUrl() : null),
        ];
    }
}
