<?php

declare(strict_types=1);

namespace App\Mcp;

use Illuminate\Validation\ValidationException;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/** Checks a value before it reaches the public site. */
final class FieldRules
{
    /** Printed as HTML by the public views. */
    private const HTML = ['service:description', 'news:body', 'page:content', 'setting:form_privacy_text'];

    private const REQUIRED = [
        'title.ca', 'name', 'name.ca', 'label.ca', 'role.ca',
        'settings.stats.*.value', 'settings.stats.*.label.ca', 'settings.testimonials.*.name', 'settings.testimonials.*.text',
        'label_ca', 'label_es', 'label_en', '*.title_ca', '*.title_es', '*.title_en',
        'nav_links.*.label_ca', 'nav_links.*.label_es', 'nav_links.*.label_en',
        'legal_links.*.label_ca', 'legal_links.*.label_es', 'legal_links.*.label_en', 'benefits.*.title.ca',
    ];

    private const MAX_LENGTH = [
        'seo_title' => 70, 'seo_description' => 160, 'image_alt' => 125, 'manager_name' => 120, 'manager_role' => 120,
        'body' => 5000, 'bio' => 5000, 'manager_bio' => 5000, 'description' => 5000, 'text' => 5000, 'subtitle' => 1000,
        'excerpt' => 1000, 'hero_subtitle' => 1000, 'form_intro' => 5000, 'form_success_message' => 1000, 'opening_hours' => 1000,
    ];

    private const MAX_HTML = 100_000;

    /** @param  string  $type  content type, or "setting" */
    public static function clean(string $type, string $id, string $path, mixed $value): string|int|bool
    {
        $name = preg_replace('/(?:^|[._])(?:ca|es|en)$/', '', $path);
        $name = (string) substr((string) strrchr('.'.$name, '.'), 1);

        if (in_array($name, ['is_active', 'active', 'published'], true)) {
            is_bool($value) || self::fail($path, 'must be true or false.');
            $name === 'published' && $value && self::fail($path, 'only a person can publish, in the panel.');

            return $value;
        }

        if ($name === 'sort_order') {
            is_int($value) && $value >= 0 && $value <= 1000 || self::fail($path, 'must be a whole number from 0 to 1000.');

            return $value;
        }

        is_string($value) && mb_check_encoding($value) && ! str_contains($value, "\0") || self::fail($path, 'must be text.');
        $value = trim($value);

        if (in_array("{$type}:{$name}", self::HTML, true)) {
            mb_strlen($value) <= self::MAX_HTML || self::fail($path, 'is too long.');

            return trim(self::sanitizer()->sanitize($value));
        }

        if ($type === ContentCatalog::SETTING && str_starts_with($id, 'seo.global.')) {
            $name = str_ends_with($id, '.title') ? 'seo_title' : 'seo_description';
        }

        $isLink = in_array($name, ['url', 'cta_url', 'secondary_cta_url', 'hero_cta_url'], true);
        $required = ContentType::matches($path, self::REQUIRED)
            || ($name === 'url' && $id !== 'trust_bar');

        $value === '' && $required && self::fail($path, 'cannot be empty.');
        $max = $isLink ? 500 : (self::MAX_LENGTH[$name] ?? 255);
        mb_strlen($value) <= $max || self::fail($path, "cannot be longer than {$max} characters.");
        preg_match('/<[a-z!\/?]/i', $value) !== 1 || self::fail($path, 'is plain text and cannot contain HTML.');

        if ($isLink && $value !== '' && preg_match('~^(?:/(?![/\\\\])|\#|https?://[^\s/]|mailto:|tel:)[^\s\\\\]*$~i', $value) !== 1) {
            self::fail($path, 'must be a path of the site such as /contacte, or an https, mailto or tel link.');
        }
        if (in_array($name, ['email', 'email_public'], true) && $value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            self::fail($path, 'must be an email address.');
        }

        return $value;
    }

    /** @throws ValidationException */
    public static function fail(string $path, string $message): never
    {
        throw ValidationException::withMessages([$path => "{$path}: {$message}"]);
    }

    /** What the editor of the panel can produce: no scripts, styles, forms or frames. */
    private static function sanitizer(): HtmlSanitizer
    {
        $config = (new HtmlSanitizerConfig)
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowMediaSchemes(['http', 'https'])
            ->allowElement('a', ['href', 'target', 'rel', 'title'])
            ->allowElement('img', ['src', 'alt', 'title', 'width', 'height', 'data-id'])
            ->allowElement('ol', ['start'])
            ->allowElement('th', ['colspan', 'rowspan'])
            ->allowElement('td', ['colspan', 'rowspan'])
            ->withMaxInputLength(-1);

        foreach (['p', 'br', 'hr', 'h2', 'h3', 'h4', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup', 'small', 'ul', 'li', 'blockquote', 'pre', 'code', 'figure', 'figcaption', 'table', 'thead', 'tbody', 'tr'] as $element) {
            $config = $config->allowElement($element);
        }

        return new HtmlSanitizer($config);
    }
}
