<?php

declare(strict_types=1);

namespace App\Mcp;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Keeps only the classes and styles that the panel editor writes. Any other
 * could cover the page or load something from another site.
 */
final class EditorAttributes implements AttributeSanitizerInterface
{
    private const CLASSES = ['color', 'lead', 'grid-layout', 'grid-layout-col'];

    private const STYLES = [
        '/^text-align:\s*(?:start|center|end|left|right|justify)$/Di',
        '/^--(?:dark-)?color:\s*(?:#[0-9a-f]{3,8}|[a-z]+|(?:rgb|hsl|oklch)a?\([0-9a-z.,%\/\s-]+\))$/Di',
        '/^--cols:\s*repeat\(\d{1,2}, minmax\(0, 1fr\)\)$/D',
        '/^--col-span:\s*span \d{1,2} \/ span \d{1,2}$/D',
        '/^(?:width|height):\s*\d{1,4}(?:\.\d+)?(?:px|%|rem|em)$/Di',
    ];

    public function getSupportedElements(): ?array
    {
        return null;
    }

    public function getSupportedAttributes(): ?array
    {
        return ['class', 'style'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        if ($attribute === 'class') {
            return implode(' ', array_intersect(preg_split('/\s+/', trim($value)) ?: [], self::CLASSES)) ?: null;
        }

        $kept = array_filter(array_map(trim(...), explode(';', $value)), function (string $style): bool {
            foreach (self::STYLES as $allowed) {
                if (preg_match($allowed, $style) === 1) {
                    return true;
                }
            }

            return false;
        });

        return implode('; ', $kept) ?: null;
    }
}
