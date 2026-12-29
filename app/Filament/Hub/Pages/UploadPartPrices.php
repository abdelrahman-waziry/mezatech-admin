<?php

namespace App\Filament\Hub\Pages;

use App\Enums\Audit\AuditAction;
use App\Enums\Prices\PriceKind;
use App\Filament\Hub\Resources\PriceObservations\PriceObservationResource;
use App\Models\MarketItem;
use App\Models\PriceObservation;
use App\Models\PriceSource;
use App\Services\AuditLogService;
use App\Services\Prices\PartPriceRecorder;
use App\Services\Prices\PartPriceSheet;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

/** Many prices from one shop or supplier. The file is checked and shown first, and saved only after that. */
class UploadPartPrices extends Page
{
    protected static ?string $slug = 'part-prices/upload';

    protected static ?string $title = 'Upload prices';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static \UnitEnum|string|null $navigationGroup = 'Part Prices';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.prices.upload-part-prices';

    /** How many rows the check shows. */
    public const SHOWN = 200;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** @var list<array{part: string, quality: string, amount: float, last: ?float}> */
    #[Locked]
    public array $preview = [];

    #[Locked]
    public int $total = 0;

    /** The file that was shown, so a swapped file cannot be saved unseen. */
    #[Locked]
    public ?string $checkedHash = null;

    /** @var list<string> */
    #[Locked]
    public array $problems = [];

    public static function canAccess(): bool
    {
        return Gate::allows('create', PriceObservation::class);
    }

    public function mount(): void
    {
        $this->form->fill(['date' => PriceObservation::today()->toDateString(), 'kind' => PriceKind::QUOTED->value]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('template')
                ->label('Download template')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->modalDescription('The file lists the parts of the devices you choose. Fill in the prices and upload it here.')
                ->modalSubmitActionLabel('Download')
                ->schema([
                    Select::make('devices')->multiple()->required()->searchable()->options(fn (): array => MarketItem::deviceOptions()),
                ])
                ->action(fn (array $data, PartPriceSheet $sheet) => $sheet->download($data['devices'])),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make()->compact()->columns(['md' => 2])->schema([
                Select::make('source')->label('Shop or supplier')->required()->searchable()
                    ->options(fn (): array => PriceSource::active()->manual()->orderBy('name')->pluck('name', 'id')->all()),
                DatePicker::make('date')->required()->maxDate(fn (): Carbon => PriceObservation::today())->minDate(fn (): Carbon => PriceObservation::today()->subYear()),
                ToggleButtons::make('kind')->label('Price type')->options(PriceKind::manual())->inline()->required(),
                FileUpload::make('file')->label('Completed template')->required()->storeFiles(false)->maxSize(5120)
                    ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                    ->afterStateUpdated(fn () => $this->forget()),
            ]),
        ]);
    }

    public function check(PartPriceSheet $sheet): void
    {
        abort_unless(static::canAccess(), 403);
        $this->forget();
        $path = $this->form->getState()['file']->getRealPath();

        try {
            $rows = $sheet->read($path);
        } catch (ValidationException $exception) {
            $this->problems = $exception->validator->errors()->all();

            return;
        }

        $shown = array_slice($rows, 0, self::SHOWN);
        $last = PriceObservation::query()->visibleTo(auth()->user())->counted()
            ->whereHas('item', fn ($query) => $query->whereIn('part_id', array_map(fn (array $row): int => $row['part']->id, $shown)))
            ->with('item')->orderBy('observed_on')->orderBy('id')->get()
            ->mapWithKeys(fn (PriceObservation $price): array => [$price->item->part_id.'|'.$price->item->quality->value => (float) $price->amount]);

        $this->preview = array_map(fn (array $row): array => [
            'part' => $row['part']->product->name.', '.$row['part']->name,
            'quality' => $row['quality']->getLabel(),
            'amount' => $row['amount'],
            'last' => $last->get($row['part']->id.'|'.$row['quality']->value),
        ], $shown);
        $this->total = count($rows);
        $this->checkedHash = hash_file('sha256', $path);
    }

    public function save(PartPriceSheet $sheet, PartPriceRecorder $recorder, AuditLogService $audit): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->form->getState();
        $path = $data['file']->getRealPath();

        if ($this->checkedHash === null || hash_file('sha256', $path) !== $this->checkedHash) {
            $this->check($sheet);
            Notification::make()->warning()->title('Check the file before saving it')->send();

            return;
        }

        try {
            $rows = $sheet->read($path);
        } catch (ValidationException $exception) {
            // The catalogue changed after the check.
            $this->forget();
            $this->problems = $exception->validator->errors()->all();

            return;
        }

        $source = PriceSource::active()->manual()->findOrFail($data['source']);
        $kind = $data['kind'] instanceof PriceKind ? $data['kind'] : PriceKind::from($data['kind']);
        $upload = (string) Str::uuid();
        $saved = $recorder->recordMany($rows, $source, $kind, Carbon::parse($data['date']), auth()->user(), uploadId: $upload);
        $skipped = count($rows) - $saved;
        $audit->log(AuditAction::IMPORT_FILE, [
            'resource' => 'part-prices',
            'new_value' => ['upload' => $upload, 'source' => $source->name, 'saved' => $saved, 'skipped' => $skipped],
        ]);

        Notification::make()->success()
            ->title(trans_choice('{0} No new prices|{1} 1 price saved|[2,*] :count prices saved', $saved))
            ->body($skipped > 0 ? trans_choice('{1} 1 was already saved and was skipped.|[2,*] :count were already saved and were skipped.', $skipped) : null)
            ->send();
        $this->redirect(PriceObservationResource::getUrl());
    }

    private function forget(): void
    {
        $this->preview = $this->problems = [];
        $this->total = 0;
        $this->checkedHash = null;
    }
}
