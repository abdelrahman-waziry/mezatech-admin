<?php

namespace App\Filament\Resources\Variants\Pages;

use App\Filament\Resources\Variants\VariantResource;
use App\Models\Variant;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;

class CreateVariant extends CreateRecord
{
    protected static string $resource = VariantResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()
            ->action('saveForm')
            ->submit()
            ->keyBindings(['mod+s'])
            ->label('Create Variant');
    }

    public function saveForm(): void
    {
        $this->validate();

        try {
            DB::transaction(function (): void {
                $variant = Variant::create($this->form->getState());
                $this->form->model($variant)->saveRelationships();
            });

            Notification::make()
                ->success()
                ->title('Variant Created')
                ->body('Variant has been created successfully.')
                ->send();

            $this->redirect($this->getRedirectUrl());
        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title('Error Creating Variant')
                ->body($e->getMessage())
                ->send();
        }
    }
}
