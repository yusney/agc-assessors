<?php

declare(strict_types=1);

use App\Http\Middleware\AuthenticateMcpToken;
use App\Mcp\ContentServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp', ContentServer::class)->middleware(['throttle:120,1', AuthenticateMcpToken::class]);
