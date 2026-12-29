<?php

namespace Tests\Feature;

use App\Filament\Resources\Brands\Pages\ListBrands;
use App\Filament\Resources\Conditions\Pages\EditCondition;
use App\Filament\Resources\Conditions\Pages\ListConditions;
use App\Filament\Resources\Parts\Pages\ListParts;
use App\Filament\Resources\Tags\Pages\ListTags;
use App\Filament\Resources\Variants\Pages\ListVariants;
use App\Models\Brand;
use App\Models\Condition;
use App\Models\Part;
use App\Models\Product;
use App\Models\Tag;
use App\Models\TradeInRequest;
use App\Models\User;
use App\Models\Variant;
use App\Services\ApiTokenService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CatalogueDeleteTest extends TestCase
{
    use RefreshDatabase;

    private const SUBJECTS = ['Brand', 'Condition', 'Part', 'Tag', 'Variant'];

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        foreach (self::SUBJECTS as $subject) {
            foreach (['ViewAny', 'View', 'Update', 'Delete'] as $prefix) {
                Permission::create(['name' => "{$prefix}:{$subject}", 'guard_name' => 'web']);
            }
        }

        // Nothing here may reach the old catalogue service.
        Http::preventStrayRequests();
        $this->mock(ApiTokenService::class)->shouldNotReceive('getToken', 'fetchToken');
        $this->signIn(canDelete: true);
    }

    public function test_unused_records_are_deleted_from_the_database(): void
    {
        $product = $this->product();
        $records = [
            [ListBrands::class, Brand::create(['name' => 'Unused'])],
            [ListTags::class, Tag::create(['name' => 'Unused'])],
            [ListConditions::class, Condition::create(['name' => 'Unused', 'price_modifier' => 1])],
            [ListParts::class, Part::create(['name' => 'Unused', 'price' => 1, 'product_id' => $product->id])],
            [ListVariants::class, $this->variant($product)],
        ];

        foreach ($records as [$page, $record]) {
            $this->list($page, $product)->callTableAction('delete', $record)->assertNotified()
                ->assertCanNotSeeTableRecords([$record]);
            $this->assertModelMissing($record);
        }

        Http::assertNothingSent();
    }

    public function test_a_brand_with_products_is_kept(): void
    {
        $product = $this->product();

        $this->list(ListBrands::class)->callTableAction('delete', $product->brand)
            ->assertNotified('"Apple" was not deleted');

        $this->assertModelExists($product->brand);
        $this->assertSame($product->brand_id, $product->fresh()->brand_id);
    }

    public function test_a_tag_in_use_is_kept(): void
    {
        $tag = Tag::create(['name' => 'Popular']);
        $this->product()->tags()->attach($tag);

        $this->list(ListTags::class)->callTableAction('delete', $tag)->assertNotified('"Popular" was not deleted');

        $this->assertModelExists($tag);
        $this->assertDatabaseCount('product_tag', 1);
    }

    public function test_a_condition_used_by_a_device_is_kept_from_both_screens(): void
    {
        $condition = Condition::create(['name' => 'Good', 'price_modifier' => 1]);
        $type = DB::table('device_types')->insertGetId(['name' => 'Phone']);
        DB::table('devices')->insert([
            'name' => 'Test', 'device_type_id' => $type, 'brand_id' => Brand::create(['name' => 'Apple'])->id,
            'condition_id' => $condition->id, 'initial_price' => 1,
        ]);

        $this->list(ListConditions::class)->callTableAction('delete', $condition)->assertNotified('"Good" was not deleted');
        Livewire::test(EditCondition::class, ['record' => $condition->id])->callAction('delete')
            ->assertNotified('"Good" was not deleted');

        $this->assertModelExists($condition);
        $this->assertDatabaseCount('devices', 1);
    }

    public function test_a_part_in_a_trade_in_request_is_kept_and_a_similar_number_is_not_confused(): void
    {
        $product = $this->product();
        $parts = collect(range(1, 12))->map(fn (int $n) => Part::create(['name' => "Part {$n}", 'price' => 1, 'product_id' => $product->id]));
        $used = $parts->last();
        $similar = $parts->first();
        $this->assertStringStartsWith((string) $similar->id, (string) $used->id);
        $this->tradeIn($this->variant($product), [$used->id => 1]);

        $this->list(ListParts::class, $product)->callTableAction('delete', $used)->assertNotified('"Part 12" was not deleted');
        $this->list(ListParts::class, $product)->callTableAction('delete', $similar);

        $this->assertModelExists($used);
        $this->assertModelMissing($similar);
    }

    public function test_deleting_several_variants_keeps_the_ones_in_use(): void
    {
        $product = $this->product();
        [$used, $first, $second] = [$this->variant($product), $this->variant($product), $this->variant($product)];
        $this->tradeIn($used, []);

        $this->list(ListVariants::class)->callTableBulkAction('bulk_delete', [$used, $first, $second])
            ->assertNotified('2 deleted, 1 kept');

        $this->assertModelExists($used);
        $this->assertModelMissing($first);
        $this->assertModelMissing($second);

        $this->list(ListVariants::class)->callTableAction('delete', $used);
        $this->assertModelExists($used);
    }

    public function test_someone_without_the_delete_permission_has_no_delete_buttons(): void
    {
        $this->signIn(canDelete: false);
        $product = $this->product();
        $variant = $this->variant($product);
        $records = [
            [ListBrands::class, $product->brand],
            [ListTags::class, Tag::create(['name' => 'Tag'])],
            [ListConditions::class, Condition::create(['name' => 'Good', 'price_modifier' => 1])],
            [ListParts::class, Part::create(['name' => 'Screen', 'price' => 1, 'product_id' => $product->id])],
            [ListVariants::class, $variant],
        ];

        foreach ($records as [$page, $record]) {
            $this->list($page, $product)->assertTableActionHidden('delete', $record);
        }

        $this->list(ListVariants::class)->assertTableBulkActionHidden('bulk_delete');
    }

    private function signIn(bool $canDelete): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::all()->filter(
            fn (Permission $permission): bool => $canDelete || ! str_starts_with($permission->name, 'Delete:'),
        ));
        $this->actingAs($user);
    }

    private function list(string $page, ?Product $product = null): Testable
    {
        $list = Livewire::test($page);

        return $page === ListParts::class ? $list->filterTable('product_id', $product->id) : $list;
    }

    private function product(): Product
    {
        return Product::create(['name' => 'iPhone 13', 'sku' => 'IP13', 'condition' => 0, 'minimum_buying_price' => 1, 'waste_price' => 1, 'brand_id' => Brand::create(['name' => 'Apple'])->id]);
    }

    private function variant(Product $product): Variant
    {
        return Variant::create(['name' => '128GB', 'product_id' => $product->id, 'buying_price' => 1]);
    }

    private function tradeIn(Variant $variant, array $options): void
    {
        TradeInRequest::create([
            'variant_id' => $variant->id, 'product_id' => $variant->product_id, 'trade_in_quote' => 1,
            'customer_name' => 'Test', 'customer_email' => 'test@example.com', 'customer_phone' => '0',
            'status' => 'pending', 'selected_options' => $options,
        ]);
    }
}
