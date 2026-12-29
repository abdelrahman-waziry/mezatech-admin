<?php

namespace App\Filament\Hub\Resources\SourceListings\Pages;

use App\Enums\Prices\ListingStatus;
use App\Filament\Hub\Resources\SourceListings\SourceListingResource;
use App\Models\SourceListing;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListSourceListings extends ListRecords
{
    protected static string $resource = SourceListingResource::class;

    protected static ?string $title = 'Matching';

    public function getSubheading(): string
    {
        return 'Say once which part a website\'s listing is. Its price is then collected every week.';
    }

    public function getTabs(): array
    {
        return [
            'to_match' => Tab::make('To match')->badge(fn (): string => number_format(SourceListing::toMatch()->count()))
                ->modifyQueryUsing(fn (Builder $query) => $query->toMatch()),
            'set_aside' => Tab::make('Probably not needed')->badge(fn (): string => number_format(SourceListing::setAside()->count()))
                ->modifyQueryUsing(fn (Builder $query) => $query->setAside()),
            'matched' => Tab::make('Matched')->modifyQueryUsing(fn (Builder $query) => $query->where('status', ListingStatus::MATCHED)),
            'ignored' => Tab::make('Ignored')->modifyQueryUsing(fn (Builder $query) => $query->where('status', ListingStatus::IGNORED)),
        ];
    }
}
