<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\TradeInRequests\TradeInRequestResource;
use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Models\TradeInRequest;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Collection;

class RejectedOffers extends TableWidget
{
    use UsesDashboardPeriod;

    private const SHOWN = 8;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return TradeInRequestResource::canViewAny();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Devices rejected most often')
            ->description('Check these prices first. If rejected offers are lower than accepted ones, the price may be too low.')
            ->records(fn (): Collection => $this->devices())
            ->paginated(false)
            ->emptyStateHeading('No rejected requests in this period')
            ->emptyStateIcon('heroicon-o-check-circle')
            ->columns([
                TextColumn::make('device')->label('Device')->wrap(),
                TextColumn::make('rejected')->label('Rejected')->alignEnd(),
                TextColumn::make('accepted')->label('Accepted')->alignEnd(),
                TextColumn::make('rejected_offer')->label('Average rejected offer')->money('EGP', decimalPlaces: 0)->placeholder('-')->alignEnd(),
                TextColumn::make('accepted_offer')->label('Average accepted offer')->money('EGP', decimalPlaces: 0)->placeholder('-')->alignEnd(),
            ]);
    }

    /** @return Collection<string, array<string, mixed>> */
    private function devices(): Collection
    {
        return TradeInRequest::query()->with('variant:id,name')
            ->select('id', 'variant_id', 'device_type', 'device_name', 'status', 'trade_in_quote')
            ->where('created_at', '>=', $this->periodStart())
            ->whereIn('status', ['accepted', 'confirmed', 'rejected'])->get()
            ->groupBy(fn (TradeInRequest $request): string => $request->variantDisplayName())
            ->map(function (Collection $requests, string $device): array {
                [$rejected, $accepted] = $requests->partition(fn (TradeInRequest $request): bool => $request->status === 'rejected');

                return [
                    'device' => $device, 'rejected' => $rejected->count(), 'accepted' => $accepted->count(),
                    'rejected_offer' => $rejected->avg('trade_in_quote'), 'accepted_offer' => $accepted->avg('trade_in_quote'),
                ];
            })
            ->filter(fn (array $device): bool => $device['rejected'] > 0)
            ->sortBy([['rejected', 'desc'], ['accepted', 'asc'], ['device', 'asc']])
            ->take(self::SHOWN)->keyBy(fn (array $device): string => md5($device['device']));
    }
}
