<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Filament\Notifications\Notification;
use Firebase\JWT\JWT;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Socialite\Facades\Socialite;
use OpenSSLAsymmetricKey;
use PHPUnit\Framework\Attributes\TestWith;
use Psr\Http\Message\RequestInterface;
use Tests\TestCase;

/**
 * Runs the real Microsoft provider against signed responses; only the network
 * is replaced.
 */
final class MicrosoftLoginTest extends TestCase
{
    use RefreshDatabase;
    use RoleTestSetupTrait;

    private const TENANT = '11111111-2222-4333-8444-555555555555';

    private const CLIENT = '99999999-8888-4777-8666-555555555555';

    private const NO_ACCESS = 'Esta cuenta de Microsoft no tiene acceso al panel. Pide a un administrador que la dé de alta.';

    private const NOT_VERIFIED = 'No se pudo comprobar la cuenta de Microsoft. Vuelve a intentarlo.';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->setUpRolesAndPermissions();
    }

    #[TestWith([null])]
    #[TestWith(['common'])]
    #[TestWith(['organizations'])]
    public function test_it_is_off_without_the_tenant_of_the_company(?string $tenant): void
    {
        $this->configure(['tenant' => $tenant]);

        $this->get('/admin/login')->assertOk()->assertDontSee('Entrar con Microsoft');
        $this->get('/admin/auth/microsoft')->assertNotFound();
        $this->get('/admin/auth/microsoft/callback')->assertNotFound();
    }

    #[TestWith(['client_id'])]
    #[TestWith(['client_secret'])]
    public function test_it_is_off_without_credentials(string $missing): void
    {
        $this->configure([$missing => null]);

        $this->get('/admin/login')->assertOk()->assertDontSee('Entrar con Microsoft');
        $this->get('/admin/auth/microsoft')->assertNotFound();
    }

    public function test_the_login_page_offers_microsoft_next_to_the_password(): void
    {
        $this->configure();

        $this->get('/admin/login')->assertOk()
            ->assertSee('Entrar con Microsoft')
            ->assertSee('href="'.config('app.url').'/admin/auth/microsoft"', false)
            ->assertSee('data.password', false);
    }

    public function test_it_sends_the_visitor_to_the_company_tenant(): void
    {
        $this->configure();

        $location = (string) $this->get('/admin/auth/microsoft')->assertRedirect()->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $this->assertStringStartsWith('https://login.microsoftonline.com/'.self::TENANT.'/oauth2/v2.0/authorize?', $location);
        $this->assertSame(self::CLIENT, $query['client_id']);
        $this->assertSame(rtrim((string) config('app.url'), '/').'/admin/auth/microsoft/callback', $query['redirect_uri']);
        $this->assertNotEmpty($query['state']);
    }

    public function test_a_company_account_enters_as_its_panel_user(): void
    {
        $this->configure();
        $user = $this->userWithRole('editor');
        $user->forceFill(['email' => 'Anna@Company.test'])->save();
        $users = User::count();

        $this->signIn(['userPrincipalName' => 'anna@company.test'])->assertRedirect('/admin');

        $this->assertAuthenticatedAs($user);
        $this->assertSame($users, User::count());
        $this->assertSame(['editor'], $user->fresh()->getRoleNames()->all());
    }

    public function test_accounts_that_are_not_in_the_panel_are_refused(): void
    {
        $this->configure();
        $users = User::count();

        $this->assertRefused($this->signIn(['userPrincipalName' => 'stranger@company.test']), self::NO_ACCESS);

        $this->assertSame($users, User::count());
    }

    public function test_panel_users_without_a_role_are_refused(): void
    {
        $this->configure();
        User::factory()->create(['email' => 'anna@company.test']);

        $this->assertRefused($this->signIn(), self::NO_ACCESS);
    }

    public function test_the_contact_address_does_not_identify_the_account(): void
    {
        $this->configure();
        $this->panelUser();

        $this->assertRefused($this->signIn([
            'userPrincipalName' => 'guest_example.com#EXT#@company.onmicrosoft.com',
            'mail' => 'anna@company.test',
        ]), self::NO_ACCESS);
    }

    public function test_tokens_from_another_company_are_refused(): void
    {
        $this->configure();
        $this->panelUser();
        $other = 'aaaaaaaa-2222-4333-8444-555555555555';

        $this->assertRefused($this->signIn(claims: ['tid' => $other]), self::NOT_VERIFIED);
        $this->assertRefused($this->signIn(claims: ['tid' => $other, 'iss' => "https://login.microsoftonline.com/{$other}/v2.0"]), self::NOT_VERIFIED);
        $this->assertRefused($this->signIn(claims: ['aud' => 'another-application']), self::NOT_VERIFIED);
        $this->assertRefused($this->signIn(claims: ['exp' => time() - 3600]), self::NOT_VERIFIED);
    }

    public function test_unsigned_or_missing_identity_is_refused(): void
    {
        $this->configure();
        $this->panelUser();

        $this->assertRefused($this->signIn(signingKey: $this->newKey()), self::NOT_VERIFIED);
        $this->assertRefused($this->signIn(withIdToken: false), self::NOT_VERIFIED);
    }

    public function test_a_response_that_was_not_requested_is_refused(): void
    {
        $this->configure();
        $this->panelUser();
        $this->get('/admin/auth/microsoft');
        Socialite::forgetDrivers();

        $this->assertRefused($this->get('/admin/auth/microsoft/callback?code=abc&state=forged'), self::NOT_VERIFIED);
    }

    public function test_cancelling_returns_to_the_login_page(): void
    {
        $this->configure();

        $this->assertRefused($this->get('/admin/auth/microsoft/callback?error=access_denied&state=x'), 'No se completó el acceso con Microsoft.');
        $this->get('/admin/login')->assertOk();
    }

    /** @param array<string, mixed> $override */
    private function configure(array $override = []): void
    {
        config(['services.microsoft' => [
            ...config('services.microsoft', []),
            'client_id' => self::CLIENT,
            'client_secret' => 'secret',
            'tenant' => self::TENANT,
            ...$override,
        ]]);
    }

    private function panelUser(): User
    {
        $user = $this->userWithRole('editor');
        $user->forceFill(['email' => 'anna@company.test'])->save();

        return $user;
    }

    private function assertRefused(TestResponse $response, string $reason): void
    {
        $response->assertRedirect('/admin/login');
        Notification::assertNotified($reason);
        $this->assertGuest();
    }

    private function newKey(): OpenSSLAsymmetricKey
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $this->assertInstanceOf(OpenSSLAsymmetricKey::class, $key);

        return $key;
    }

    /**
     * @param  array<string, mixed>  $profile
     * @param  array<string, mixed>  $claims
     */
    private function signIn(array $profile = [], array $claims = [], ?OpenSSLAsymmetricKey $signingKey = null, bool $withIdToken = true): TestResponse
    {
        cache()->flush();
        $issuer = 'https://login.microsoftonline.com/'.self::TENANT.'/v2.0';
        $published = $this->newKey();
        $rsa = openssl_pkey_get_details($published)['rsa'];
        $token = JWT::encode(
            ['iss' => $issuer, 'aud' => self::CLIENT, 'tid' => self::TENANT, 'iat' => time(), 'exp' => time() + 600, ...$claims],
            $signingKey ?? $published,
            'RS256',
            'key-1',
        );

        $answers = [
            '/oauth2/v2.0/token' => ['access_token' => 'token', ...($withIdToken ? ['id_token' => $token] : [])],
            '/.well-known/openid-configuration' => ['issuer' => $issuer, 'jwks_uri' => 'https://login.microsoftonline.com/keys', 'id_token_signing_alg_values_supported' => ['RS256']],
            '/keys' => ['keys' => [['kty' => 'RSA', 'use' => 'sig', 'kid' => 'key-1', 'n' => JWT::urlsafeB64Encode($rsa['n']), 'e' => JWT::urlsafeB64Encode($rsa['e'])]]],
            '/v1.0/me' => ['id' => 'object-id', 'displayName' => 'Anna', 'mail' => null, 'userPrincipalName' => 'anna@company.test', ...$profile],
        ];

        config(['services.microsoft.guzzle' => ['handler' => HandlerStack::create(
            function (RequestInterface $request) use ($answers): PromiseInterface {
                foreach ($answers as $path => $body) {
                    if (str_ends_with($request->getUri()->getPath(), $path)) {
                        return Create::promiseFor(new Response(200, [], json_encode($body, JSON_THROW_ON_ERROR)));
                    }
                }

                return Create::promiseFor(new Response(404));
            },
        )]]);

        // Each request builds its own provider in production.
        Socialite::forgetDrivers();
        parse_str((string) parse_url((string) $this->get('/admin/auth/microsoft')->headers->get('Location'), PHP_URL_QUERY), $query);
        Socialite::forgetDrivers();

        return $this->get('/admin/auth/microsoft/callback?code=abc&state='.($query['state'] ?? ''));
    }
}
