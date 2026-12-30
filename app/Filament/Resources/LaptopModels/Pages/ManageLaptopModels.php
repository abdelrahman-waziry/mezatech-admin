<?php

namespace App\Filament\Resources\LaptopModels\Pages;

use App\Filament\Actions\LaptopPriceWorkbookActions;
use App\Filament\Resources\LaptopModels\LaptopModelResource;
use App\Models\LaptopModel;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ManageLaptopModels extends ManageRecords
{
    protected static string $resource = LaptopModelResource::class;

    protected function getHeaderActions(): array
    {
        return [...LaptopPriceWorkbookActions::make(), CreateAction::make()];
    }

    public function getTabs(): array
    {
        $missing = fn (Builder $query): Builder => $query->where('is_active', true)->whereNull('base_value');

        return [
            'all' => Tab::make('All'),
            'missing' => Tab::make('Missing prices')
                ->badge(fn (): string => number_format($missing(LaptopModel::query())->count()))
                ->modifyQueryUsing($missing),
        ];
    }
}
