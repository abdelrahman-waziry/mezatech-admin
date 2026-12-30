<?php

namespace App\Filament\Actions;

use App\Mail\LaptopRequestPriced;
use App\Models\TradeInRequest;
use App\Services\Laptop\LaptopRequestService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/** Lets staff price a laptop the calculator could not, or correct one it did. */
class SetLaptopPrice
{
    public static function make(): Action
    {
        return Action::make('set_laptop_price')
            ->label('Set price')
            ->icon('heroicon-o-banknotes')
            ->visible(fn (TradeInRequest $record): bool => $record->canBePriced() && Gate::allows('update', $record))
            ->modalDescription(fn (TradeInRequest $record): string => $record->status === 'accepted'
                ? 'The customer accepted the current price. A new price asks them again.'
                : 'The new price is valid for '.LaptopRequestService::VALID_DAYS.' days.')
            ->fillForm(fn (TradeInRequest $record): array => ['price' => $record->trade_in_quote, 'notify' => true])
            ->schema([
                TextInput::make('price')->prefix('EGP')->numeric()->required()->minValue(1)->maxValue(99999999.99)->rule('decimal:0,2'),
                Textarea::make('note')->label('Reason')->required()->maxLength(1000)->rows(3)->helperText('Only staff see this.'),
                Toggle::make('notify')->label('Email the offer to the customer')->default(true),
            ])
            ->action(function (TradeInRequest $record, array $data, LaptopRequestService $requests): void {
                try {
                    $priced = $requests->setPrice($record, (float) $data['price'], $data['note'], auth()->user());
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();

                    return;
                }
                $record->refresh();

                $sent = false;
                if ($data['notify']) {
                    try {
                        Mail::to($priced->customer_email)->send(new LaptopRequestPriced($priced));
                        $sent = true;
                    } catch (\Throwable $exception) {
                        Log::error('Failed to email a laptop offer', ['id' => $priced->id, 'error' => $exception->getMessage()]);
                        Notification::make()->warning()->title('Price saved, but the email was not sent')->persistent()->send();

                        return;
                    }
                }
                Notification::make()->success()->title($sent ? 'Price saved and emailed to the customer' : 'Price saved')->send();
            });
    }
}
