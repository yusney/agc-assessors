<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use AGC\Filament\Pages\ContactSettingsPage;
use AGC\Filament\Pages\FooterSettingsPage;
use AGC\Filament\Pages\SeoSettingsPage;
use AGC\Filament\Pages\SocialMediaSettingsPage;
use AGC\Filament\Pages\TrustBarSettingsPage;
use AGC\Filament\Pages\WorkWithUsSettingsPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Settings pages change site-wide data (such as the inbox that receives
 * enquiries), so they need an explicit permission. Filament allows custom
 * pages to every panel user unless the page restricts access itself.
 */
final class SettingsPagesAccessTest extends TestCase
{
    use RefreshDatabase;
    use RoleTestSetupTrait;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRolesAndPermissions();
        $this->withoutVite();
    }

    /** @return array<string, array{class-string}> */
    public static function settingsPages(): array
    {
        return [
            'contact' => [ContactSettingsPage::class],
            'footer' => [FooterSettingsPage::class],
            'seo' => [SeoSettingsPage::class],
            'social media' => [SocialMediaSettingsPage::class],
            'trust bar' => [TrustBarSettingsPage::class],
            'work with us' => [WorkWithUsSettingsPage::class],
        ];
    }

    /** @param class-string $page */
    #[DataProvider('settingsPages')]
    public function test_roles_without_the_page_permission_are_forbidden(string $page): void
    {
        foreach (['viewer', 'editor', 'manager'] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get($page::getUrl(panel: 'admin'))
                ->assertForbidden();
        }
    }

    /** @param class-string $page */
    #[DataProvider('settingsPages')]
    public function test_super_admin_can_open_the_page(string $page): void
    {
        $this->actingAs($this->userWithRole('super_admin'))
            ->get($page::getUrl(panel: 'admin'))
            ->assertOk();
    }

    /** @param class-string $page */
    #[DataProvider('settingsPages')]
    public function test_page_permission_grants_access(string $page): void
    {
        $permission = Permission::firstOrCreate([
            'name' => 'View:'.class_basename($page),
            'guard_name' => 'web',
        ]);
        $manager = $this->userWithRole('manager');
        $manager->givePermissionTo($permission);

        $this->actingAs($manager)
            ->get($page::getUrl(panel: 'admin'))
            ->assertOk();
    }
}
