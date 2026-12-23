<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class TwoStepLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function admin(): User
    {
        $user = User::factory()->create(['password' => 'correct-password']);
        $user->assignRole(Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']));

        return $user;
    }

    private function provider(): AppAuthentication
    {
        $provider = Filament::getPanel('admin')->getMultiFactorAuthenticationProviders()['app'] ?? null;
        $this->assertInstanceOf(AppAuthentication::class, $provider);

        return $provider;
    }

    public function test_users_without_two_step_login_enter_with_their_password(): void
    {
        $user = $this->admin();

        Livewire::test(Login::class)
            ->fillForm(['email' => $user->email, 'password' => 'correct-password'])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_password_alone_is_not_enough_once_enabled(): void
    {
        $user = $this->admin();
        $provider = $this->provider();
        $provider->saveSecret($user, $provider->generateSecret());

        $login = Livewire::test(Login::class)
            ->fillForm(['email' => $user->email, 'password' => 'correct-password'])
            ->call('authenticate');
        $this->assertGuest();

        $login->fillForm(['app' => ['code' => '000000']], 'multiFactorChallengeForm')->call('authenticate');
        $this->assertGuest();

        $login->fillForm(['app' => ['code' => $provider->getCurrentCode($user)]], 'multiFactorChallengeForm')
            ->call('authenticate')
            ->assertHasNoFormErrors([], 'multiFactorChallengeForm');
        $this->assertAuthenticatedAs($user);
    }

    public function test_recovery_codes_are_offered_and_secrets_are_protected(): void
    {
        $user = $this->admin();
        $provider = $this->provider();
        $this->assertTrue($provider->isRecoverable());

        $secret = $provider->generateSecret();
        $provider->saveSecret($user, $secret);

        $this->assertStringNotContainsString($secret, (string) DB::table('users')->value('app_authentication_secret'));
        $this->assertArrayNotHasKey('app_authentication_secret', $user->fresh()->toArray());
        $this->assertArrayNotHasKey('app_authentication_recovery_codes', $user->fresh()->toArray());
    }

    public function test_every_panel_user_can_open_their_profile_to_enable_it(): void
    {
        $this->actingAs($this->admin())->get('/admin/profile')->assertOk();
    }
}
