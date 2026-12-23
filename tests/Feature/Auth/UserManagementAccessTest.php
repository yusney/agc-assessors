<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use AGC\Filament\Resources\Curator\Pages\CustomListMedia;
use AGC\Filament\Resources\UserResource\Pages\CreateUser;
use AGC\Filament\Resources\UserResource\Pages\EditUser;
use AGC\Filament\Resources\UserResource\Pages\ListUsers;
use App\Models\User;
use Awcodes\Curator\Models\Media;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class UserManagementAccessTest extends TestCase
{
    use RefreshDatabase;
    use RoleTestSetupTrait;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->setUpRolesAndPermissions();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    #[TestWith(['manager'])]
    #[TestWith(['editor'])]
    #[TestWith(['viewer'])]
    public function test_other_roles_cannot_reach_user_management(string $role): void
    {
        $target = User::factory()->create();
        $this->actingAs($this->userWithRole($role));

        foreach (['/admin/users', '/admin/users/create', "/admin/users/{$target->id}/edit"] as $url) {
            $this->get($url)->assertForbidden();
        }
        Livewire::test(CreateUser::class)->assertForbidden();
        Livewire::test(EditUser::class, ['record' => $target->id])->assertForbidden();
    }

    public function test_super_admin_manages_users_and_roles(): void
    {
        $this->actingAs($this->userWithRole('super_admin'));
        $this->get('/admin/users')->assertOk();

        $this->createUser('super_admin')->assertHasNoFormErrors();

        $this->assertTrue(User::where('email', 'new@example.com')->firstOrFail()->hasRole('super_admin'));
    }

    public function test_delegated_user_managers_cannot_grant_or_touch_super_admins(): void
    {
        $delegate = $this->userWithRole('manager');
        foreach (['ViewAny', 'View', 'Create', 'Update', 'Delete'] as $ability) {
            $delegate->givePermissionTo(Permission::findOrCreate("{$ability}:User", 'web'));
        }
        $superAdmin = $this->userWithRole('super_admin');
        $this->actingAs($delegate);

        $this->createUser('super_admin')->assertHasFormErrors(['roles.0']);
        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);

        $this->createUser('editor')->assertHasNoFormErrors();
        $this->assertTrue(User::where('email', 'new@example.com')->firstOrFail()->hasRole('editor'));

        $this->get("/admin/users/{$superAdmin->id}/edit")->assertForbidden();
        $this->assertFalse($delegate->can('update', $superAdmin));
        $this->assertFalse($delegate->can('delete', $superAdmin));
        $this->assertFalse($delegate->can('deleteAny', User::class));
        $this->assertTrue($delegate->can('update', User::factory()->create()));
    }

    public function test_every_panel_resource_has_a_policy(): void
    {
        foreach (Filament::getPanel('admin')->getResources() as $resource) {
            $this->assertNotNull(Gate::getPolicyFor($resource::getModel()), "{$resource} is open to every role");
        }
    }

    public function test_media_library_follows_content_permissions(): void
    {
        $media = new Media;

        foreach (['manager' => true, 'editor' => true, 'viewer' => false] as $role => $writes) {
            $user = $this->userWithRole($role);
            $this->assertTrue($user->can('viewAny', Media::class), $role);
            foreach (['create' => Media::class, 'update' => $media, 'delete' => $media] as $ability => $argument) {
                $this->assertSame($writes, $user->can($ability, $argument), "{$role} {$ability}");
            }
        }
    }

    public function test_bulk_delete_skips_super_admins_for_delegated_managers(): void
    {
        $delegate = $this->userWithRole('manager');
        foreach (['ViewAny', 'Delete', 'DeleteAny'] as $ability) {
            $delegate->givePermissionTo(Permission::findOrCreate("{$ability}:User", 'web'));
        }
        $superAdmin = $this->userWithRole('super_admin');
        $other = User::factory()->create();
        $this->actingAs($delegate);

        Livewire::test(ListUsers::class)->callTableBulkAction('delete', [$superAdmin->id, $other->id]);

        $this->assertModelExists($superAdmin);
        $this->assertModelMissing($other);
    }

    public function test_viewers_cannot_create_or_delete_media_folders(): void
    {
        $disk = Storage::fake(config('curator.default_disk', 'public'));
        $disk->makeDirectory('logos');
        $this->actingAs($this->userWithRole('viewer'));

        Livewire::test(CustomListMedia::class)->assertActionHidden('createDirectory');
        Livewire::test(CustomListMedia::class)
            ->call('setDirectory', 'logos')
            ->assertActionHidden('deleteDirectory')
            ->call('deleteActiveDirectory')
            ->assertForbidden();

        $this->assertTrue($disk->exists('logos'));
    }

    public function test_editors_can_create_and_delete_media_folders(): void
    {
        $disk = Storage::fake(config('curator.default_disk', 'public'));
        $this->actingAs($this->userWithRole('editor'));

        Livewire::test(CustomListMedia::class)->callAction('createDirectory', ['name' => 'logos']);
        $this->assertTrue($disk->exists('logos'));

        Livewire::test(CustomListMedia::class)->call('setDirectory', 'logos')->callAction('deleteDirectory');
        $this->assertFalse($disk->exists('logos'));
    }

    private function createUser(string $role): Testable
    {
        return Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'New', 'email' => 'new@example.com', 'password' => 'Password-123', 'roles' => [Role::findByName($role, 'web')->id]])
            ->call('create');
    }
}
