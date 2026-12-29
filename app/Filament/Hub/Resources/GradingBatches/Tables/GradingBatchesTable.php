<?php

namespace App\Filament\Hub\Resources\GradingBatches\Tables;

use App\Enums\Grading\BatchItemStatus;
use App\Enums\Grading\BatchStatus;
use App\Filament\Hub\Resources\GradingImages\GradingImageResource;
use App\Models\GradingBatch;
use App\Services\Grading\LabelingService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class GradingBatchesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with([
                'creator',
                'items' => fn ($query) => $query->where('status', BatchItemStatus::FAILED),
            ]))
            ->columns([
                TextColumn::make('id')
                    ->label('Batch')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (BatchStatus $state): string => $state->label())
                    ->color(fn (BatchStatus $state): string => match ($state) {
                        BatchStatus::QUEUED => 'gray',
                        BatchStatus::PROCESSING => 'info',
                        BatchStatus::COMPLETED => 'success',
                        BatchStatus::FAILED => 'danger',
                    }),
                TextColumn::make('processed')
                    ->label('Progress')
                    ->state(fn (GradingBatch $record): string => "{$record->processed} of {$record->total}"),
                TextColumn::make('failed')
                    ->label('Failures')
                    ->color(fn (int $state): string => $state > 0 ? 'danger' : 'gray')
                    ->description(fn (GradingBatch $record): ?string => $record->items->pluck('error')->filter()->unique()->take(2)->implode(' ') ?: null)
                    ->wrap(),
                TextColumn::make('creator.name')
                    ->label('Sent by')
                    ->placeholder('Deleted user'),
                TextColumn::make('provider')
                    ->label('Labeller')
                    ->description(fn (GradingBatch $record): string => "{$record->model_version}, prompt {$record->prompt_version}"),
                TextColumn::make('created_at')
                    ->label('Sent')
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('view_photos')
                    ->label('Photos')
                    ->icon('heroicon-o-photo')
                    ->url(fn (GradingBatch $record): string => GradingImageResource::getUrl('index', [
                        'filters' => ['batch' => ['value' => $record->id]],
                    ])),
                Action::make('retry_failed')
                    ->label('Retry failed')
                    ->icon('heroicon-o-arrow-path')
                    ->visible(fn (GradingBatch $record): bool => $record->failed > 0 && Gate::allows('update', $record))
                    ->requiresConfirmation()
                    ->modalDescription('Only the failed photos are sent again.')
                    ->action(function (GradingBatch $record, LabelingService $service): void {
                        $count = $service->retryFailed($record);

                        $count > 0
                            ? Notification::make()->success()->title(trans_choice('{1} 1 photo queued again|[2,*] :count photos queued again', $count))->send()
                            : Notification::make()->warning()->title('Nothing to retry')->body('The failed photos were sent in another batch or can no longer be sent.')->send();
                    }),
            ])
            ->defaultSort('id', 'desc')
            ->poll('5s')
            ->emptyStateHeading('No batches yet')
            ->emptyStateDescription('Send photos for labelling from the Photos screen.');
    }
}
