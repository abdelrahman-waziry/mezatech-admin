<?php

namespace App\Filament\Hub\Widgets;

use App\Enums\Prices\SyncStatus;
use App\Filament\Hub\Pages\AddPartPrices;
use App\Filament\Hub\Resources\PriceObservations\PriceObservationResource;
use App\Filament\Hub\Resources\PriceSources\PriceSourceResource;
use App\Filament\Hub\Resources\PriceSyncRuns\PriceSyncRunResource;
use App\Filament\Hub\Resources\SourceListings\SourceListingResource;
use App\Models\PriceObservation;
use App\Models\PriceSource;
use App\Models\PriceSyncRun;
use App\Models\SourceListing;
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

        $stats = [
            Stat::make('Added today', $added(PriceObservation::today()->utc()))->url(AddPartPrices::canAccess() ? AddPartPrices::getUrl() : null),
            Stat::make('Added in the last 7 days', $added(PriceObservation::today()->subDays(6)->utc()))->url(PriceObservationResource::getUrl()),
            Stat::make('Shops and suppliers in use', number_format(PriceSource::active()->count()))
                ->url(PriceSourceResource::canAccess() ? PriceSourceResource::getUrl() : null),
        ];
        if (SourceListingResource::canAccess()) {
            $stats[] = Stat::make('Online listings to match', number_format(SourceListing::toMatch()->count()))->url(SourceListingResource::getUrl());
        }
        if (PriceSyncRunResource::canAccess() && ($run = PriceSyncRun::latest('id')->first()) !== null) {
            $stats[] = Stat::make('Last online sync', $run->status->getLabel())->description($run->created_at->diffForHumans())
                ->color($run->status === SyncStatus::FAILED ? 'danger' : 'gray')->url(PriceSyncRunResource::getUrl());
        }

        return $stats;
    }
}
