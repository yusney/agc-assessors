<?php

declare(strict_types=1);

use App\Http\Middleware\AuthenticateMcpToken;
use App\Mcp\ContentServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

// The group runs before the checks of the package, and the limit has its own
// counter so assistants and the public forms do not use up each other's.
Route::middleware(['throttle:120,1,mcp', AuthenticateMcpToken::class])
    ->group(fn () => Mcp::web('/mcp', ContentServer::class));
