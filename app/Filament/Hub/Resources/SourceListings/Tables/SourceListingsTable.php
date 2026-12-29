<?php

namespace App\Filament\Hub\Resources\SourceListings\Tables;

use App\Enums\Prices\ListingHint;
use App\Enums\Prices\ListingStatus;
use App\Enums\Prices\PartQuality;
use App\Models\MarketItem;
use App\Models\Part;
use App\Models\SourceListing;
use App\Services\Prices\ListingDecisions;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;

class SourceListingsTable
{
    private const SEARCH_RESULTS = 30;

    public static function configure(Table $table): Table
    {
        return $table
            // Suggestions first, because they are the quickest to confirm.
            ->defaultSort(fn (Builder $query): Builder => $query->orderByRaw('case when hint = ? then 0 else 1 end', [ListingHint::PART->value])->orderBy('id'))
            ->columns([
                TextColumn::make('title')->label('Listing')->searchable()->wrap()->extraAttributes(['dir' => 'auto'])
                    ->description(fn (SourceListing $record): string => $record->wasRenamed()
                        ? 'Renamed on the website since it was matched. Check it again.'
                        : (implode(', ', $record->devices) ?: 'No device given')),
                TextColumn::make('amount')->label('Price')->sortable()
                    ->state(fn (SourceListing $record): string => number_format((float) $record->amount, 2).' '.$record->currency)
                    ->description(fn (SourceListing $record): ?string => $record->in_stock ? null : 'Out of stock'),
                TextColumn::make('match')->label('Part')->wrap()
                    ->state(fn (SourceListing $record): string => self::partText($record))
                    ->color(fn (SourceListing $record): ?string => $record->status === ListingStatus::MATCHED ? null : 'gray'),
                TextColumn::make('source.name')->label('Website')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('last_seen_at')->label('Last seen')->since()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('source')->label('Website')->relationship('source', 'name', fn (Builder $query) => $query->whereNotNull('website')),
                SelectFilter::make('hint')->label('Suggestion')->options(ListingHint::class),
            ])
            ->recordActions([
                self::matchAction(),
                ActionGroup::make([
                    Action::make('open')->label('Open on the website')->icon('heroicon-o-arrow-top-right-on-square')
                        ->url(fn (SourceListing $record): string => $record->url, shouldOpenInNewTab: true),
                    Action::make('ignore')->icon('heroicon-o-no-symbol')
                        ->authorize(fn (SourceListing $record): bool => Gate::allows('update', $record))
                        ->hidden(fn (SourceListing $record): bool => $record->status === ListingStatus::IGNORED)
                        ->requiresConfirmation(fn (SourceListing $record): bool => $record->status === ListingStatus::MATCHED)
                        ->modalDescription('The prices this listing brought in will be left out.')
                        ->action(fn (SourceListing $record, ListingDecisions $decisions) => $decisions->ignore($record, auth()->user()))
                        ->successNotificationTitle('Listing ignored'),
                    Action::make('reopen')->label('Back to matching')->icon('heroicon-o-arrow-uturn-left')
                        ->authorize(fn (SourceListing $record): bool => Gate::allows('update', $record))
                        ->visible(fn (SourceListing $record): bool => $record->status === ListingStatus::IGNORED)
                        ->action(fn (SourceListing $record, ListingDecisions $decisions) => $decisions->reopen($record, auth()->user()))
                        ->successNotificationTitle('Listing is back in the list'),
                ]),
            ])
            ->recordAction('match')
            ->toolbarActions([
                BulkAction::make('ignore_many')->label('Ignore')->icon('heroicon-o-no-symbol')
                    ->visible(fn (): bool => Gate::allows('update', new SourceListing))
                    ->requiresConfirmation()
                    ->modalDescription('Matched listings in your selection are skipped.')
                    ->action(function (Collection $records, ListingDecisions $decisions): void {
                        abort_unless(Gate::allows('update', new SourceListing), 403);
                        $records->where('status', ListingStatus::PENDING)->each(fn (SourceListing $listing) => $decisions->ignore($listing, auth()->user()));
                    })
                    ->successNotificationTitle('Listings ignored')
                    ->deselectRecordsAfterCompletion(),
            ])
            ->emptyStateHeading('Nothing here')
            ->emptyStateDescription('Listings appear after a website has been synced.');
    }

    private static function matchAction(): Action
    {
        return Action::make('match')
            ->label(fn (SourceListing $record): string => $record->status === ListingStatus::MATCHED ? 'Change' : 'Match')
            ->icon('heroicon-o-link')
            ->authorize(fn (SourceListing $record): bool => Gate::allows('update', $record))
            ->modalHeading(fn (SourceListing $record): string => $record->title)
            ->modalDescription(fn (SourceListing $record): string => number_format((float) $record->amount, 2).' '.$record->currency.'. Fits: '.(implode(', ', $record->devices) ?: 'not given').'.')
            ->modalSubmitActionLabel('Save match')
            ->fillForm(fn (SourceListing $record): array => $record->status === ListingStatus::MATCHED
                ? ['parts' => $record->items->pluck('part_id')->filter()->values()->all(), 'quality' => $record->items->first()?->quality->value]
                : ['parts' => MarketItem::sellableParts()->whereKey($record->suggested_part_ids)->pluck('id')->all(), 'quality' => $record->suggested_quality?->value])
            ->schema([
                Select::make('parts')->label('Which part is it?')->multiple()->required()->searchable()
                    ->helperText('Type a device and a part, such as "iPhone 13 screen". Choose more than one if it fits several devices.')
                    ->getSearchResultsUsing(fn (string $search): array => self::searchParts($search))
                    ->getOptionLabelsUsing(fn (array $values): array => self::labels(MarketItem::sellableParts()->whereKey($values)->with('product')->get())),
                ToggleButtons::make('quality')->options(PartQuality::class)->inline()->required(),
            ])
            ->action(function (SourceListing $record, array $data, ListingDecisions $decisions): void {
                $parts = MarketItem::sellableParts()->whereKey($data['parts'])->with('product')->get();
                $quality = $data['quality'] instanceof PartQuality ? $data['quality'] : PartQuality::from($data['quality']);
                $saved = $decisions->match($record, $parts, $quality, auth()->user());

                Notification::make()->success()->title('Match saved')
                    ->body($saved > 0 ? trans_choice('{1} 1 price was added to the history.|[2,*] :count prices were added to the history.', $saved) : null)->send();
            });
    }

    private static function partText(SourceListing $listing): string
    {
        if ($listing->status === ListingStatus::MATCHED) {
            return $listing->items->map(fn (MarketItem $item): string => $item->label())->implode("\n");
        }
        if ($listing->hint !== ListingHint::PART) {
            return $listing->hint->getLabel();
        }

        return 'Suggested: '.implode('; ', self::labels(Part::with('product')->whereKey($listing->suggested_part_ids)->get()));
    }

    /** @return array<int, string> */
    private static function searchParts(string $search): array
    {
        $query = MarketItem::sellableParts()->with('product');
        foreach (preg_split('/\s+/', trim($search)) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn (Builder $query) => $query->where('name', 'like', $like)->orWhereRelation('product', 'name', 'like', $like));
        }

        return self::labels($query->orderBy('product_id')->orderBy('name')->limit(self::SEARCH_RESULTS)->get());
    }

    /**
     * @param  iterable<Part>  $parts
     * @return array<int, string>
     */
    private static function labels(iterable $parts): array
    {
        $labels = [];
        foreach ($parts as $part) {
            $labels[$part->id] = trim((string) $part->product?->name).', '.$part->name;
        }

        return $labels;
    }
}
