<?php

namespace Tests\Feature;

use App\Enums\Grading\ImageStatus;
use App\Models\GradingImage;
use App\Models\User;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\EditRole;
use Database\Seeders\ShieldSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HubPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();

        foreach (['ViewAny:GradingImage', 'View:GradingImage', 'Update:GradingImage', 'ViewAny:GradingBatch', 'View:ReviewGradingImages', 'ViewAny:Role', 'View:Role', 'Update:Role', 'ViewAny:Product'] as $name) {
            Permission::create(['name' => $name, 'guard_name' => 'web']);
        }
        Role::create(['name' => 'super_admin', 'guard_name' => 'web'])->givePermissionTo(Permission::all());
        $this->seed(ShieldSeeder::class);
    }

    /** @param  list<string>  $roles */
    #[DataProvider('access')]
    public function test_each_role_opens_only_its_own_panels(array $roles, int $admin, int $hub): void
    {
        $this->actingAs(User::factory()->create()->assignRole($roles));

        // The admin's own dashboard needs MySQL, so the check behind it is asked directly.
        $this->assertSame($admin === 200, auth()->user()->canAccessPanel(Filament::getPanel('admin')));
        $this->get('/hub')->assertStatus($hub);
    }

    public static function access(): array
    {
        return [
            'super_admin' => [['super_admin'], 200, 200],
            'editor' => [['editor'], 200, 200],
            'analyst' => [['analyst'], 200, 403],
            'viewer' => [['viewer'], 200, 403],
            'price collector' => [['price_collector'], 403, 200],
            'collector who is also a viewer' => [['price_collector', 'viewer'], 200, 200],
            'no role' => [[], 200, 403],
        ];
    }

    public function test_a_price_collector_is_turned_away_from_the_admin_and_the_photos(): void
    {
        $this->actingAs($this->user('price_collector'));

        foreach (['/admin', '/admin/products', '/admin/shield/roles', '/hub/cosmetic-grading/photos', '/hub/cosmetic-grading/batches', '/hub/cosmetic-grading/review'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->get('/hub')->assertOk()->assertSee('Nothing to do here yet')
            ->assertDontSee('Waiting for review')->assertDontSee('Back to admin')->assertDontSee('Cosmetic Grading');
    }

    public function test_the_hub_needs_a_login(): void
    {
        $this->get('/hub')->assertRedirect('/hub/login');
        $this->get('/hub/login')->assertOk()->assertSee('MezaTech Data Hub');
    }

    public function test_the_home_page_shows_what_is_waiting(): void
    {
        GradingImage::factory()->count(3)->create(['status' => ImageStatus::NEEDS_REVIEW]);
        $this->actingAs($this->user('editor'));

        $this->get('/hub')->assertOk()->assertSee('Back to admin')
            ->assertSeeInOrder(['Waiting for review', '3', 'Being labelled', '0'])
            ->assertSee('/hub/cosmetic-grading/review')->assertSee('tab=failed');
    }

    public function test_old_links_lead_to_the_hub_and_keep_their_filters(): void
    {
        foreach (['photos', 'review', 'batches', 'photos/5/file'] as $path) {
            $this->get("/admin/cosmetic-grading/{$path}")->assertRedirect("/hub/cosmetic-grading/{$path}");
        }
        $this->assertStringEndsWith(
            '/hub/cosmetic-grading/photos?filters%5Bbatch%5D%5Bvalue%5D=4',
            $this->get('/admin/cosmetic-grading/photos?filters[batch][value]=4')->headers->get('Location'),
        );
        $this->get('/admin/cosmetic-grading/other')->assertNotFound();
    }

    public function test_only_people_with_hub_access_see_its_link_in_the_admin(): void
    {
        $this->actingAs($this->user('editor'));
        $this->get('/admin/products')->assertOk()->assertSee('Data Hub')->assertDontSee('Cosmetic Grading');

        $this->actingAs($this->user('viewer'));
        $this->get('/admin/products')->assertOk()->assertDontSee('Data Hub');
    }

    public function test_saving_a_role_in_the_admin_keeps_its_hub_permissions(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->user('super_admin'));
        $editor = Role::findByName('editor');
        $before = $editor->permissions->pluck('name')->filter(fn (string $name): bool => str_contains($name, 'Grading'))->sort()->values();
        $this->assertCount(5, $before);

        Livewire::test(EditRole::class, ['record' => $editor->id])->call('save')->assertHasNoFormErrors();

        $after = $editor->fresh()->permissions->pluck('name')->filter(fn (string $name): bool => str_contains($name, 'Grading'))->sort()->values();
        $this->assertSame($before->all(), $after->all());
    }

    private function user(string $role): User
    {
        return User::factory()->create()->assignRole($role);
    }
}
