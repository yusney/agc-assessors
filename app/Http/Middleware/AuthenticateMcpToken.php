<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use AGC\Infrastructure\Persistence\Eloquent\Models\McpToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AuthenticateMcpToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = McpToken::findUsable((string) $request->bearerToken());

        if ($token === null) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $token->markUsed();
        app()->instance(McpToken::class, $token);

        return $next($request);
    }
}
