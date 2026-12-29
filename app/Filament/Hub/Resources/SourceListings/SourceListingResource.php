<?php

namespace App\Filament\Hub\Resources\SourceListings;

use App\Filament\Hub\Resources\SourceListings\Pages\ListSourceListings;
use App\Filament\Hub\Resources\SourceListings\Tables\SourceListingsTable;
use App\Models\SourceListing;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SourceListingResource extends Resource
{
    protected static ?string $model = SourceListing::class;

    protected static ?string $slug = 'part-prices/matching';

    protected static ?string $modelLabel = 'online listing';

    protected static ?string $navigationLabel = 'Matching';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    protected static \UnitEnum|string|null $navigationGroup = 'Part Prices';

    protected static ?int $navigationSort = 5;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['source', 'items']);
    }

    public static function table(Table $table): Table
    {
        return SourceListingsTable::configure($table);
    }

    public static function getPages(): array
    {
        return ['index' => ListSourceListings::route('/')];
    }
}
