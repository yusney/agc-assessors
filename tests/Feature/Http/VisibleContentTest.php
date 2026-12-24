<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use AGC\Infrastructure\Persistence\Eloquent\Models\EloquentOffice;
use AGC\Infrastructure\Persistence\Eloquent\Models\HomeSection;
use AGC\Infrastructure\Persistence\Eloquent\Models\NewsModel;
use AGC\Infrastructure\Persistence\Eloquent\Models\ServiceModel;
use AGC\Infrastructure\Persistence\Eloquent\Models\SiteSetting;
use AGC\Infrastructure\Persistence\Eloquent\Models\TeamMemberModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Lang;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

final class VisibleContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_text_used_by_the_site_exists_in_the_three_languages(): void
    {
        $missing = [];
        foreach (Finder::create()->files()->name('*.php')->in([resource_path('views/public'), resource_path('views/layouts'), app_path()]) as $file) {
            preg_match_all("/(?:__|trans)\(\s*'(messages\.[\w.]+)'\s*[,)]/", $file->getContents(), $matches);
            foreach ($matches[1] as $key) {
                foreach (['ca', 'es', 'en'] as $locale) {
                    if (! Lang::hasForLocale($key, $locale)) {
                        $missing[] = $locale.' '.$key;
                    }
                }
            }
        }

        $this->assertSame([], array_values(array_unique($missing)));
    }

    public function test_office_page_shows_no_internal_notes(): void
    {
        EloquentOffice::create([
            'name' => ['ca' => 'Oficina'], 'slug' => ['ca' => 'granollers'], 'address' => ['ca' => 'Carrer 1'], 'city' => ['ca' => 'Granollers'],
            'opening_hours' => ['ca' => 'dilluns: 9:00–14:00', 'es' => 'lunes: 9:00–14:00'], 'is_active' => true,
        ]);

        $this->get('/es/oficines/granollers')->assertOk()
            ->assertSee('Horario')->assertSee('>lunes: 9:00–14:00</p>', false)
            ->assertDontSee('col_hours')->assertDontSee('Sube una foto');
    }

    public function test_service_summaries_leave_out_the_list_and_link_to_the_service(): void
    {
        ServiceModel::create([
            'slug' => 'laboral', 'name' => ['ca' => 'Laboral'], 'active' => true, 'sort_order' => 1,
            'description' => ['ca' => '<p>Nòmines &amp; contractes.</p><p>I acomiadaments.</p><ul><li>Baixes</li><li>Altes</li></ul>'],
        ]);
        HomeSection::create(['type' => 'services_highlight', 'slug' => 's', 'title' => ['ca' => 'Serveis'], 'sort_order' => 1, 'is_active' => true, 'settings' => ['service_items' => [['service_slug' => 'laboral']]]]);

        foreach (['/es', '/es/serveis'] as $page) {
            $html = (string) $this->get($page)->assertOk()->getContent();
            $this->assertMatchesRegularExpression('~<p[^>]*>\s*Nòmines &amp; contractes\. I acomiadaments\.\s*</p>~u', $html);
            $this->assertMatchesRegularExpression('~<a\s[^>]*href="[^"]*/es/serveis/laboral"~', $html);
        }
        $this->get('/es/serveis/laboral')->assertOk()
            ->assertSee('content="Nòmines &amp; contractes. I acomiadaments."', false)
            ->assertSee('<li>Baixes</li>', false);
    }

    public function test_members_and_news_without_photo_use_the_brand(): void
    {
        TeamMemberModel::create(['name' => 'Àngels Sala Puig', 'email' => 'angels@example.com', 'role' => ['ca' => 'Sòcia'], 'active' => true, 'sort_order' => 1]);
        NewsModel::create(['slug' => 'nova', 'title' => ['ca' => 'Nova'], 'excerpt' => ['ca' => 'x'], 'body' => ['ca' => 'x'], 'published' => true, 'published_at' => now()->subDay()]);

        $this->assertMatchesRegularExpression('~aria-hidden="true">\s*ÀS\s*<~u', (string) $this->get('/equip')->assertOk()->getContent());
        $this->get('/actualitat')->assertOk()->assertSee('data-brand-cover', false);
    }

    public function test_footer_shows_the_current_year_in_the_page_language_and_keeps_custom_texts(): void
    {
        $this->travelTo('2031-03-01');
        SiteSetting::set('footer', ['copyright' => '© 2025 AGC Assessors. Tots els drets reservats.']);
        $this->get('/')->assertSee('© 2031 AGC Assessors. Tots els drets reservats.');
        $this->get('/es')->assertSee('© 2031 AGC Assessors. Todos los derechos reservados.');
        $this->get('/en')->assertSee('© 2031 AGC Assessors. All rights reserved.');

        SiteSetting::set('footer', ['copyright' => 'AGC, 2025, SL']);
        $this->get('/es')->assertSee('AGC, 2025, SL');
    }
}
