<?php

namespace App\Filament\Actions;

use App\Models\LaptopModel;
use App\Models\LaptopPriceRule;
use App\Services\Laptop\LaptopPriceWorkbook;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/** One Excel file holds both laptop models and prices, so both screens offer the same two buttons. */
class LaptopPriceWorkbookActions
{
    /** @return list<Action> */
    public static function make(): array
    {
        return [
            Action::make('download_laptop_prices')
                ->label('Download Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->visible(fn (): bool => self::allowed('viewAny'))
                ->action(fn (LaptopPriceWorkbook $workbook) => $workbook->download()),
            Action::make('import_laptop_prices')
                ->label('Import Excel')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->visible(fn (): bool => self::allowed('create') || self::allowed('update'))
                ->schema([
                    FileUpload::make('file')
                        ->label('Completed Excel file')
                        ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                        ->maxSize(10240)
                        ->storeFiles(false)
                        ->required(),
                ])
                ->action(function (array $data, LaptopPriceWorkbook $workbook): void {
                    $canCreate = self::allowed('create');
                    $canUpdate = self::allowed('update');
                    abort_unless($canCreate || $canUpdate, 403);
                    /** @var TemporaryUploadedFile $file */
                    $file = $data['file'];
                    try {
                        $counts = $workbook->import($file->getRealPath(), $canCreate, $canUpdate);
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
                        ->title('Laptop prices imported')
                        ->body("{$counts['created']} added, {$counts['updated']} updated.")
                        ->send();
                }),
        ];
    }

    private static function allowed(string $ability): bool
    {
        return collect([LaptopModel::class, LaptopPriceRule::class])
            ->every(fn (string $model): bool => Gate::allows($ability, new $model));
    }
}
