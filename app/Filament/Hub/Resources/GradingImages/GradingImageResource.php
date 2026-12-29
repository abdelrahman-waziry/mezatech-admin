<?php

namespace App\Filament\Hub\Resources\GradingImages;

use App\Filament\Hub\Resources\GradingImages\Pages\ListGradingImages;
use App\Filament\Hub\Resources\GradingImages\Tables\GradingImagesTable;
use App\Models\GradingImage;
use App\Services\Grading\Contracts\DamageLabeler;
use App\Services\Grading\LabelerSpending;
use App\Services\Grading\OpenRouterDamageLabeler;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class GradingImageResource extends Resource
{
    protected static ?string $model = GradingImage::class;

    protected static ?string $slug = 'cosmetic-grading/photos';

    protected static ?string $modelLabel = 'photo';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static \UnitEnum|string|null $navigationGroup = 'Cosmetic Grading';

    protected static ?int $navigationSort = 1;

    public static function table(Table $table): Table
    {
        return GradingImagesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGradingImages::route('/'),
        ];
    }

    /** Shown on the photo and batch screens while sending photos costs money. */
    public static function paidLabelsNotice(): Callout
    {
        return Callout::make('Paid labelling is on')
            ->danger()
            ->description(function (): string {
                $spending = app(LabelerSpending::class);

                return sprintf(
                    'Photos you send go to %s through OpenRouter, and every photo costs money. Used today: $%.2f of $%.2f.',
                    app(DamageLabeler::class)->modelVersion() ?: 'no model yet', $spending->today(), $spending->limit(),
                );
            })
            ->visible(fn (): bool => app(DamageLabeler::class)->provider() === OpenRouterDamageLabeler::PROVIDER);
    }
}
