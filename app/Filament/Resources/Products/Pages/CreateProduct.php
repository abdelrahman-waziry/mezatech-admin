<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Products\Pages\Concerns\MapsProductFormData;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    use MapsProductFormData;

    protected static string $resource = ProductResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->mapProductFormData($data);
    }

    protected function afterCreate(): void
    {
        $this->record->tags()->sync($this->tagIds);
    }
}
