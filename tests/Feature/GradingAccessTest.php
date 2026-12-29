<?php

namespace Tests\Feature;

use App\Models\Annotation;
use App\Models\AnnotationSet;
use App\Models\GradingBatch;
use App\Models\GradingImage;
use App\Models\GradingReview;
use App\Models\User;
use Database\Seeders\ShieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GradingAccessTest extends TestCase
{
    use RefreshDatabase;

    private const MODELS = [
        GradingImage::class => ['viewAny', 'view', 'update'],
        GradingBatch::class => ['viewAny', 'view', 'create', 'update'],
        AnnotationSet::class => ['viewAny', 'view', 'create'],
        Annotation::class => ['viewAny', 'view', 'create'],
        GradingReview::class => ['viewAny', 'view', 'create'],
    ];

    private const ABILITIES = [
        'viewAny', 'view', 'create', 'update', 'delete', 'deleteAny', 'forceDelete',
        'forceDeleteAny', 'restore', 'restoreAny', 'replicate', 'reorder',
    ];

    private const SHIELD_PREFIXES = [
        'ViewAny', 'View', 'Create', 'Update', 'Delete', 'Restore',
        'ForceDelete', 'ForceDeleteAny', 'RestoreAny', 'Replicate', 'Reorder',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        // What shield:generate creates once the grading screens exist, plus one ordinary resource.
        foreach (['GradingImage', 'GradingBatch', 'Product'] as $subject) {
            foreach (self::SHIELD_PREFIXES as $prefix) {
                Permission::create(['name' => "{$prefix}:{$subject}", 'guard_name' => 'web']);
            }
        }
        Permission::create(['name' => 'View:ReviewGradingImages', 'guard_name' => 'web']);

        // Shield itself gives super_admin every permission.
        Role::create(['name' => 'super_admin', 'guard_name' => 'web'])->givePermissionTo(Permission::all());
    }

    #[DataProvider('allowedRoles')]
    public function test_allowed_roles_can_do_only_what_the_screens_offer(string $role): void
    {
        $this->seed(ShieldSeeder::class);
        $user = $this->userWith($role);

        foreach (self::MODELS as $model => $allowed) {
            foreach (self::ABILITIES as $ability) {
                $this->assertSame(
                    in_array($ability, $allowed, true),
                    $user->can($ability, new $model),
                    "{$role} {$ability} ".class_basename($model),
                );
            }
        }
        $this->assertTrue($user->can('View:ReviewGradingImages'));
    }

    public static function allowedRoles(): array
    {
        return [['super_admin'], ['editor']];
    }

    #[DataProvider('refusedRoles')]
    public function test_other_roles_can_do_nothing(?string $role): void
    {
        $this->seed(ShieldSeeder::class);
        $user = $this->userWith($role);

        foreach (array_keys(self::MODELS) as $model) {
            foreach (self::ABILITIES as $ability) {
                $this->assertFalse($user->can($ability, new $model), "{$ability} ".class_basename($model));
            }
        }
        $this->assertFalse($user->can('View:ReviewGradingImages'));
    }

    public static function refusedRoles(): array
    {
        return ['analyst' => ['analyst'], 'viewer' => ['viewer'], 'no role' => [null]];
    }

    public function test_seeding_takes_back_access_granted_earlier(): void
    {
        $viewer = Role::create(['name' => 'viewer', 'guard_name' => 'web']);
        $viewer->givePermissionTo('ViewAny:GradingImage');

        $this->seed(ShieldSeeder::class);

        $this->assertFalse($this->userWith('viewer')->can('viewAny', GradingImage::class));
    }

    public function test_other_resources_keep_their_default_access(): void
    {
        $this->seed(ShieldSeeder::class);

        $this->assertTrue($this->userWith('viewer')->can('ViewAny:Product'));
        $this->assertTrue($this->userWith('analyst')->can('View:Product'));
        $this->assertTrue($this->userWith('editor')->can('Delete:Product'));
        $this->assertFalse($this->userWith('viewer')->can('Update:Product'));
    }

    private function userWith(?string $role): User
    {
        $user = User::factory()->create();

        return $role === null ? $user : $user->assignRole($role);
    }
}
