<?php

namespace App\Filament\Hub\Resources\PriceObservations;

use App\Filament\Hub\Resources\PriceObservations\Pages\ListPriceObservations;
use App\Filament\Hub\Resources\PriceObservations\Tables\PriceObservationsTable;
use App\Models\PriceObservation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PriceObservationResource extends Resource
{
    protected static ?string $model = PriceObservation::class;

    protected static ?string $slug = 'part-prices/history';

    protected static ?string $modelLabel = 'price';

    protected static ?string $navigationLabel = 'Price history';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static \UnitEnum|string|null $navigationGroup = 'Part Prices';

    protected static ?int $navigationSort = 3;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(auth()->user())->with(['item', 'source', 'enteredBy']);
    }

    public static function table(Table $table): Table
    {
        return PriceObservationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return ['index' => ListPriceObservations::route('/')];
    }
}
