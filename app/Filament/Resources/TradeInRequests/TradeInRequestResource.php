<?php

namespace App\Filament\Resources\TradeInRequests;

use App\Filament\Resources\TradeInRequests\Pages\ListTradeInRequests;
use App\Filament\Resources\TradeInRequests\Tables\TradeInRequestsTable;
use App\Filament\Resources\TradeInRequests\Schemas\TradeInRequestForm;
use App\Models\TradeInRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class TradeInRequestResource extends Resource
{
    protected static ?string $model = TradeInRequest::class;

    protected static ?string $modelLabel = 'Request';
    protected static ?string $pluralModelLabel = 'Requests';
    protected static ?string $navigationLabel = 'Trade-in requests';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-inbox-arrow-down';
    protected static string|UnitEnum|null $navigationGroup = 'Trade-in';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $waiting = TradeInRequest::query()->waitingForPrice()->count();

        return $waiting === 0 ? null : (string) $waiting;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Laptops waiting for a price';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('variant');
    }

    public static function form(Schema $schema): Schema
    {
        return TradeInRequestForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TradeInRequestsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTradeInRequests::route('/'),
            'edit' => Pages\EditTradeInRequest::route('/{record}/edit'),
        ];
    }
}
