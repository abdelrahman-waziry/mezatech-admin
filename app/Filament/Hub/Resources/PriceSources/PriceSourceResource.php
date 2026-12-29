<?php

namespace App\Filament\Hub\Resources\PriceSources;

use App\Enums\Prices\PriceSourceType;
use App\Exceptions\Prices\PriceSyncException;
use App\Filament\Hub\Resources\PriceSources\Pages\ManagePriceSources;
use App\Models\PriceSource;
use App\Services\Prices\PriceSyncService;
use App\Services\Prices\Websites\PriceWebsite;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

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
            // A website's prices are read, not typed, so the type is fixed once chosen.
            Select::make('type')->options(PriceSourceType::class)->default(PriceSourceType::SHOP)->required()->live()->disabledOn('edit'),
            Select::make('website')->options(PriceWebsite::options())->required()->unique(ignoreRecord: true)
                ->visible(fn (Get $get): bool => self::isWebsite($get))->disabledOn('edit')
                ->helperText('Each website needs its own reader. Ask for another one to be added.'),
            Textarea::make('terms_note')->label('Who allowed this, or what did you check?')->rows(2)->maxLength(1000)->live(onBlur: true)
                ->visible(fn (Get $get): bool => self::isWebsite($get))
                ->helperText('For example: "Called the shop on 3 January, Ahmed agreed". Nothing is read from the website until this is filled in.'),
            Toggle::make('sync_weekly')->label('Sync every week')->visible(fn (Get $get): bool => self::isWebsite($get))
                ->disabled(fn (Get $get): bool => blank($get('terms_note')))->helperText('Early on Saturday.'),
            TextInput::make('location')->placeholder('Street or mall, city')->maxLength(255)->hidden(fn (Get $get): bool => self::isWebsite($get)),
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
            ->recordActions([
                Action::make('sync')->label('Sync now')->icon('heroicon-o-arrow-path')
                    ->authorize(fn (PriceSource $record): bool => Gate::allows('update', $record))
                    ->visible(fn (PriceSource $record): bool => $record->isSyncable())
                    ->requiresConfirmation()
                    ->modalDescription('Reads one page every few seconds, so a full sync takes about 25 minutes. You can follow it under Sync runs.')
                    ->action(function (PriceSource $record, PriceSyncService $service): void {
                        try {
                            $service->start($record, auth()->user());
                            Notification::make()->success()->title('Sync queued')->send();
                        } catch (PriceSyncException $exception) {
                            Notification::make()->danger()->title($exception->getMessage())->send();
                        }
                    }),
                EditAction::make(),
            ])
            ->emptyStateHeading('No shops or suppliers yet')
            ->emptyStateDescription('Add the first one before you collect prices.');
    }

    private static function isWebsite(Get $get): bool
    {
        $type = $get('type');

        return ($type instanceof PriceSourceType ? $type : PriceSourceType::tryFrom((string) $type)) === PriceSourceType::WEBSITE;
    }

    public static function getPages(): array
    {
        return ['index' => ManagePriceSources::route('/')];
    }
}
