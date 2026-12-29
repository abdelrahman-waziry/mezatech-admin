<?php

namespace Tests\Feature;

use App\Filament\Resources\Features\Pages\ListFeatures;
use App\Filament\Resources\TradeInRequests\Schemas\TradeInRequestForm;
use App\Filament\Resources\Variants\Pages\CreateVariant;
use App\Filament\Resources\Variants\Pages\EditVariant;
use App\Models\Condition;
use App\Models\Feature;
use App\Models\Part;
use App\Models\Product;
use App\Models\TradeInRequest;
use App\Models\User;
use App\Models\Variant;
use App\Services\ApiTokenService;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogueLocalDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->create());
        Gate::before(fn () => true);

        // Nothing here may reach the old catalogue service.
        Http::preventStrayRequests();
        $this->mock(ApiTokenService::class)->shouldNotReceive('getToken', 'fetchToken');
    }

    public function test_the_features_list_shows_database_features_with_product_and_values(): void
    {
        $storage = $this->feature($this->product('iPhone 13'), 'Storage', ['128GB', '256GB']);
        $colour = $this->feature($this->product('Galaxy S21'), 'Color', ['Black']);
        $loose = Feature::create(['name' => 'RAM']);

        Livewire::test(ListFeatures::class)
            ->assertCanSeeTableRecords([$storage, $colour, $loose])
            ->assertTableColumnStateSet('product.name', 'iPhone 13', $storage)
            ->assertTableColumnStateSet('values_count', 2, $storage)
            ->assertTableColumnStateSet('values_summary', '128GB, 256GB', $storage)
            ->assertSee('No product')
            ->sortTable('product.name')
            ->assertCanSeeTableRecords([$colour, $storage], inOrder: true)
            ->filterTable('product_id', $storage->product_id)
            ->assertCanSeeTableRecords([$storage])
            ->assertCanNotSeeTableRecords([$colour, $loose]);

        Livewire::test(ListFeatures::class)->searchTable('Galaxy')
            ->assertCanSeeTableRecords([$colour])->assertCanNotSeeTableRecords([$storage, $loose]);
    }

    public function test_a_feature_can_still_be_deleted_from_the_list(): void
    {
        $feature = $this->feature($this->product('iPhone 13'), 'Storage', ['128GB']);

        Livewire::test(ListFeatures::class)->callTableAction('delete', $feature);

        $this->assertModelMissing($feature);
        $this->assertDatabaseCount('feature_values', 0);
    }

    public function test_a_new_variant_keeps_the_chosen_features(): void
    {
        $undo = Repeater::fake();
        $product = $this->product('iPhone 13');
        $storage = $this->feature($product, 'Storage', ['128GB', '256GB']);

        Livewire::test(CreateVariant::class)
            ->fillForm([
                'name' => '256GB', 'product_id' => $product->id, 'buying_price' => 100, 'stock' => 1,
                'variant_features' => [$this->choice($storage, 1)],
            ])
            ->call('saveForm')->assertHasNoFormErrors()->assertNotified('Variant Created');
        $undo();

        $this->assertDatabaseCount('variants', 1);
        $this->assertDatabaseCount('variant_features', 1);
        $this->assertDatabaseHas('variant_features', ['variant_id' => Variant::sole()->id] + $this->choice($storage, 1));
    }

    public function test_editing_a_variant_loads_and_replaces_its_features(): void
    {
        $undo = Repeater::fake();
        $product = $this->product('iPhone 13');
        $storage = $this->feature($product, 'Storage', ['128GB', '256GB']);
        $colour = $this->feature($product, 'Color', ['Black']);
        $variant = Variant::create(['name' => '128GB', 'product_id' => $product->id]);
        $variant->variantFeatures()->create($this->choice($storage, 0));

        $page = Livewire::test(EditVariant::class, ['record' => $variant->id]);
        $this->assertSame($storage->id, (int) collect($page->get('data.variant_features'))->sole()['feature_id']);

        $page->fillForm([
            'name' => 'Black 256GB',
            'variant_features' => [$this->choice($storage, 1), $this->choice($colour, 0)],
        ])->call('saveForm')->assertHasNoFormErrors()->assertNotified('Variant Updated');
        $undo();

        $this->assertSame('Black 256GB', $variant->fresh()->name);
        $this->assertDatabaseCount('variant_features', 2);
        $this->assertDatabaseHas('variant_features', ['variant_id' => $variant->id] + $this->choice($storage, 1));
        $this->assertDatabaseHas('variant_features', ['variant_id' => $variant->id] + $this->choice($colour, 0));
    }

    public function test_a_feature_of_another_product_cannot_be_chosen(): void
    {
        $undo = Repeater::fake();
        $other = $this->feature($this->product('Galaxy S21'), 'Storage', ['128GB']);

        Livewire::test(CreateVariant::class)
            ->fillForm([
                'name' => '128GB', 'product_id' => $this->product('iPhone 13')->id,
                'variant_features' => [$this->choice($other, 0)],
            ])
            ->call('saveForm')->assertHasFormErrors();
        $undo();

        $this->assertDatabaseCount('variants', 0);
    }

    public function test_trade_in_details_use_the_database_and_number_a_deleted_part(): void
    {
        $product = $this->product('iPhone 13');
        $screen = Part::create(['name' => 'Screen', 'price' => 500, 'product_id' => $product->id]);
        Condition::create(['name' => 'Good', 'price_modifier' => 1]);

        $report = collect(TradeInRequestForm::getReportContent($this->tradeIn($product, [$screen->id => 0, 9999 => 1]))['parts_report']);

        $this->assertEqualsCanonicalizing(['Screen', 'Part #9999'], $report->pluck('part_name')->all());
        $this->assertSame('- 500.00 EGP', $report->firstWhere('part_name', 'Screen')['input_price_impact']);
    }

    public function test_trade_in_details_open_when_only_the_questions_were_answered(): void
    {
        $report = TradeInRequestForm::getReportContent($this->tradeIn($this->product('iPhone 13'), null, [1 => 1]));

        $this->assertSame([], $report['parts_report']);
        $this->assertNotEmpty($report['simplified_report']);
    }

    private function product(string $name): Product
    {
        return Product::create([
            'name' => $name, 'sku' => $name, 'condition' => 0, 'minimum_buying_price' => 1, 'waste_price' => 1,
        ]);
    }

    private function feature(Product $product, string $name, array $values): Feature
    {
        $feature = Feature::create(['name' => $name, 'product_id' => $product->id]);
        $feature->values()->createMany(array_map(fn (string $value): array => ['value' => $value], $values));

        return $feature;
    }

    /** @return array{feature_id: int, feature_value_id: int} */
    private function choice(Feature $feature, int $value): array
    {
        return ['feature_id' => $feature->id, 'feature_value_id' => $feature->values()->orderBy('id')->get()[$value]->id];
    }

    private function tradeIn(Product $product, ?array $options, ?array $answers = null): TradeInRequest
    {
        return TradeInRequest::create([
            'variant_id' => Variant::create(['name' => '128GB', 'product_id' => $product->id])->id,
            'product_id' => $product->id, 'trade_in_quote' => 1, 'customer_name' => 'Test',
            'customer_email' => 'test@example.com', 'customer_phone' => '0', 'status' => 'pending',
            'selected_options' => $options, 'customer_answers' => $answers,
        ])->fresh();
    }
}
