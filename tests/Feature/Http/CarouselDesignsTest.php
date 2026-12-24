<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use AGC\Filament\Resources\HomeSectionResource\Pages\EditHomeSection;
use AGC\Infrastructure\Persistence\Eloquent\Models\HomeSection;
use AGC\Infrastructure\Persistence\Eloquent\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class CarouselDesignsTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string}> */
    public static function designs(): array
    {
        return ['panoramic' => ['panoramic'], 'curtain' => ['curtain'], 'panels' => ['panels'], 'light panels' => ['panels-light']];
    }

    #[DataProvider('designs')]
    public function test_each_design_shows_the_existing_slides(string $design): void
    {
        $this->carousel(['carousel_design' => $design, 'carousel_interval' => 9]);

        $html = (string) $this->get('/es')->assertOk()->getContent();

        $this->assertStringContainsString('hc-'.$design, $html);
        $this->assertStringContainsString('interval: 9,', $html);
        $this->assertStringContainsString('autoplay: true', $html);
        foreach (['Primero', 'Segundo', 'Texto uno', 'Hablemos'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringContainsString('href="/es/contacte"', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertSame(1, preg_match_all('/<h1\b/', $html));
        $this->assertMatchesRegularExpression('/<img[^>]*a\.jpg[^>]*fetchpriority="high"/s', $html);
        $this->assertMatchesRegularExpression('/<img[^>]*b\.jpg[^>]*loading="lazy"/s', $html);
        $this->assertStringContainsString('aria-label="Pausar"', $html);
    }

    #[DataProvider('designs')]
    public function test_a_single_slide_has_no_controls(string $design): void
    {
        $section = $this->carousel(['carousel_design' => $design]);
        $section->update(['carousel_items' => [$section->carousel_items[0]]]);

        $this->get('/es')->assertOk()->assertSee('Primero')->assertDontSee('aria-label="Pausar"', false);
    }

    /** @return array<string, array{array<string, mixed>|null}> */
    public static function currentDesign(): array
    {
        return ['no settings' => [null], 'classic' => [['carousel_design' => 'classic']], 'unknown' => [['carousel_design' => '../hero']]];
    }

    /** @param array<string, mixed>|null $settings */
    #[DataProvider('currentDesign')]
    public function test_the_current_design_stays_by_default(?array $settings): void
    {
        $this->carousel($settings);

        $this->get('/es')->assertOk()->assertSee('rounded-[2.5rem]', false)->assertSee('Subtítulo')->assertDontSee('heroCarousel', false);
    }

    public function test_light_panels_share_the_layout_of_the_panels(): void
    {
        $section = $this->carousel(['carousel_design' => 'panels-light']);
        $this->get('/es')->assertOk()->assertSee('class="hc hc-panels hc-panels-light"', false);

        $section->update(['settings' => ['carousel_design' => 'panels']]);
        $this->get('/es')->assertOk()->assertSee('class="hc hc-panels"', false)->assertDontSee('hc-panels-light', false);
    }

    public function test_light_panels_offer_the_phone_next_to_the_button(): void
    {
        $section = $this->carousel(['carousel_design' => 'panels-light']);
        $this->get('/es')->assertOk()->assertDontSee('hc-phone', false);

        SiteSetting::set('footer', ['phone' => '+34 93 862 61 00']);
        $html = (string) $this->get('/es')->assertOk()->assertSee('href="tel:+34938626100" class="hc-phone"', false)->getContent();
        $this->assertSame(1, preg_match_all('/<h1\b/', $html));
        $this->assertStringContainsString('<p class="hc-eyebrow" aria-hidden="true">Título</p>', $html);

        $section->update(['settings' => ['carousel_design' => 'panels']]);
        $this->get('/es')->assertOk()->assertDontSee('hc-phone', false)->assertDontSee('hc-eyebrow', false);
    }

    public function test_stats_can_be_shown_as_a_blue_band(): void
    {
        $stats = [['value' => '+30', 'label' => ['ca' => 'Anys', 'es' => 'Años']], ['value' => 'UNE 420001', 'label' => ['ca' => 'Qualitat']]];
        $section = HomeSection::create(['type' => 'stats', 'slug' => 'stats', 'sort_order' => 2, 'is_active' => true, 'title' => ['ca' => 'Xifres'], 'settings' => ['stats' => $stats]]);
        $this->get('/es')->assertOk()->assertSee('+30')->assertDontSee('stats-band', false);

        $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate('super_admin', 'web')));
        Livewire::test(EditHomeSection::class, ['record' => $section->getRouteKey()])
            ->assertSchemaStateSet(['settings.stats_design' => 'card'])
            ->fillForm(['settings.stats_design' => 'band'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(['+30', 'UNE 420001'], array_values(array_column($section->refresh()->setting('stats'), 'value')));
        $this->get('/es')->assertOk()->assertSee('stats-band', false)->assertSee('+30')->assertSee('Años')->assertSee('UNE 420001')->assertSee('Qualitat');
    }

    public function test_autoplay_can_be_turned_off(): void
    {
        $this->carousel(['carousel_design' => 'panoramic', 'carousel_autoplay' => false]);

        $this->get('/es')->assertOk()->assertSee('autoplay: false', false);
    }

    public function test_the_panel_saves_the_design_and_keeps_the_slides(): void
    {
        $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate('super_admin', 'web')));
        $section = $this->carousel(null);

        Livewire::test(EditHomeSection::class, ['record' => $section->getRouteKey()])
            ->assertSchemaStateSet(['settings.carousel_design' => 'classic', 'settings.carousel_interval' => 6, 'settings.carousel_autoplay' => true])
            ->fillForm(['settings.carousel_design' => 'curtain'])
            ->call('save')
            ->assertHasNoFormErrors();

        $section->refresh();
        $this->assertSame('curtain', $section->setting('carousel_design'));
        $this->assertSame(6, (int) $section->setting('carousel_interval'));
        $this->assertTrue($section->setting('carousel_autoplay'));
        $this->assertSame(['Primero', 'Segundo'], array_values(array_map(fn (array $item): string => $item['title']['es'], $section->carousel_items)));

        Livewire::test(EditHomeSection::class, ['record' => $section->getRouteKey()])
            ->fillForm(['settings.carousel_design' => 'panels-light'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('panels-light', $section->refresh()->setting('carousel_design'));

        Livewire::test(EditHomeSection::class, ['record' => $section->getRouteKey()])
            ->fillForm(['settings.carousel_design' => 'other', 'settings.carousel_interval' => 1])
            ->call('save')
            ->assertHasFormErrors(['settings.carousel_design', 'settings.carousel_interval']);
    }

    /** @param array<string, mixed>|null $settings */
    private function carousel(?array $settings): HomeSection
    {
        return HomeSection::create([
            'type' => 'carousel', 'slug' => 'home-hero', 'sort_order' => 1, 'is_active' => true, 'settings' => $settings,
            'title' => ['ca' => 'Títol', 'es' => 'Título'], 'subtitle' => ['ca' => 'Subtítol', 'es' => 'Subtítulo'],
            'carousel_items' => [
                ['image_url' => 'https://example.com/a.jpg', 'cta_url' => '/contacte', 'title' => ['ca' => 'Primer', 'es' => 'Primero'], 'eyebrow' => ['ca' => 'Fiscal', 'es' => 'Fiscal'], 'body' => ['ca' => 'Text', 'es' => 'Texto uno'], 'cta_label' => ['ca' => 'Parlem', 'es' => 'Hablemos']],
                ['image_url' => 'https://example.com/b.jpg', 'cta_url' => 'javascript:alert(1)', 'title' => ['ca' => 'Segon', 'es' => 'Segundo'], 'cta_label' => ['ca' => 'X', 'es' => 'X']],
            ],
        ]);
    }
}
