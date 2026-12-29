<?php

namespace App\Filament\Hub\Resources\PriceSources\Pages;

use App\Filament\Hub\Resources\PriceSources\PriceSourceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePriceSources extends ManageRecords
{
    protected static string $resource = PriceSourceResource::class;

    protected static ?string $title = 'Shops and suppliers';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Add shop or supplier')->modalHeading('Add shop or supplier')];
    }
}
