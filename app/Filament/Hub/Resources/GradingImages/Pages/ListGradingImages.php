<?php

namespace App\Filament\Hub\Resources\GradingImages\Pages;

use App\Enums\Grading\ImageStatus;
use App\Filament\Hub\Resources\GradingBatches\GradingBatchResource;
use App\Filament\Hub\Resources\GradingImages\GradingImageResource;
use App\Models\GradingBatch;
use App\Models\GradingImage;
use App\Services\Grading\BalancedPicker;
use App\Services\Grading\LabelingService;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ListGradingImages extends ListRecords
{
    protected static string $resource = GradingImageResource::class;

    public function content(Schema $schema): Schema
    {
        $schema = parent::content($schema);

        return $schema->components([
            GradingImageResource::paidLabelsNotice(),
            ...$schema->getComponents(withHidden: true),
        ]);
    }

    public function getTabs(): array
    {
        $counts = GradingImage::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $tabs = ['all' => Tab::make('All')->badge(number_format($counts->sum()))];

        foreach (ImageStatus::cases() as $status) {
            $tabs[$status->value] = Tab::make($status->label())
                ->badge(number_format($counts->get($status->value, 0)))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));
        }

        return $tabs;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pick_balanced_set')
                ->label('Pick a balanced set')
                ->icon('heroicon-o-scale')
                ->visible(fn (): bool => self::canSend())
                ->modalDescription('Picks new photos spread across models, angles and phones, and sends them for labelling as one batch.')
                ->modalSubmitActionLabel('Pick and send')
                ->schema([
                    TextInput::make('count')
                        ->label('How many photos')
                        ->integer()
                        ->required()
                        ->default(50)
                        ->minValue(1)
                        ->maxValue(fn (): int => config('grading.max_batch_size')),
                ])
                ->action(fn (array $data, BalancedPicker $picker) => self::send($picker->pick((int) $data['count']))),
        ];
    }

    public static function canSend(): bool
    {
        return Gate::allows('create', GradingBatch::class);
    }

    /** @param  list<int>  $imageIds */
    public static function send(array $imageIds): void
    {
        abort_unless(self::canSend(), 403);

        try {
            $batch = app(LabelingService::class)->send($imageIds, auth()->user());
        } catch (ValidationException $exception) {
            Notification::make()->danger()->title('Nothing was sent')->body($exception->getMessage())->send();

            return;
        }

        $skipped = count($imageIds) - $batch->total;

        Notification::make()
            ->success()
            ->title("Batch {$batch->id}: ".trans_choice('{1} 1 photo sent|[2,*] :count photos sent', $batch->total))
            ->body($skipped > 0 ? "{$skipped} could no longer be sent and were left out." : null)
            ->actions([
                Action::make('view_batches')->label('View batches')->url(GradingBatchResource::getUrl()),
            ])
            ->send();
    }
}
