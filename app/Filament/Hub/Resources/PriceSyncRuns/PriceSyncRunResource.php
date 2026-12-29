<?php

namespace App\Filament\Hub\Resources\PriceSyncRuns;

use App\Enums\Prices\SyncStatus;
use App\Filament\Hub\Resources\PriceSyncRuns\Pages\ListPriceSyncRuns;
use App\Models\PriceSyncRun;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class PriceSyncRunResource extends Resource
{
    protected static ?string $model = PriceSyncRun::class;

    protected static ?string $slug = 'part-prices/syncs';

    protected static ?string $modelLabel = 'sync run';

    protected static ?string $navigationLabel = 'Sync runs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected static \UnitEnum|string|null $navigationGroup = 'Part Prices';

    protected static ?int $navigationSort = 6;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['source', 'startedBy']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->poll('10s')
            ->columns([
                TextColumn::make('source.name')->label('Website'),
                TextColumn::make('status')->badge()->color(fn (SyncStatus $state): string => match ($state) {
                    SyncStatus::RUNNING => 'info',
                    SyncStatus::SUCCEEDED => 'success',
                    SyncStatus::FAILED => 'danger',
                    SyncStatus::STOPPED => 'gray',
                })->description(fn (PriceSyncRun $record): ?string => $record->error)->wrap(),
                TextColumn::make('progress')->label('Pages read')
                    ->state(fn (PriceSyncRun $record): string => $record->pages_total === 0 ? 'Waiting to start' : number_format($record->position).' of '.number_format($record->pages_total))
                    ->description(fn (PriceSyncRun $record): ?string => $record->pages_unreadable > 0 ? "{$record->pages_unreadable} could not be read" : null),
                TextColumn::make('products_found')->label('Products')->numeric(),
                TextColumn::make('prices_saved')->label('Prices saved')->numeric(),
                TextColumn::make('created_at')->label('Started')->since()
                    ->description(fn (PriceSyncRun $record): string => $record->startedBy?->name ?? 'Weekly schedule'),
            ])
            ->filters([SelectFilter::make('status')->options(SyncStatus::class)])
            ->recordActions([
                Action::make('stop')->icon('heroicon-o-stop')->color('danger')
                    ->authorize(fn (PriceSyncRun $record): bool => Gate::allows('update', $record))
                    ->visible(fn (PriceSyncRun $record): bool => $record->status === SyncStatus::RUNNING)
                    ->requiresConfirmation()
                    ->modalDescription('No prices from this run will be saved.')
                    ->action(fn (PriceSyncRun $record) => $record->end(SyncStatus::STOPPED, 'Stopped by '.auth()->user()->name.'.')),
            ])
            ->emptyStateHeading('No syncs yet')
            ->emptyStateDescription('Start one with "Sync now" on a website under Shops and suppliers.');
    }

    public static function getPages(): array
    {
        return ['index' => ListPriceSyncRuns::route('/')];
    }
}
