<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use AGC\Infrastructure\Persistence\Eloquent\Models\EloquentOffice;
use AGC\Infrastructure\Persistence\Eloquent\Models\HomeSection;
use AGC\Infrastructure\Persistence\Eloquent\Models\NewsModel;
use AGC\Infrastructure\Persistence\Eloquent\Models\ServiceModel;
use AGC\Infrastructure\Persistence\Eloquent\Models\SiteSetting;
use App\Support\LocalizedUrl;
use App\Support\MaterialIcon;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

final class HomeSpeedAndLinksTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, string}> */
    public static function locales(): array
    {
        return ['ca' => ['/', ''], 'es' => ['/es', '/es'], 'en' => ['/en', '/en']];
    }

    #[DataProvider('locales')]
    public function test_shared_links_keep_the_language_of_the_page(string $page, string $prefix): void
    {
        config(['app.url' => 'https://agc.test']);
        SiteSetting::set('footer', ['legal_links' => [['label_ca' => 'Legal', 'url' => '/pages/legal-notice']]]);

        $html = (string) $this->get($page)->assertOk()->getContent();

        $this->assertStringContainsString('action="https://agc.test'.$prefix.'/search"', $html);
        $this->assertStringContainsString('href="https://agc.test'.$prefix.'/search"', $html);
        $this->assertStringContainsString('href="https://agc.test'.$prefix.'/newsletter/unsubscribe"', $html);
        $this->assertStringContainsString('href="'.$prefix.'/pages/legal-notice"', $html);
        $this->assertStringContainsString('agc.test'.$prefix.'/search?q=', str_replace('\/', '/', $html));
    }

    #[DataProvider('locales')]
    public function test_every_office_card_can_be_reached_and_used(string $page, string $prefix): void
    {
        foreach (range(1, 7) as $n) {
            EloquentOffice::create([
                'name' => ['ca' => 'Oficina '.$n], 'slug' => ['ca' => 'oficina-'.$n], 'address' => ['ca' => 'Carrer '.$n], 'city' => ['ca' => 'Ciutat '.$n],
                'phone' => '+34 93 000 00 0'.$n, 'lat' => 41.6, 'lng' => 2.2, 'is_active' => true,
            ]);
        }
        HomeSection::create(['type' => 'offices_map', 'slug' => 'map', 'title' => ['ca' => 'Mapa'], 'sort_order' => 1, 'is_active' => true]);

        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8"?>'.$this->get($page)->assertOk()->getContent());
        $xpath = new DOMXPath($dom);

        $this->assertSame(6, $xpath->query('//ul[@data-offices-track]/li')->length);
        $this->assertSame(0, $xpath->query('//ul[@data-offices-track]//*[@inert or @*[name()=":inert"]]')->length);
        foreach (range(1, 6) as $n) {
            $card = '//ul[@data-offices-track]/li['.$n.']';
            $this->assertSame($prefix.'/oficines/oficina-'.$n, $xpath->evaluate('string('.$card.'//a[contains(@href, "/oficines/")]/@href)'));
            $this->assertSame('tel:+3493000000'.$n, $xpath->evaluate('string('.$card.'//a[starts-with(@href, "tel:")]/@href)'));
        }
        $this->assertSame(2, $xpath->query('//button[@data-offices-nav and @aria-label != ""]')->length);
    }

    #[DataProvider('locales')]
    public function test_section_and_news_links_keep_the_language_of_the_page(string $page, string $prefix): void
    {
        $news = NewsModel::create(['slug' => 'nova', 'title' => ['ca' => 'Nova'], 'excerpt' => ['ca' => 'x'], 'body' => ['ca' => 'x'], 'published' => true, 'published_at' => now()->subDay()]);
        ServiceModel::create(['slug' => 'fiscal', 'name' => ['ca' => 'Fiscal'], 'description' => ['ca' => 'x'], 'active' => true, 'sort_order' => 1]);
        foreach (['hero', 'services_highlight', 'news_highlight', 'contact_cta', 'carousel'] as $order => $type) {
            HomeSection::create([
                'type' => $type, 'slug' => $type, 'sort_order' => $order, 'is_active' => true, 'title' => ['ca' => 'Títol'], 'settings' => ['service_items' => [['service_slug' => 'fiscal']]],
                'cta_label' => ['ca' => 'Més'], 'cta_url' => '/pagina-'.$order, 'secondary_cta_label' => ['ca' => 'Altre'], 'secondary_cta_url' => '/segona-'.$order,
                'carousel_items' => [['image_url' => 'https://example.com/a.jpg', 'cta_url' => '/diapositiva', 'cta_label' => ['ca' => 'Obrir'], 'title' => ['ca' => 'Primer']]],
            ]);
        }

        $html = str_replace('\/', '/', (string) $this->get($page)->assertOk()->getContent());
        foreach (['/pagina-0', '/segona-0', '/pagina-2', '/pagina-3', '/diapositiva', '/actualitat/'.$news->slug, '/serveis/fiscal'] as $path) {
            $this->assertStringContainsString(url($prefix.$path), $html);
            if ($prefix !== '') {
                $this->assertStringNotContainsString('href="'.url($path), $html);
            }
        }

        $list = (string) $this->get($prefix.'/actualitat')->assertOk()->getContent();
        $this->assertStringContainsString('href="'.url($prefix.'/actualitat/'.$news->slug).'"', $list);
        $this->assertStringContainsString('fetch(`'.url($prefix.'/actualitat').'?page=', $list);
        if ($prefix !== '') {
            $this->assertStringNotContainsString('href="'.url('/actualitat/'.$news->slug), $list);
        }
    }

    public function test_only_internal_pages_are_localized(): void
    {
        app()->setLocale('es');

        $this->assertSame('/es/contacte', LocalizedUrl::link('/contacte'));
        $this->assertSame('/es/contacte', LocalizedUrl::link('/en/contacte'));
        $this->assertSame('/es/', LocalizedUrl::link('/'));
        foreach (['https://example.com/a', '//example.com', 'mailto:a@example.com', '#top', '/storage/file.pdf', '/admin'] as $url) {
            $this->assertSame($url, LocalizedUrl::link($url));
        }
    }

    /** The site only sets its own technical cookies, which need no consent (LSSI art. 22.2). */
    #[DataProvider('locales')]
    public function test_pages_do_not_ask_for_cookie_consent_and_link_the_policy(string $page, string $prefix): void
    {
        SiteSetting::set('footer', ['legal_links' => [['label_ca' => 'Cookies', 'url' => '/pages/cookie-policy']]]);

        $response = $this->get($page)->assertOk();
        $html = (string) $response->getContent();

        $this->assertStringNotContainsStringIgnoringCase('cookieConsent', $html);
        $this->assertStringNotContainsString('id="cookie-banner"', $html);
        $this->assertStringContainsString('href="'.$prefix.'/pages/cookie-policy"', $html);
        $this->assertEqualsCanonicalizing(
            ['XSRF-TOKEN', config('session.cookie')],
            array_map(static fn ($cookie): string => $cookie->getName(), $response->headers->getCookies()),
        );
    }

    public function test_menus_stay_closed_until_the_javascript_starts(): void
    {
        $navbar = (string) file_get_contents(resource_path('views/public/components/navbar.blade.php'));
        preg_match_all('/<(?:div|span)\b(?:[^>"]|"[^"]*")*\bx-show="(?!!)[^"]*"(?:[^>"]|"[^"]*")*>/', $navbar, $elements);

        $this->assertGreaterThanOrEqual(8, count($elements[0]));
        foreach ($elements[0] as $element) {
            $this->assertMatchesRegularExpression('/\bx-cloak\b|display: none/', $element);
        }
    }

    public function test_map_is_only_prepared_when_visible(): void
    {
        EloquentOffice::create([
            'name' => ['ca' => 'Oficina'], 'address' => ['ca' => 'Carrer 1'], 'city' => ['ca' => 'Granollers'],
            'slug' => ['ca' => 'granollers'], 'lat' => 41.6, 'lng' => 2.28, 'is_active' => true,
        ]);
        HomeSection::create(['type' => 'offices_map', 'slug' => 'map', 'title' => ['ca' => 'Mapa'], 'sort_order' => 1, 'is_active' => true]);

        foreach (['/' => 'offices-map-home', '/oficines' => 'offices-map-page', '/oficines/granollers' => 'office-map-show'] as $page => $id) {
            $this->get($page)->assertOk()->assertSee("whenMapVisible('{$id}'", false);
        }
    }

    public function test_small_icon_font_covers_every_icon_of_the_public_site(): void
    {
        $known = config('icons');
        preg_match('/unicode-range:([^;]+);/', (string) file_get_contents(resource_path('css/icons.css')), $match);
        $range = array_map(fn (string $code): string => strtolower(substr(trim($code), 2)), explode(',', $match[1]));

        $this->assertEqualsCanonicalizing([...array_values(array_unique($known)), '20'], $range);

        foreach (Finder::create()->files()->in(resource_path('views/public'))->name('*.blade.php') as $file) {
            preg_match_all('/material-symbols-outlined(?:[^>]|(?<=[=-])>)*>\s*(?:&#x([0-9a-f]+);|([a-z][a-z_0-9]+)\s*<)/', $file->getContents(), $icons, PREG_SET_ORDER);
            foreach ($icons as $icon) {
                $this->assertArrayNotHasKey(2, $icon, $file->getFilename().' writes an icon by name: '.($icon[2] ?? ''));
                $this->assertContains($icon[1], $known, $file->getFilename());
            }
        }

        $this->assertSame("\u{e5c8}", MaterialIcon::glyph('arrow_forward'));
        $this->assertSame('rocket_launch', MaterialIcon::glyph('rocket_launch'));
    }

    public function test_every_contact_field_is_tied_to_its_label(): void
    {
        $page = $this->document('/es/contacte');

        foreach (['name', 'email', 'phone', 'subject', 'message', 'privacy'] as $name) {
            $id = $page->evaluate("string(//main//*[@name='{$name}']/@id)");
            $this->assertNotSame('', $id, $name);
            $this->assertSame(1.0, $page->evaluate("count(//*[@id='{$id}'])"), $name);
            $this->assertNotSame('', $page->evaluate("normalize-space(//label[@for='{$id}'])"), $name);
        }
    }

    public function test_news_list_links_have_a_name(): void
    {
        NewsModel::create(['slug' => 'nova', 'title' => ['ca' => 'Nova'], 'excerpt' => ['ca' => 'x'], 'body' => ['ca' => 'x'], 'published' => true, 'published_at' => now()->subDay()]);
        $links = $this->document('/es/actualitat')->query("//main//a[contains(@href, '/actualitat/nova')]");

        $this->assertSame(3, $links->length);
        foreach ($links as $link) {
            $isHidden = $link->getAttribute('aria-hidden') === 'true' && $link->getAttribute('tabindex') === '-1';
            $this->assertTrue($isHidden || trim($link->textContent) !== '');
        }
    }

    /** @return array<string, array{string}> */
    public static function pagesWithHeadings(): array
    {
        $pages = ['/es', '/es/actualitat', '/es/actualitat/nova', '/es/contacte', '/es/equip', '/es/oficines', '/es/oficines/granollers', '/es/serveis', '/es/serveis/fiscal', '/es/search', '/es/work-with-us', '/es/newsletter/unsubscribe'];

        return array_combine($pages, array_map(static fn (string $page): array => [$page], $pages));
    }

    #[DataProvider('pagesWithHeadings')]
    public function test_headings_do_not_skip_levels(string $path): void
    {
        NewsModel::create(['slug' => 'nova', 'title' => ['ca' => 'Nova'], 'excerpt' => ['ca' => 'x'], 'body' => ['ca' => 'x'], 'published' => true, 'published_at' => now()->subDay()]);
        ServiceModel::create(['slug' => 'fiscal', 'name' => ['ca' => 'Fiscal'], 'description' => ['ca' => 'x'], 'active' => true, 'sort_order' => 1]);
        EloquentOffice::create([
            'name' => ['ca' => 'Oficina'], 'address' => ['ca' => 'Carrer 1'], 'city' => ['ca' => 'Granollers'],
            'slug' => ['ca' => 'granollers'], 'lat' => 41.6, 'lng' => 2.28, 'is_active' => true,
        ]);
        SiteSetting::set('footer', ['phone' => '930000000', 'email' => 'a@example.com']);

        $previous = null;
        foreach ($this->document($path)->query('//h1|//h2|//h3|//h4|//h5|//h6') as $heading) {
            $level = (int) substr($heading->nodeName, 1);
            $this->assertLessThanOrEqual(($previous ?? $level) + 1, $level, trim($heading->textContent));
            $previous = $level;
        }
        $this->assertNotNull($previous);
    }

    private function document(string $path): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8">'.$this->get($path)->assertOk()->getContent());

        return new DOMXPath($document);
    }

    /** @return array<string, array{string, string}> */
    public static function greyBlocks(): array
    {
        return ['footer' => ['components/footer', 'ededf5'], 'newsletter' => ['home-sections/contact_cta', 'f3f3fa']];
    }

    #[DataProvider('greyBlocks')]
    public function test_text_on_grey_blocks_is_easy_to_read(string $view, string $background): void
    {
        $html = (string) file_get_contents(resource_path("views/public/{$view}.blade.php"));
        $this->assertStringContainsString("bg-[#{$background}]", $html);
        preg_match_all('~(?<=[\s"])(?:placeholder:)?text-\[#([0-9a-f]{6})\](/\d+)?~i', $html, $colors, PREG_SET_ORDER);

        $this->assertNotEmpty($colors);
        foreach ($colors as $color) {
            $this->assertArrayNotHasKey(2, $color, "{$color[0]} is see-through, so its contrast is lower");
            $this->assertGreaterThanOrEqual(4.5, $this->contrast($color[1], $background), $color[0]);
        }
    }

    private function contrast(string $first, string $second): float
    {
        $luminance = array_map(static function (string $hex): float {
            [$red, $green, $blue] = array_map(static function (string $channel): float {
                $value = hexdec($channel) / 255;

                return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            }, str_split($hex, 2));

            return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
        }, [$first, $second]);

        return (max($luminance) + 0.05) / (min($luminance) + 0.05);
    }
}
