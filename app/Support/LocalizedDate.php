<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;

/** Dates written out in the language of the page. */
final class LocalizedDate
{
    public static function long(\DateTimeInterface $date): string
    {
        return CarbonImmutable::instance($date)->locale(app()->getLocale())->isoFormat('LL');
    }
}
