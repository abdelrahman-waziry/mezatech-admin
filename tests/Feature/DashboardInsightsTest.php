<?php

namespace Tests\Feature;

use App\Enums\Laptop\QuoteState;
use App\Enums\RequestAttention;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\TradeInRequests\Pages\ListTradeInRequests;
use App\Filament\Widgets\MostTradedVariantsWidget;
use App\Filament\Widgets\RejectedOffers;
use App\Filament\Widgets\TradeInAttention;
use App\Filament\Widgets\TradeInPerformance;
use App\Filament\Widgets\TradeInStatusRatioWidget;
use App\Filament\Widgets\TradeInTrend;
use App\Models\AnalyticsRequest;
use App\Models\TradeInRequest;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardInsightsTest extends TestCase
{
    use RefreshDatabase;

    private bool $allowed = true;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-31 12:00:00');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Gate::before(fn () => $this->allowed);
        $this->actingAs(User::factory()->create());
    }

    public function test_each_attention_number_opens_exactly_the_requests_it_counts(): void
    {
        $laptop = ['device_type' => 'laptop', 'device_name' => 'Dell Latitude 7420'];
        $expected = [
            'phones_to_answer' => $this->request([], daysAgo: 3),
            'laptops_to_price' => $this->request([...$laptop, 'trade_in_quote' => null, 'quote_state' => QuoteState::MANUAL_REVIEW]),
            'to_confirm' => $this->request(['status' => 'accepted', 'trade_in_quote' => 4500]),
            'expiring' => $this->request([...$laptop, 'quote_state' => QuoteState::FINAL, 'quote_expires_at' => now()->addDay()]),
            'expired' => $this->request([...$laptop, 'quote_state' => QuoteState::REVIEWED, 'quote_expires_at' => now()->subDay()]),
        ];
        $this->request([...$laptop, 'quote_state' => QuoteState::FINAL, 'quote_expires_at' => now()->addDays(6)]);
        $this->request(['status' => 'rejected']);

        foreach (RequestAttention::cases() as $kind) {
            $this->assertSame([$expected[$kind->value]->id], $kind->apply(TradeInRequest::query())->pluck('id')->all(), $kind->value);
            Livewire::withQueryParams(['filters' => ['attention' => ['value' => $kind->value]]])->test(ListTradeInRequests::class)
                ->assertCanSeeTableRecords([$expected[$kind->value]])->assertCountTableRecords(1);
        }

        Livewire::test(TradeInAttention::class)->assertSee('Oldest came in 3 days ago')->assertSee('Worth EGP 4,500')
            ->assertSee('Laptop prices still blank');
    }

    public function test_results_compare_the_chosen_period_with_the_one_before(): void
    {
        // This period: 5 requests, and 3 of the 4 answered were accepted. The one before: 2 requests, 1 of 2.
        $this->request(['status' => 'accepted', 'trade_in_quote' => 1000], daysAgo: 1);
        $this->request(['status' => 'confirmed', 'trade_in_quote' => 2000], daysAgo: 2);
        $this->request(['status' => 'accepted', 'trade_in_quote' => 3000], daysAgo: 6);
        $this->request(['status' => 'rejected', 'trade_in_quote' => 4000], daysAgo: 6);
        $this->request(['status' => 'closed', 'trade_in_quote' => 5000], daysAgo: 6);
        $this->request(['status' => 'accepted', 'trade_in_quote' => 4000], daysAgo: 8);
        $this->request(['status' => 'rejected', 'trade_in_quote' => 2000], daysAgo: 13);
        $this->request(['status' => 'accepted', 'trade_in_quote' => 90000], daysAgo: 20);

        Livewire::test(TradeInPerformance::class, ['pageFilters' => ['period' => '7']])
            ->assertSee('Trade-in results: last 7 days')
            ->assertSee('Up 150%')
            ->assertSee('75%')->assertSee('3 of 4 answered, up 25 points')
            ->assertSee('EGP 6,000')->assertSee('Up 50%')
            ->assertSee('EGP 3,000')->assertSee('Same as before');

        $this->assertSame([0, 2, 1, 1, 1], $this->data(TradeInStatusRatioWidget::class, 7)['datasets'][0]['data']);
    }

    public function test_an_empty_dashboard_invents_nothing(): void
    {
        Livewire::test(TradeInPerformance::class, ['pageFilters' => ['period' => ['x']]])
            ->assertSee('last 30 days')->assertSee('No answered requests yet')->assertSee('Nothing to compare with yet');
        Livewire::test(RejectedOffers::class)->assertSee('No rejected requests in this period');
        $this->assertSame(['No requests in this period'], $this->data(MostTradedVariantsWidget::class, 30)['labels']);
        Livewire::test(Dashboard::class)->assertOk()->assertDontSee('App traffic');
    }

    public function test_the_trend_counts_days_in_cairo(): void
    {
        // 23:30 on the server is already the next day in Cairo.
        $this->request([], at: '2026-12-30 23:30:00');
        $this->request(['device_type' => 'laptop', 'device_name' => 'HP'], at: '2026-12-30 10:00:00');
        // Before the clock change of late October.
        $this->request([], at: '2026-10-20 10:00:00');

        $week = $this->data(TradeInTrend::class, 7);
        $this->assertSame(['25 Dec', '26 Dec', '27 Dec', '28 Dec', '29 Dec', '30 Dec', '31 Dec'], $week['labels']);
        $this->assertSame([0, 0, 0, 0, 0, 0, 1], $week['datasets'][0]['data']);
        $this->assertSame([0, 0, 0, 0, 0, 1, 0], $week['datasets'][1]['data']);

        $quarter = $this->data(TradeInTrend::class, 90);
        $this->assertSame('2 Oct', $quarter['labels'][0]);
        $this->assertSame([0, 0, 1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 1], $quarter['datasets'][0]['data']);
    }

    public function test_rejected_devices_show_both_average_offers(): void
    {
        $dell = ['device_type' => 'laptop', 'device_name' => 'Dell Latitude 7420'];
        $this->request([...$dell, 'status' => 'rejected', 'trade_in_quote' => 5000]);
        $this->request([...$dell, 'status' => 'rejected', 'trade_in_quote' => 6000]);
        $this->request([...$dell, 'status' => 'accepted', 'trade_in_quote' => 8000]);
        $this->request(['device_type' => 'laptop', 'device_name' => 'HP EliteBook', 'status' => 'accepted']);

        Livewire::test(RejectedOffers::class)->assertSee('Dell Latitude 7420')->assertSee('5,500')->assertSee('8,000')->assertDontSee('HP EliteBook');
    }

    public function test_only_people_who_can_open_the_records_see_the_numbers(): void
    {
        AnalyticsRequest::unguarded(fn () => AnalyticsRequest::create(['request_id' => 'a', 'endpoint' => '/x', 'method' => 'GET', 'status' => 200, 'duration_ms' => 10, 'app_source' => 'web', 'app_version' => '1', 'device_os' => 'ios', 'device_model' => 'x', 'device_network' => 'wifi', 'created_at' => now()]));
        Livewire::test(Dashboard::class)->assertOk()->assertSee('App traffic')->assertSee('Results for');

        $this->allowed = false;
        foreach ([TradeInAttention::class, TradeInPerformance::class, TradeInTrend::class, TradeInStatusRatioWidget::class, MostTradedVariantsWidget::class, RejectedOffers::class] as $widget) {
            $this->assertFalse($widget::canView(), $widget);
        }
        Livewire::test(Dashboard::class)->assertDontSee('App traffic')->assertDontSee('Results for');
    }

    private function data(string $widget, int $days): array
    {
        $widget = new $widget;
        $widget->pageFilters = ['period' => $days];

        return (new \ReflectionMethod($widget, 'getData'))->invoke($widget);
    }

    private function request(array $attributes, int $daysAgo = 0, ?string $at = null): TradeInRequest
    {
        $request = TradeInRequest::create([
            'trade_in_quote' => 100, 'status' => 'pending', 'customer_name' => 'Test', 'customer_email' => 'test@example.com', 'customer_phone' => '010', ...$attributes,
        ]);
        $request->forceFill(['created_at' => $at ?? now()->subDays($daysAgo)])->saveQuietly();

        return $request;
    }
}
