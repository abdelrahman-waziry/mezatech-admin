<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Feature;
use App\Models\Part;
use App\Models\Product;
use App\Models\Variant;
use App\Models\VariantFeature;
use App\Services\ProductSpreadsheetService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download_product_template')
                ->label('Download Excel template')
                ->icon('heroicon-o-arrow-down-tray')
                ->action(fn (ProductSpreadsheetService $service) => $service->downloadTemplate()),
            Action::make('import_products')
                ->label('Import Excel')
                ->icon('heroicon-o-arrow-up-tray')
                ->visible(fn (): bool => self::canImport('create') || self::canImport('update'))
                ->schema([
                    FileUpload::make('file')
                        ->label('Completed Excel template')
                        ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                        ->maxSize(10240)
                        ->storeFiles(false)
                        ->required(),
                ])
                ->action(function (array $data, ProductSpreadsheetService $service): void {
                    $canCreate = self::canImport('create');
                    $canUpdate = self::canImport('update');
                    abort_unless($canCreate || $canUpdate, 403);
                    /** @var TemporaryUploadedFile $file */
                    $file = $data['file'];
                    try {
                        $counts = $service->import(
                            $file->getRealPath(),
                            $canCreate,
                            $canUpdate,
                            Gate::allows('create', Part::class),
                            Gate::allows('update', new Part),
                        );
                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->danger()
                            ->title('Import failed')
                            ->body(implode('<br>', array_map('e', $exception->validator->errors()->all())))
                            ->persistent()
                            ->send();

                        return;
                    }
                    Notification::make()
                        ->success()
                        ->title('Products imported')
                        ->body("Created {$counts['products']} products, {$counts['variants']} variants and {$counts['parts']} parts. Updated {$counts['products_updated']} products, {$counts['variants_updated']} variants and {$counts['parts_updated']} parts.")
                        ->send();
                }),
            CreateAction::make(),
        ];
    }

    /** @param  'create'|'update'  $ability */
    public static function canImport(string $ability): bool
    {
        // Policies need an instance for "update"; a blank one is enough as they only check the permission.
        return collect([Product::class, Variant::class, Feature::class, VariantFeature::class])
            ->every(fn (string $model): bool => Gate::allows($ability, new $model));
    }
}
