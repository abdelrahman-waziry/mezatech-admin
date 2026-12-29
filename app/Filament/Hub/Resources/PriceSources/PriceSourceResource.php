<?php

namespace App\Filament\Hub\Resources\PriceSources;

use App\Enums\Prices\PriceSourceType;
use App\Filament\Hub\Resources\PriceSources\Pages\ManagePriceSources;
use App\Models\PriceSource;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PriceSourceResource extends Resource
{
    protected static ?string $model = PriceSource::class;

    protected static ?string $slug = 'part-prices/sources';

    protected static ?string $modelLabel = 'shop or supplier';

    protected static ?string $pluralModelLabel = 'shops and suppliers';

    protected static ?string $navigationLabel = 'Shops and suppliers';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static \UnitEnum|string|null $navigationGroup = 'Part Prices';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->required()->maxLength(255)->unique(ignoreRecord: true),
            Select::make('type')->options(PriceSourceType::class)->default(PriceSourceType::SHOP)->required(),
            TextInput::make('location')->placeholder('Street or mall, city')->maxLength(255),
            Textarea::make('notes')->rows(2)->maxLength(1000),
            Toggle::make('is_active')->label('In use')->default(true)->helperText('Switch off to hide it when adding prices. Its old prices stay.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->description(fn (PriceSource $record): ?string => $record->location),
                TextColumn::make('type'),
                TextColumn::make('observations_count')->label('Prices')->counts('observations')->sortable(),
                TextColumn::make('observations_max_observed_on')->label('Last price')->max('observations', 'observed_on')->date()->placeholder('None yet')->sortable(),
                IconColumn::make('is_active')->label('In use')->boolean(),
            ])
            ->recordActions([EditAction::make()])
            ->emptyStateHeading('No shops or suppliers yet')
            ->emptyStateDescription('Add the first one before you collect prices.');
    }

    public static function getPages(): array
    {
        return ['index' => ManagePriceSources::route('/')];
    }
}
