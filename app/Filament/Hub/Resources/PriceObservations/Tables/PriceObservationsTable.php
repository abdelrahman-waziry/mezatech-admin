<?php

namespace App\Filament\Hub\Resources\PriceObservations\Tables;

use App\Enums\Prices\PartQuality;
use App\Enums\Prices\PriceKind;
use App\Models\MarketItem;
use App\Models\PriceObservation;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class PriceObservationsTable
{
    /** How many prices the history popup lists. */
    private const HISTORY = 50;

    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('observed_on')->orderByDesc('id'))
            ->columns([
                TextColumn::make('item.part_name')->label('Part')->searchable()
                    ->description(fn (PriceObservation $record): string => $record->item->device_name),
                TextColumn::make('item.quality')->label('Quality'),
                TextColumn::make('amount')->label('Price')->sortable()
                    ->state(fn (PriceObservation $record): string => self::money($record))
                    ->description(fn (PriceObservation $record): ?string => $record->excluded_at ? 'Left out: '.$record->excluded_reason : null)
                    ->color(fn (PriceObservation $record): ?string => $record->excluded_at ? 'gray' : null),
                TextColumn::make('source.name')->label('Shop or supplier')->searchable(),
                TextColumn::make('kind'),
                TextColumn::make('observed_on')->label('Date')->date()->sortable(),
                TextColumn::make('enteredBy.name')->label('Added by')->placeholder(fn (PriceObservation $record): string => $record->kind === PriceKind::LISTED ? 'Online sync' : 'Deleted user')->toggleable(),
                TextColumn::make('note')->wrap()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('device')->options(fn (): array => MarketItem::orderBy('device_name')->distinct()->pluck('device_name', 'device_name')->all())
                    ->searchable()
                    ->query(fn (Builder $query, array $data): Builder => $query->when($data['value'] ?? null, fn (Builder $query, string $name) => $query->whereRelation('item', 'device_name', $name))),
                SelectFilter::make('quality')->options(PartQuality::class)
                    ->query(fn (Builder $query, array $data): Builder => $query->when($data['value'] ?? null, fn (Builder $query, string $quality) => $query->whereRelation('item', 'quality', $quality))),
                SelectFilter::make('source')->label('Shop or supplier')->relationship('source', 'name')->searchable()->preload(),
                TernaryFilter::make('excluded_at')->label('Left out')->nullable()->placeholder('Show all')->trueLabel('Only left out')->falseLabel('Hide left out'),
                Filter::make('dates')
                    ->schema([DatePicker::make('from'), DatePicker::make('until')])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('observed_on', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, string $date) => $query->whereDate('observed_on', '<=', $date)))
                    ->indicateUsing(fn (array $data): array => array_filter([
                        filled($data['from'] ?? null) ? 'From '.$data['from'] : null,
                        filled($data['until'] ?? null) ? 'Until '.$data['until'] : null,
                    ])),
            ])
            ->recordActions([
                self::historyAction(),
                ActionGroup::make([
                    Action::make('receipt')->icon('heroicon-o-photo')
                        ->visible(fn (PriceObservation $record): bool => $record->receipt_path !== null)
                        ->url(fn (PriceObservation $record): string => route('filament.hub.prices.receipt', $record), shouldOpenInNewTab: true),
                    self::leaveOutAction(),
                    self::putBackAction(),
                ]),
            ])
            ->recordAction('history')
            ->emptyStateHeading('No prices here')
            ->emptyStateDescription('Prices you add or upload appear here. If you use filters, try clearing them.');
    }

    public static function money(PriceObservation $price): string
    {
        return number_format((float) $price->amount, 2).' '.$price->currency;
    }

    public static function leaveOutAction(): Action
    {
        return Action::make('leave_out')
            ->label('Leave out')
            ->icon('heroicon-o-no-symbol')
            ->color('danger')
            ->authorize(fn (PriceObservation $record): bool => Gate::allows('update', $record))
            ->hidden(fn (PriceObservation $record): bool => $record->excluded_at !== null)
            ->modalHeading('Leave this price out?')
            ->modalDescription('It stays in the history, but will not be used to suggest prices. You can put it back.')
            ->modalSubmitActionLabel('Leave out')
            ->schema([TextInput::make('reason')->required()->default('Typed wrong')->maxLength(255)])
            ->action(fn (PriceObservation $record, array $data) => $record->leaveOut(auth()->user(), $data['reason']))
            ->successNotificationTitle('Price left out');
    }

    private static function putBackAction(): Action
    {
        return Action::make('put_back')
            ->label('Put back')
            ->icon('heroicon-o-arrow-uturn-left')
            ->authorize(fn (PriceObservation $record): bool => Gate::allows('update', $record))
            ->visible(fn (PriceObservation $record): bool => $record->excluded_at !== null)
            ->action(fn (PriceObservation $record) => $record->putBack())
            ->successNotificationTitle('Price put back');
    }

    /** Every price seen for the same part and quality, from every source. */
    private static function historyAction(): Action
    {
        return Action::make('history')
            ->icon('heroicon-o-clock')
            ->authorize(fn (PriceObservation $record): bool => Gate::allows('view', $record))
            ->modalHeading(fn (PriceObservation $record): string => $record->item->label())
            ->modalWidth(Width::TwoExtraLarge)
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close')
            ->modalContent(function (PriceObservation $record): View {
                $prices = $record->item->observations()->visibleTo(auth()->user());
                $recent = (clone $prices)->counted()->whereDate('observed_on', '>=', PriceObservation::today()->subDays(30))->pluck('amount')->map(fn ($amount): float => (float) $amount);

                return view('filament.prices.history-popup', [
                    'recent' => $recent,
                    'currency' => $record->currency,
                    'total' => (clone $prices)->count(),
                    'prices' => $prices->with('source')->orderByDesc('observed_on')->orderByDesc('id')->limit(self::HISTORY)->get(),
                ]);
            });
    }
}
