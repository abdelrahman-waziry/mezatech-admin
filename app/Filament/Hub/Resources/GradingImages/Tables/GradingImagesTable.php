<?php

namespace App\Filament\Hub\Resources\GradingImages\Tables;

use App\Enums\Grading\DatasetSplit;
use App\Enums\Grading\ImageStatus;
use App\Filament\Hub\Resources\GradingImages\Pages\ListGradingImages;
use App\Models\GradingBatch;
use App\Models\GradingImage;
use App\Services\Grading\FakeDamageLabeler;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class GradingImagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with([
                'currentAnnotationSet' => fn ($query) => $query->withCount('annotations'),
            ]))
            ->contentGrid(['default' => 2, 'md' => 3, 'xl' => 5])
            ->columns([
                Stack::make([
                    ImageColumn::make('photo')
                        ->state(fn (GradingImage $record): string => route('filament.hub.grading.photo', ['image' => $record, 'size' => 'thumb']))
                        ->imageWidth('100%')
                        ->imageHeight('12rem')
                        ->extraImgAttributes(fn (GradingImage $record): array => [
                            'loading' => 'lazy',
                            'alt' => "{$record->device_model}, {$record->angle}",
                            'style' => 'object-fit: contain',
                        ])
                        ->action(self::viewAction()),
                    TextColumn::make('device_model')
                        ->weight(FontWeight::SemiBold)
                        ->placeholder('Unknown model'),
                    TextColumn::make('angle')
                        ->color('gray')
                        ->placeholder('Unknown angle'),
                    TextColumn::make('status')
                        ->badge()
                        ->formatStateUsing(fn (ImageStatus $state): string => $state->label())
                        ->color(fn (ImageStatus $state): string => match ($state) {
                            ImageStatus::NEW, ImageStatus::SKIPPED => 'gray',
                            ImageStatus::QUEUED => 'info',
                            ImageStatus::NEEDS_REVIEW, ImageStatus::NEEDS_DRAWING => 'warning',
                            ImageStatus::REVIEWED => 'success',
                            ImageStatus::FAILED => 'danger',
                        }),
                    TextColumn::make('labels')
                        ->color('gray')
                        ->state(fn (GradingImage $record): ?string => self::describeLabels($record)),
                ])->space(2),
            ])
            ->filters([
                SelectFilter::make('device_model')
                    ->label('Model')
                    ->multiple()
                    ->options(fn (): array => self::valuesOf('device_model')),
                SelectFilter::make('angle')
                    ->multiple()
                    ->options(fn (): array => self::valuesOf('angle')),
                SelectFilter::make('split')
                    ->options(collect(DatasetSplit::cases())->mapWithKeys(fn (DatasetSplit $split) => [$split->value => $split->label()])),
                SelectFilter::make('batch')
                    ->searchable()
                    ->options(fn (): array => GradingBatch::query()->latest('id')->limit(100)->pluck('id', 'id')->map(fn (int $id) => "Batch {$id}")->all())
                    ->getOptionLabelUsing(fn (string|int|null $value): string => "Batch {$value}")
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $query, string|int $batch) => $query->whereHas('batchItems', fn (Builder $query) => $query->where('grading_batch_id', $batch)),
                    )),
            ])
            ->toolbarActions([
                BulkAction::make('send_for_labelling')
                    ->label('Send for labelling')
                    ->icon('heroicon-o-paper-airplane')
                    ->visible(fn (): bool => ListGradingImages::canSend())
                    ->requiresConfirmation()
                    ->modalHeading(fn (Collection $records): string => 'Send '.trans_choice('{1} 1 photo|[2,*] :count photos', $records->count()).' for labelling?')
                    ->modalDescription('They will be queued as one batch. You can follow it under Batches.')
                    ->modalSubmitActionLabel('Send')
                    ->deselectRecordsAfterCompletion()
                    ->action(fn (Collection $records) => ListGradingImages::send($records->modelKeys())),
            ])
            ->selectCurrentPageOnly()
            ->maxSelectableRecords(fn (): int => config('grading.max_batch_size'))
            ->checkIfRecordIsSelectableUsing(fn (GradingImage $record): bool => $record->isSendable())
            ->paginated([25, 50, 100, 250, 500])
            ->defaultPaginationPageOption(50)
            ->defaultSort('id')
            ->poll(fn (): ?string => GradingImage::query()->where('status', ImageStatus::QUEUED)->exists() ? '5s' : null)
            ->emptyStateHeading('No photos here')
            ->emptyStateDescription(fn (): string => GradingImage::query()->exists()
                ? 'No photo matches this tab and these filters. Try the All tab, or clear the filters.'
                : 'Photos appear here once they are imported.');
    }

    private static function viewAction(): Action
    {
        return Action::make('view_photo')
            ->label('View photo')
            ->authorize(fn (GradingImage $record): bool => Gate::allows('view', $record))
            ->modalHeading(fn (GradingImage $record): string => ($record->device_model ?? 'Unknown model').', '.($record->angle ?? 'unknown angle'))
            ->modalWidth(Width::FiveExtraLarge)
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close')
            ->modalContent(function (GradingImage $record): View {
                $isTest = $record->split === DatasetSplit::TEST;
                $set = $isTest ? null : $record->currentAnnotationSet;

                return view('filament.grading.photo-popup', [
                    'image' => $record,
                    'set' => $set,
                    'marks' => $set?->marksForScreen() ?? [],
                    'isFake' => $set?->batch?->provider === FakeDamageLabeler::PROVIDER,
                    'note' => match (true) {
                        $isTest => 'Test photo: its marks are never shown here.',
                        $set === null => 'Not labelled yet.',
                        default => 'No damage found.',
                    },
                ]);
            });
    }

    private static function describeLabels(GradingImage $image): ?string
    {
        // AI labels are never shown for test photos: people label those from scratch.
        if ($image->split === DatasetSplit::TEST) {
            return 'Test photo';
        }

        $count = $image->currentAnnotationSet?->annotations_count;

        return match ($count) {
            null => null,
            0 => 'No damage found',
            1 => '1 mark',
            default => "{$count} marks",
        };
    }

    /** @return array<string, string> */
    private static function valuesOf(string $column): array
    {
        return GradingImage::query()->whereNotNull($column)->distinct()->orderBy($column)->pluck($column, $column)->all();
    }
}
