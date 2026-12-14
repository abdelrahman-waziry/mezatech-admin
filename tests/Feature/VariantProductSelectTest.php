<?php

namespace Tests\Feature;

use App\Filament\Resources\Variants\Pages\CreateVariant;
use App\Models\Product;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class VariantProductSelectTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_variant_lists_current_local_products_without_an_external_api(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->create());
        Gate::before(fn () => true);
        Http::preventStrayRequests();

        $first = Product::create([
            'name' => 'First product', 'sku' => 'FIRST', 'condition' => 0,
            'minimum_buying_price' => 10, 'waste_price' => 1,
        ]);

        Livewire::test(CreateVariant::class)
            ->assertFormFieldExists('product_id', fn (Select $field): bool => $field->getOptions() === [
                $first->id => 'First product',
            ]);

        $second = Product::create([
            'name' => 'Second product', 'sku' => 'SECOND', 'condition' => 0,
            'minimum_buying_price' => 20, 'waste_price' => 2,
        ]);

        Livewire::test(CreateVariant::class)
            ->assertFormFieldExists('product_id', fn (Select $field): bool => $field->getOptions() === [
                $first->id => 'First product',
                $second->id => 'Second product',
            ]);
    }
}
