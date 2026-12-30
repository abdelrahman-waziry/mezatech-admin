<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\AnalyticsStatsOverview;
use App\Filament\Widgets\MostTradedVariantsWidget;
use App\Filament\Widgets\RejectedOffers;
use App\Filament\Widgets\TradeInAttention;
use App\Filament\Widgets\TradeInDemandChart;
use App\Filament\Widgets\TradeInPerformance;
use App\Filament\Widgets\TradeInStatusRatioWidget;
use App\Filament\Widgets\TradeInTrend;
use App\Filament\Widgets\TrafficChart;
use App\Models\AnalyticsEvent;
use App\Models\AnalyticsRequest;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** What needs doing now, then how trade-in is going, then the health of the app. */
class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('period')->label('Results for')
                ->options([7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days'])
                ->default(30)->selectablePlaceholder(false)
                ->visible(fn (): bool => TradeInPerformance::canView() || AnalyticsStatsOverview::canView()),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        $appWidgets = $this->getWidgetsSchemaComponents([
            ...(AnalyticsRequest::query()->exists() ? [AnalyticsStatsOverview::class, TrafficChart::class] : []),
            ...(AnalyticsEvent::query()->exists() ? [TradeInDemandChart::class] : []),
        ]);

        return $schema->components([
            Grid::make(1)->schema($this->getWidgetsSchemaComponents([TradeInAttention::class])),
            $this->getFiltersFormContentComponent(),
            Grid::make(['lg' => 2])->schema($this->getWidgetsSchemaComponents([
                TradeInPerformance::class,
                TradeInTrend::class,
                TradeInStatusRatioWidget::class,
                MostTradedVariantsWidget::class,
                RejectedOffers::class,
            ])),
            Section::make('App traffic')
                ->description('Requests from the mobile app and how well they were answered.')
                ->icon('heroicon-o-server')->collapsible()->collapsed()
                ->visible($appWidgets !== [])
                ->schema([Grid::make(['lg' => 2])->schema($appWidgets)]),
        ]);
    }
}
