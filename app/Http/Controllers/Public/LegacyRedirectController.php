<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Unlike Route::permanentRedirect(), keeps the query string so campaign
 * parameters survive the redirect.
 */
final class LegacyRedirectController extends Controller
{
    public function __invoke(Request $request, string $destination): RedirectResponse
    {
        $query = $request->getQueryString();

        return redirect($query === null ? $destination : $destination.'?'.$query, 301);
    }
}
