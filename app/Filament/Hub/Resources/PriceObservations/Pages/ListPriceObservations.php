<?php

namespace App\Filament\Hub\Resources\PriceObservations\Pages;

use App\Filament\Hub\Pages\AddPartPrices;
use App\Filament\Hub\Resources\PriceObservations\PriceObservationResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListPriceObservations extends ListRecords
{
    protected static string $resource = PriceObservationResource::class;

    protected static ?string $title = 'Price history';

    public function getSubheading(): ?string
    {
        return auth()->user()->can('Update:PriceObservation') ? null : 'You see the prices you added.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('add')->label('Add prices')->url(fn (): string => AddPartPrices::getUrl())->visible(fn (): bool => AddPartPrices::canAccess()),
        ];
    }
}
