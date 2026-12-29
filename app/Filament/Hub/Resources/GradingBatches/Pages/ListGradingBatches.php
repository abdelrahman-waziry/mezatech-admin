<?php

namespace App\Filament\Hub\Resources\GradingBatches\Pages;

use App\Filament\Hub\Resources\GradingBatches\GradingBatchResource;
use App\Filament\Hub\Resources\GradingImages\GradingImageResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Schema;

class ListGradingBatches extends ListRecords
{
    protected static string $resource = GradingBatchResource::class;

    public function content(Schema $schema): Schema
    {
        $schema = parent::content($schema);

        return $schema->components([
            GradingImageResource::paidLabelsNotice(),
            ...$schema->getComponents(withHidden: true),
        ]);
    }
}
