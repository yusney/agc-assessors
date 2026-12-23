<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\SearchIndexing;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps hosts other than the public domain out of search engines. Crawling is
 * not blocked in robots.txt because crawlers must be able to read the header.
 */
final class PreventIndexing
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! SearchIndexing::isAllowed($request)) {
            $response->headers->set('X-Robots-Tag', 'noindex');
        }

        return $response;
    }
}
