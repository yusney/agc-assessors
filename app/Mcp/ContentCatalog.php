<?php

declare(strict_types=1);

namespace App\Mcp;

use AGC\Infrastructure\Persistence\Eloquent\Models\EloquentOffice;
use AGC\Infrastructure\Persistence\Eloquent\Models\HomeSection;
use AGC\Infrastructure\Persistence\Eloquent\Models\MenuItem;
use AGC\Infrastructure\Persistence\Eloquent\Models\NewsModel;
use AGC\Infrastructure\Persistence\Eloquent\Models\PageModel;
use AGC\Infrastructure\Persistence\Eloquent\Models\ServiceModel;
use AGC\Infrastructure\Persistence\Eloquent\Models\TeamMemberModel;

/**
 * Everything an assistant can reach. What is not listed here does not exist
 * for it, so personal data and destination emails stay out by default.
 */
final class ContentCatalog
{
    public const SETTING = 'setting';

    /** Visible, but only a person changes them in the panel. */
    public const READ_ONLY = [
        'settings.limit', 'settings.columns', 'settings.carousel_design', 'settings.stats_design',
        'settings.service_items.*.service_slug', 'settings.service_items.*.icon',
        'url_path', 'benefits.*.icon', '*.icon', '*.platform',
    ];

    /** Lists that accept a new item, with the fields it must bring. */
    public const APPENDABLE = [
        'home_section' => ['settings.stats' => ['value', 'label.ca', 'label.es', 'label.en']],
        'trust_bar' => ['' => ['title_ca', 'title_es', 'title_en', 'subtitle_ca', 'subtitle_es', 'subtitle_en']],
    ];

    /** @return array<string, ContentType> */
    public static function types(): array
    {
        $seo = ['seo_title.*', 'seo_description.*'];

        return [
            'home_section' => new ContentType('Sections of the home page', HomeSection::class, 'title', [
                'title.*', 'eyebrow.*', 'subtitle.*', 'body.*', 'cta_label.*', 'cta_url', 'secondary_cta_label.*', 'secondary_cta_url',
                'sort_order', 'is_active',
                'carousel_items.*.title.*', 'carousel_items.*.eyebrow.*', 'carousel_items.*.body.*', 'carousel_items.*.cta_label.*', 'carousel_items.*.cta_url',
                'settings.image_alt', 'settings.hero_slides.*.image_alt', 'settings.limit', 'settings.columns', 'settings.carousel_design', 'settings.stats_design',
                'settings.stats.*.value', 'settings.stats.*.label.*',
                'settings.testimonials.*.name', 'settings.testimonials.*.role', 'settings.testimonials.*.company', 'settings.testimonials.*.text', 'settings.testimonials.*.initials',
                'settings.service_items.*.service_slug', 'settings.service_items.*.icon',
            ], ['type', 'slug', 'sort_order', 'is_active']),
            'service' => new ContentType('Services', ServiceModel::class, 'name', ['name.*', 'description.*', ...$seo, 'sort_order', 'active'], ['slug', 'active']),
            'office' => new ContentType('Offices', EloquentOffice::class, 'name', [
                'name.*', 'address.*', 'city.*', 'description.*', 'opening_hours.*', 'service_area.*', 'image_alt.*',
                'manager_name.*', 'manager_role.*', 'manager_bio.*', 'phone', 'email', 'is_active',
            ], ['is_active']),
            'team_member' => new ContentType('Team members', TeamMemberModel::class, 'name', ['name', 'role.*', 'bio.*', 'sort_order', 'active'], ['active']),
            'news' => new ContentType('News articles', NewsModel::class, 'title', ['title.*', 'excerpt.*', 'body.*', ...$seo, 'published'], ['slug', 'published', 'published_at']),
            'page' => new ContentType('Pages such as the legal notice', PageModel::class, 'title', ['title.*', 'content.*', ...$seo, 'published'], ['slug', 'published']),
            'menu_item' => new ContentType('Main menu', MenuItem::class, 'label', ['label.*', 'url_path', 'sort_order', 'is_active'], ['is_active']),
        ];
    }

    /**
     * Site settings by key. Their value is an array, or a single text listed as "value".
     *
     * @return array<string, array{title: string, fields: list<string>}>
     */
    public static function settings(): array
    {
        $labels = ['label_ca', 'label_es', 'label_en'];
        $links = fn (string $list): array => array_map(fn (string $key): string => "{$list}.*.{$key}", [...$labels, 'url']);

        $settings = [
            'contact_settings' => ['title' => 'Contact page', 'fields' => ['title.*', 'subtitle.*', 'address', 'phone', 'email_public', 'hours.*']],
            'footer' => ['title' => 'Footer, also the phone next to the carousel button', 'fields' => ['description', 'description.*', 'phone', 'email', 'address', 'copyright', ...$links('nav_links'), ...$links('legal_links')]],
            'trust_bar' => ['title' => 'Trust badges above the footer', 'fields' => ['*.title_ca', '*.title_es', '*.title_en', '*.subtitle_ca', '*.subtitle_es', '*.subtitle_en', '*.icon', '*.url', '*.is_active', '*.sort_order']],
            'navbar_cta' => ['title' => 'Button of the top bar', 'fields' => [...$labels, 'url']],
            'social_networks' => ['title' => 'Social networks', 'fields' => ['*.platform', '*.url', '*.is_active']],
            'careers_page' => ['title' => 'Work with us page', 'fields' => [
                'hero_title.*', 'hero_subtitle.*', 'hero_cta_text.*', 'hero_cta_url', 'benefits.*.icon', 'benefits.*.title.*', 'benefits.*.description.*',
                'form_intro.*', 'form_privacy_text.*', 'form_success_message.*', 'footer_cta_title.*', 'footer_cta_button_text.*',
            ]],
        ];

        foreach (['ca', 'es', 'en'] as $locale) {
            $settings["seo.global.{$locale}.title"] = ['title' => "Default search engine title ({$locale})", 'fields' => ['value']];
            $settings["seo.global.{$locale}.description"] = ['title' => "Default search engine description ({$locale})", 'fields' => ['value']];
        }

        return $settings;
    }

    /** @return list<string> */
    public static function names(): array
    {
        return [...array_keys(self::types()), self::SETTING];
    }
}
