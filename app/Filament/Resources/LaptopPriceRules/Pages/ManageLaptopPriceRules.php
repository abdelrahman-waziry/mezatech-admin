<?php

namespace App\Filament\Resources\LaptopPriceRules\Pages;

use App\Filament\Actions\LaptopPriceWorkbookActions;
use App\Filament\Resources\LaptopPriceRules\LaptopPriceRuleResource;
use App\Models\LaptopPriceRule;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ManageLaptopPriceRules extends ManageRecords
{
    protected static string $resource = LaptopPriceRuleResource::class;

    public function getSubheading(): string
    {
        return 'Answers without a price go to manual review.';
    }

    protected function getHeaderActions(): array
    {
        return [...LaptopPriceWorkbookActions::make(), CreateAction::make()];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All'),
            'missing' => Tab::make('Missing prices')
                ->badge(fn (): string => number_format(LaptopPriceRule::missingPrice()->count()))
                ->modifyQueryUsing(fn (Builder $query) => $query->missingPrice()),
        ];
    }
}
