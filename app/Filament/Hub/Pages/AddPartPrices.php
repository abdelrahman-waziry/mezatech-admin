<?php

namespace App\Filament\Hub\Pages;

use App\Enums\Prices\PartQuality;
use App\Enums\Prices\PriceKind;
use App\Filament\Hub\Resources\PriceObservations\Tables\PriceObservationsTable;
use App\Models\MarketItem;
use App\Models\PriceObservation;
use App\Models\PriceSource;
use App\Services\Prices\PartPriceRecorder;
use App\Services\Prices\ReceiptStore;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/** Made for a phone in a shop: choose the shop once, then add part after part. */
class AddPartPrices extends Page
{
    protected static ?string $slug = 'part-prices/add';

    protected static ?string $title = 'Add prices';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPlusCircle;

    protected static \UnitEnum|string|null $navigationGroup = 'Part Prices';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.prices.add-part-prices';

    private const VISIT = 'hub.price-visit';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return Gate::allows('create', PriceObservation::class);
    }

    public function mount(): void
    {
        $visit = session(self::VISIT, []);

        $this->form->fill([
            'source' => PriceSource::active()->manual()->whereKey($visit['source'] ?? 0)->value('id'),
            'kind' => $visit['kind'] ?? PriceKind::QUOTED->value,
            'date' => PriceObservation::today()->toDateString(),
            'quality' => PartQuality::ORIGINAL->value,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('This visit')->compact()->collapsible()->columns(['md' => 2])->schema([
                Select::make('source')->label('Shop or supplier')->required()->searchable()
                    ->options(fn (): array => PriceSource::active()->manual()->orderBy('name')->pluck('name', 'id')->all()),
                DatePicker::make('date')->required()->maxDate(fn (): Carbon => PriceObservation::today())->minDate(fn (): Carbon => PriceObservation::today()->subYear()),
                ToggleButtons::make('kind')->label('Price type')->options(PriceKind::manual())->inline()->required()
                    ->helperText('Quoted: what they asked. Paid: what you really paid.'),
                FileUpload::make('receipt')->label('Receipt photo (optional)')->image()->storeFiles(false)->maxSize(10240)
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->automaticallyResizeImagesMode('contain')->automaticallyResizeImagesToWidth('1600')->automaticallyResizeImagesToHeight('1600')
                    ->helperText('Added to every price you save until you remove it.'),
            ]),
            Section::make('Part')->compact()->columns(['md' => 2])->schema([
                Select::make('product')->label('Device')->required()->searchable()->live()
                    ->options(fn (): array => MarketItem::deviceOptions())
                    ->afterStateUpdated(fn (Set $set) => $set('part', null)),
                Select::make('part')->required()->searchable()
                    ->disabled(fn (Get $get): bool => blank($get('product')))
                    ->placeholder(fn (Get $get): string => blank($get('product')) ? 'Choose a device first' : 'Select an option')
                    ->options(fn (Get $get): array => filled($get('product')) ? MarketItem::partOptions((int) $get('product')) : []),
                ToggleButtons::make('quality')->options(PartQuality::class)->inline()->required(),
                TextInput::make('amount')->label('Price')->suffix('EGP')->required()->numeric()->inputMode('decimal')
                    ->minValue(0.01)->maxValue(1000000)->rule('decimal:0,2'),
                TextInput::make('note')->label('Note (optional)')->maxLength(255)->columnSpanFull(),
            ]),
        ]);
    }

    public function save(PartPriceRecorder $recorder, ReceiptStore $receipts): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->form->getState();

        try {
            $receipt = $data['receipt'] ? $receipts->save($data['receipt']) : null;
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['data.receipt' => $exception->getMessage()]);
        }

        [$price, $isNew] = $recorder->record(
            MarketItem::sellableParts()->with('product')->where('product_id', $data['product'])->findOrFail($data['part']),
            $this->enum(PartQuality::class, $data['quality']),
            (float) $data['amount'],
            PriceSource::active()->manual()->findOrFail($data['source']),
            $this->enum(PriceKind::class, $data['kind']),
            Carbon::parse($data['date']),
            auth()->user(),
            $receipt,
            $data['note'] ?: null,
        );

        session([self::VISIT => ['source' => $data['source'], 'kind' => $price->kind->value]]);
        $this->data['part'] = $this->data['amount'] = $this->data['note'] = null;

        $notification = Notification::make()->body($price->item->label().': '.PriceObservationsTable::money($price));
        $isNew
            ? $notification->success()->title('Price saved')->send()
            : $notification->warning()->title($price->excluded_at ? 'This price was left out before. Put it back in Price history.' : 'This price was already saved')->send();
    }

    public function leaveOut(int $id): void
    {
        $price = PriceObservation::findOrFail($id);
        Gate::authorize('update', $price);
        $price->leaveOut(auth()->user(), 'Removed while adding prices');

        Notification::make()->success()->title('Price left out')->send();
    }

    /** @return Collection<int, PriceObservation> */
    public function recentPrices(): Collection
    {
        return PriceObservation::counted()->where('entered_by', auth()->id())->whereNull('upload_id')
            ->where('created_at', '>=', PriceObservation::today()->utc())->with(['item', 'source'])->latest('id')->limit(10)->get();
    }

    /**
     * @template T of BackedEnum
     *
     * @param  class-string<T>  $enum
     * @return T
     */
    private function enum(string $enum, mixed $state): BackedEnum
    {
        return $state instanceof $enum ? $state : $enum::from($state);
    }
}
