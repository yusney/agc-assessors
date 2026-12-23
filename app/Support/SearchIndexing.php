<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;

final class SearchIndexing
{
    public static function isAllowed(Request $request): bool
    {
        return in_array($request->getHost(), (array) config('seo.indexable_hosts'), true);
    }
}
