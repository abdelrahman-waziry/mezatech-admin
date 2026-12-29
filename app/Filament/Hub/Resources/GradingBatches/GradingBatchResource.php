<?php

namespace App\Filament\Hub\Resources\GradingBatches;

use App\Filament\Hub\Resources\GradingBatches\Pages\ListGradingBatches;
use App\Filament\Hub\Resources\GradingBatches\Tables\GradingBatchesTable;
use App\Models\GradingBatch;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class GradingBatchResource extends Resource
{
    protected static ?string $model = GradingBatch::class;

    protected static ?string $slug = 'cosmetic-grading/batches';

    protected static ?string $modelLabel = 'batch';

    protected static ?string $pluralModelLabel = 'batches';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static \UnitEnum|string|null $navigationGroup = 'Cosmetic Grading';

    protected static ?int $navigationSort = 3;

    public static function table(Table $table): Table
    {
        return GradingBatchesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGradingBatches::route('/'),
        ];
    }
}
