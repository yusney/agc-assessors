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

    /**
     * Separates the first paragraph, shown as the introduction, from the rest.
     * It stays in place when it holds a link, which plain text would lose.
     *
     * @return array{string, string}
     */
    public static function splitIntroduction(string $html): array
    {
        if (preg_match('/^\s*<p\b[^>]*>(.*?)<\/p>(.*)$/is', $html, $parts) !== 1 || stripos($parts[1], '<a') !== false) {
            return ['', $html];
        }

        $introduction = self::plain($parts[1]);
        $rest = $parts[2];

        return $introduction === '' ? ['', $html] : [$introduction, self::plain($rest) === '' && stripos($rest, '<img') === false ? '' : $rest];
    }

    private static function plain(string $html): string
    {
        $spaced = (string) preg_replace('/<(br|\/p|\/li|\/h[1-6]|\/div)\b[^>]*>/i', '$0 ', $html);

        return str(html_entity_decode(strip_tags($spaced), ENT_QUOTES | ENT_HTML5))->squish()->toString();
    }
}
