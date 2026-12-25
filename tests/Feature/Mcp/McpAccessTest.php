<?php

declare(strict_types=1);

namespace Tests\Feature\Mcp;

use AGC\Filament\Resources\McpTokenResource\Pages\ListMcpTokens;
use AGC\Infrastructure\Persistence\Eloquent\Models\McpToken;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;

final class McpAccessTest extends McpTestCase
{
    public function test_only_a_usable_token_opens_the_server(): void
    {
        [$token, $plain] = McpToken::issue($this->admin, 'Claude', now()->addDay());

        $this->rpc(null, 'tools/list')->assertUnauthorized();
        $this->rpc('agc_wrong', 'tools/list')->assertUnauthorized();
        $this->rpc($token->token_hash, 'tools/list')->assertUnauthorized();
        $this->postJson('/mcp?token='.$plain.'&access_token='.$plain, ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertUnauthorized();
        $this->assertNull($token->refresh()->last_used_at);

        $names = $this->rpc($plain, 'tools/list')->assertOk()->json('result.tools.*.name');
        $this->assertSame(['list-content', 'get-content', 'list-changes'], $names);
        $this->assertNotNull($token->refresh()->last_used_at);
    }

    public function test_a_browser_session_does_not_open_the_server(): void
    {
        $this->actingAs($this->admin);
        $this->rpc(null, 'tools/list')->assertUnauthorized();
        $this->get('/mcp')->assertUnauthorized();
        $this->delete('/mcp')->assertUnauthorized();
    }

    public function test_malformed_requests_are_refused_before_anything_else(): void
    {
        $this->postJson('/mcp', ['method' => 'x'], ['MCP-Protocol-Version' => '1999-01-01'])->assertUnauthorized();
        $this->postJson('/mcp', ['method' => 'x'], ['Origin' => 'https://evil.example'])->assertUnauthorized();
    }

    public function test_assistant_traffic_does_not_use_up_the_limit_of_the_public_forms(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->rpc('agc_wrong', 'tools/list');
        }
        $this->assertNotSame(429, $this->post('/newsletter', [])->getStatusCode());
    }

    public function test_tokens_stop_when_revoked_expired_or_when_their_creator_loses_the_role(): void
    {
        [$revoked, $revokedPlain] = McpToken::issue($this->admin, 'A', now()->addDay());
        $revoked->revoke();
        $this->rpc($revokedPlain, 'tools/list')->assertUnauthorized();

        [, $plain] = McpToken::issue($this->admin, 'B', now()->addDay());
        $this->travel(2)->days();
        $this->rpc($plain, 'tools/list')->assertUnauthorized();
        $this->travelBack();

        $this->rpc($plain, 'tools/list')->assertOk();
        $this->admin->syncRoles(['manager']);
        $this->rpc($plain, 'tools/list')->assertUnauthorized();
    }

    public function test_the_plain_token_is_never_stored(): void
    {
        [$token, $plain] = McpToken::issue($this->admin, 'Claude', now()->addDay());

        $this->assertStringNotContainsString($plain, json_encode($token->refresh()->getAttributes(), JSON_THROW_ON_ERROR));
        $this->assertArrayNotHasKey('token_hash', $token->toArray());
    }

    public function test_attempts_are_limited(): void
    {
        for ($i = 0; $i < 120; $i++) {
            $this->rpc('agc_wrong', 'tools/list');
        }
        $this->rpc('agc_wrong', 'tools/list')->assertTooManyRequests();
        $this->call('POST', '/mcp')->assertTooManyRequests()->assertHeader('Content-Type', 'application/json');
    }

    public function test_admin_creates_a_token_seen_once_and_revokes_it(): void
    {
        $this->withoutVite();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->admin);

        $page = Livewire::test(ListMcpTokens::class)
            ->callAction('issue', ['name' => 'Claude', 'days' => 30])
            ->assertHasNoFormErrors()
            ->assertActionMounted('showToken');

        $token = McpToken::sole();
        $plain = data_get($page->instance()->mountedActions, '0.arguments.token');
        $this->assertSame(hash('sha256', (string) $plain), $token->token_hash);
        $this->assertFalse($token->can_write);
        $this->assertTrue($token->expires_at->isSameDay(now()->addDays(30)));
        $page->assertMountedActionModalSee($plain);
        $this->get('/admin/mcp-tokens')->assertOk()->assertSee('Claude')->assertDontSee($plain)->assertDontSee($token->token_hash);

        Livewire::test(ListMcpTokens::class)->callAction(TestAction::make('revoke')->table($token));
        $this->assertFalse($token->refresh()->isUsable());
    }

    #[TestWith(['manager'])]
    #[TestWith(['editor'])]
    #[TestWith(['viewer'])]
    public function test_other_roles_cannot_see_the_tokens(string $role): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->userWithRole($role));
        $this->get('/admin/mcp-tokens')->assertForbidden();
        Livewire::test(ListMcpTokens::class)->assertForbidden();
    }
}
