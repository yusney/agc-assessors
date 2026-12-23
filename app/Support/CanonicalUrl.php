<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Resolves the canonical URL typed in the admin panel, which is a single value
 * shared by every language.
 */
final class CanonicalUrl
{
    public static function resolve(?string $configured, string $default): string
    {
        $configured = trim((string) $configured);

        if (str_starts_with($configured, '/') && ! str_starts_with($configured, '//')) {
            return self::localized($configured);
        }

        if (preg_match('#^https?://#i', $configured) !== 1 || filter_var($configured, FILTER_VALIDATE_URL) === false) {
            return $default;
        }

        // A page must not declare its version in another language as canonical.
        if (strcasecmp((string) parse_url($configured, PHP_URL_HOST), (string) parse_url((string) config('app.url'), PHP_URL_HOST)) === 0) {
            return self::localized((string) (parse_url($configured, PHP_URL_PATH) ?: '/'));
        }

        return $configured;
    }

    private static function localized(string $path): string
    {
        return LocalizedUrl::to(LocalizedUrl::withoutLocale($path), app()->getLocale());
    }
}
