<?php

namespace App\Filament\Hub\Resources\PriceSyncRuns\Pages;

use App\Filament\Hub\Resources\PriceSyncRuns\PriceSyncRunResource;
use Filament\Resources\Pages\ListRecords;

class ListPriceSyncRuns extends ListRecords
{
    protected static string $resource = PriceSyncRunResource::class;

    protected static ?string $title = 'Sync runs';
}
