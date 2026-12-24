<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Turns an icon name chosen in the panel into its character, so the page only
 * needs the small icon font. Unknown names are kept: the full font draws them.
 */
final class MaterialIcon
{
    public static function glyph(string $name): string
    {
        $code = config('icons.'.trim($name));

        return is_string($code) ? mb_chr((int) hexdec($code)) : $name;
    }
}
