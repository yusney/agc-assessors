<?php

declare(strict_types=1);

namespace App\Support;

/** Plain text of a rich description, for cards and page previews. */
final class TextSummary
{
    /** The introduction before the first list; the whole text when there is none. */
    public static function of(string $html): string
    {
        $intro = self::plain((string) preg_replace('/<(ul|ol)\b.*/is', '', $html));

        return $intro !== '' ? $intro : self::plain($html);
    }

    private static function plain(string $html): string
    {
        $spaced = (string) preg_replace('/<(br|\/p|\/li|\/h[1-6]|\/div)\b[^>]*>/i', '$0 ', $html);

        return str(html_entity_decode(strip_tags($spaced), ENT_QUOTES | ENT_HTML5))->squish()->toString();
    }
}
