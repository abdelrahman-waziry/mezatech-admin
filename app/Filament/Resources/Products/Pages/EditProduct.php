<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Products\Pages\Concerns\MapsProductFormData;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    use MapsProductFormData;

    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Delete action removed since we're using API-backed data
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $this->record->load(['brand', 'tags']);
        $data['brand_id'] = $this->record->brand_id;
        $data['tags_summary'] = $this->record->tags->pluck('id')->all();
        $data['features_summary'] = $this->record->notes;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->mapProductFormData($data);
    }

    protected function afterSave(): void
    {
        $this->record->tags()->sync($this->tagIds);
    }
}
