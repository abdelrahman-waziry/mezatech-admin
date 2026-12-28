<?php

namespace Tests\Feature;

use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorWidgetCustomizerTest extends TestCase
{
    use RefreshDatabase;

    private function vendor(array $overrides = []): Vendor
    {
        return Vendor::create(array_merge([
            'company_name' => 'Acme "Repairs"',
            'email' => 'vendor@example.com',
            'password' => 'secret',
            'status' => 'active',
        ], $overrides));
    }

    public function test_dashboard_offers_a_snippet_only_once_a_key_exists(): void
    {
        $vendor = $this->vendor();

        $this->actingAs($vendor, 'vendor')->get('/vendor/dashboard')
            ->assertOk()
            ->assertSee('Customise your widget')
            ->assertSee('YOUR_EMBED_KEY')
            ->assertDontSee('data-copy-target="embed-snippet"', false);

        $vendor->update(['embed_key' => 'pk_live_mine', 'allowed_origins' => ['shop.example.com']]);

        $this->get('/vendor/dashboard')
            ->assertSee('pk_live_mine')
            ->assertSee('data-copy-target="embed-snippet"', false)
            ->assertSee('value="shop.example.com"', false);
    }

    public function test_preview_works_without_a_key_and_ignores_allowed_origins(): void
    {
        $this->actingAs($this->vendor(['allowed_origins' => ['shop.example.com']]), 'vendor');

        $this->getJson('/vendor/widget-preview/products')->assertOk()->assertJsonStructure(['data']);
        $this->getJson('/vendor/widget-preview/parts?productId=1')->assertOk();
        $this->getJson('/vendor/widget-preview/questionnaires/trade-in')->assertOk()->assertJsonStructure(['data' => ['steps']]);
        $this->postJson('/vendor/widget-preview/calculate', [])->assertUnprocessable();
    }

    public function test_preview_requires_an_active_signed_in_vendor(): void
    {
        $this->getJson('/vendor/widget-preview/products')->assertUnauthorized();

        $this->actingAs($this->vendor(['status' => 'suspended']), 'vendor')
            ->getJson('/vendor/widget-preview/products')
            ->assertForbidden()
            ->assertJson(['code' => 'suspended_vendor']);
    }
}
