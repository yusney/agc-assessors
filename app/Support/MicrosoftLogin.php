<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Sign-in with the company's Microsoft 365 accounts. It stays off until the
 * credentials and the tenant of the company are configured.
 */
final class MicrosoftLogin
{
    public static function isEnabled(): bool
    {
        // "common" or "organizations" would accept accounts of any company.
        return filled(config('services.microsoft.client_id'))
            && filled(config('services.microsoft.client_secret'))
            && Str::isUuid(config('services.microsoft.tenant'));
    }

    /**
     * Uses the canonical domain, because Microsoft returns the visitor there
     * and the session must belong to the same one.
     */
    public static function url(): string
    {
        return rtrim((string) config('app.url'), '/').'/admin/auth/microsoft';
    }
}
