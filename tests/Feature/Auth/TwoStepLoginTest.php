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

    public function test_enabling_it_ends_other_sessions_and_remembered_logins(): void
    {
        config(['session.driver' => 'database']);
        $user = $this->admin();
        $other = $this->admin();
        $user->forceFill(['remember_token' => 'old-token'])->save();
        $this->actingAs($user);
        $current = session()->getId();
        foreach ([$current => $user, 'elsewhere' => $user, 'someone-else' => $other] as $id => $owner) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $owner->id, 'payload' => '', 'last_activity' => time()]);
        }

        $provider = $this->provider();
        $provider->saveSecret($user, $provider->generateSecret());

        $this->assertNotSame('old-token', $user->fresh()->remember_token);
        $this->assertNotEmpty($user->fresh()->remember_token);
        $this->assertEqualsCanonicalizing([$current, 'someone-else'], DB::table('sessions')->pluck('id')->all());
    }

    public function test_disabling_it_keeps_other_sessions(): void
    {
        config(['session.driver' => 'database']);
        $user = $this->admin();
        $provider = $this->provider();
        $provider->saveSecret($user, $provider->generateSecret());
        $token = $user->fresh()->remember_token;
        DB::table('sessions')->insert(['id' => 'elsewhere', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $provider->saveSecret($user, null);

        $this->assertFalse($provider->isEnabled($user->fresh()));
        $this->assertSame($token, $user->fresh()->remember_token);
        $this->assertDatabaseHas('sessions', ['id' => 'elsewhere']);
    }
}
