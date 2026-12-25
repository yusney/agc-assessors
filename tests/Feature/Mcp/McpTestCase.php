<?php

declare(strict_types=1);

namespace Tests\Feature\Mcp;

use AGC\Infrastructure\Persistence\Eloquent\Models\McpToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Auth\RoleTestSetupTrait;
use Tests\TestCase;

abstract class McpTestCase extends TestCase
{
    use RefreshDatabase;
    use RoleTestSetupTrait;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRolesAndPermissions();
        $this->admin = $this->userWithRole('super_admin');
    }

    /** @param array<string, mixed> $params */
    protected function rpc(?string $token, string $method, array $params = []): TestResponse
    {
        $headers = $token === null ? [] : ['Authorization' => 'Bearer '.$token];

        return $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params], $headers);
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array{error: bool, text: string, data: mixed}
     */
    protected function callTool(string $name, array $arguments = [], bool $canWrite = false): array
    {
        [, $plain] = McpToken::issue($this->admin, $canWrite ? 'Writer' : 'Reader', now()->addDay(), $canWrite);
        $result = $this->rpc($plain, 'tools/call', ['name' => $name, 'arguments' => (object) $arguments])->assertOk()->json('result');
        $text = (string) data_get($result, 'content.0.text');

        return ['error' => (bool) data_get($result, 'isError'), 'text' => $text, 'data' => json_decode($text, true)];
    }
}
