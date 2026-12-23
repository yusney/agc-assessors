<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Nginx already replaces REMOTE_ADDR with the visitor address. The forwarded
 * chain ends in a shared Cloudflare address, and its start can be forged.
 */
final class ClientIpTest extends TestCase
{
    public function test_visitor_ip_comes_from_the_address_resolved_by_nginx(): void
    {
        Route::get('/_ip', fn (Request $request) => $request->ip().' '.$request->getSchemeAndHttpHost());

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])
            ->get('http://localhost/_ip', [
                'X-Forwarded-For' => '203.0.113.77, 198.51.100.7, 162.158.123.224',
                'X-Forwarded-Proto' => 'https',
            ])
            ->assertSeeText('198.51.100.7 https://localhost');
    }
}
