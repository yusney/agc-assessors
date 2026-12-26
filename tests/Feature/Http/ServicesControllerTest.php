<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class ServicesControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_services_index_preserves_spanish_locale_in_service_links(): void
    {
        $slug = 'servei-idioma';
        $this->createService($slug);

        $response = $this->get('/es/serveis', ['Accept-Language' => 'es']);

        $response->assertOk()
            ->assertSee('href="/es/serveis/'.$slug.'"', false)
            ->assertDontSee('href="/en/serveis/'.$slug.'"', false);
    }

    public function test_service_detail_preserves_spanish_locale_in_breadcrumb_and_contact_cta(): void
    {
        $slug = 'servei-idioma-detall';
        $this->createService($slug);

        $response = $this->get('/es/serveis/'.$slug, ['Accept-Language' => 'es']);

        $response->assertOk()
            ->assertSee('href="/es/serveis"', false)
            ->assertSee('href="/es/contacte"', false)
            ->assertDontSee('href="/en/serveis"', false)
            ->assertDontSee('href="/en/contacte"', false);
    }

    public function test_inactive_service_returns_not_found_in_every_locale(): void
    {
        $this->createService('servei-inactiu', active: false);

        foreach (['', '/es', '/en'] as $prefix) {
            $this->get($prefix.'/serveis/servei-inactiu')->assertNotFound();
        }
    }

    public function test_service_introduction_is_shown_only_once(): void
    {
        $intro = str_repeat('Introducción larga del servicio. ', 12);
        $this->createService('servei', description: '<p><br />A <strong>AGC</strong> '.$intro.'</p><p>Segundo párrafo.</p><ul><li>Punto</li></ul>');

        $html = strip_tags((string) preg_replace('/<head>.*<\/head>/s', '', (string) $this->get('/es/serveis/servei')->assertOk()->getContent()));

        $this->assertSame(12, substr_count($html, 'Introducción larga del servicio.'));
        $this->assertSame(1, substr_count($html, 'Segundo párrafo.'));
        $this->assertSame(1, substr_count($html, 'Punto'));
    }

    public function test_service_with_a_single_paragraph_has_no_empty_section(): void
    {
        $this->createService('servei');

        $this->get('/es/serveis/servei')->assertOk()
            ->assertSee('Descripción de prueba.')
            ->assertDontSee('id="content"', false)
            ->assertDontSee('href="#content"', false);
    }

    /** @return iterable<string, array{string}> */
    public static function descriptionsWithoutPlainIntroduction(): iterable
    {
        yield 'link' => ['<p>Entra en <a href="https://example.com">la plataforma</a>.</p><p>Fin.</p>'];
        yield 'list first' => ['<ul><li>Punto</li></ul><p>Fin.</p>'];
        yield 'plain text' => ['Texto suelto'];
    }

    #[DataProvider('descriptionsWithoutPlainIntroduction')]
    public function test_description_that_cannot_be_split_stays_complete(string $description): void
    {
        $this->createService('servei', description: $description);

        $this->get('/es/serveis/servei')->assertOk()->assertSee($description, false);
    }

    private function createService(string $slug, bool $active = true, string $description = '<p>Descripción de prueba.</p>'): void
    {
        DB::table('services')->insert([
            'slug' => $slug,
            'name' => json_encode([
                'ca' => 'Servei de prova',
                'es' => 'Servicio de prueba',
                'en' => 'Test service',
            ]),
            'description' => json_encode([
                'ca' => '<p>Descripció de prova.</p>',
                'es' => $description,
                'en' => '<p>Test description.</p>',
            ]),
            'seo_title' => json_encode([]),
            'seo_description' => json_encode([]),
            'active' => $active,
            'sort_order' => 1,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);
    }
}
