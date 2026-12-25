<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class LegacyRedirectsTest extends TestCase
{
    use RefreshDatabase;

    /** @return iterable<string, array{string, string}> */
    public static function legacyUrls(): iterable
    {
        yield 'about' => ['/nosaltres/', '/pages/who-we-are'];
        yield 'news' => ['/noticies/', '/actualitat'];
        yield 'legal notice' => ['/avis-legal/', '/pages/legal-notice'];
        yield 'cookie policy published under a privacy slug' => ['/politica-privacidad/', '/pages/cookie-policy'];
        yield 'Caldes office' => ['/oficina-caldes/', '/oficines/caldes-de-montbui'];
        yield 'Mollet office' => ['/oficina-mollet-del-v/', '/oficines/mollet-del-valles'];
        yield 'Granollers office' => ['/oficinas-granollers/', '/oficines/granollers'];
        yield 'Sant Celoni office' => ['/oficine-sant-celoni/', '/oficines/sant-celoni'];
        yield 'Prats office' => ['/prats-de-llucanes/', '/oficines/prats-de-llucanes'];
        yield 'insurance' => ['/serveis/departament-dassegurances/', '/serveis/insurance'];
        yield 'traffic' => ['/serveis/departament-de-transit/', '/serveis/assessoria-comptable'];
        yield 'real estate' => ['/serveis/departament-dimmobiliaria/', '/serveis/real-estate'];
        yield 'tax draft' => ['/serveis/departament-fc-diseno-prueba/', '/serveis/assessoria-fiscal'];
        yield 'tax' => ['/serveis/departament-fiscal-comptable/', '/serveis/assessoria-fiscal'];
        yield 'legal' => ['/serveis/departament-juridic/', '/serveis/legal-service'];
        yield 'labour' => ['/serveis/departament-laboral/', '/serveis/assessoria-laboral'];

        // agc.cat: the Catalan pages live under /ca.
        yield 'agc.cat home in Catalan' => ['/ca', '/'];
        yield 'agc.cat about' => ['/empresa', '/pages/who-we-are'];
        yield 'agc.cat about in Catalan' => ['/ca/empresa-ca', '/pages/who-we-are'];
        yield 'agc.cat offices in Catalan' => ['/ca/oficines-ca', '/oficines'];
        yield 'agc.cat Caldes office' => ['/oficina-caldes-de-montbui', '/oficines/caldes-de-montbui'];
        yield 'agc.cat Caldes office in Catalan' => ['/ca/oficina-caldes-de-montbui-ca', '/oficines/caldes-de-montbui'];
        yield 'agc.cat Granollers office' => ['/oficina-granollers-1', '/oficines/granollers'];
        yield 'agc.cat Granollers office in Catalan' => ['/ca/oficina-granollers-ca-1', '/oficines/granollers'];
        yield 'agc.cat Sant Celoni office' => ['/oficina-sant-celoni', '/oficines/sant-celoni'];
        yield 'agc.cat Sant Celoni office in Catalan' => ['/ca/oficina-sant-celoni-ca', '/oficines/sant-celoni'];
        yield 'agc.cat tax' => ['/departament-fiscal-comptable', '/serveis/assessoria-fiscal'];
        yield 'agc.cat tax in Catalan' => ['/ca/departament-fiscal-comptable-ca', '/serveis/assessoria-fiscal'];
        yield 'agc.cat labour' => ['/departament-laboral', '/serveis/assessoria-laboral'];
        yield 'agc.cat labour in Catalan' => ['/ca/departament-laboral-ca', '/serveis/assessoria-laboral'];
        yield 'agc.cat audit' => ['/auditoria-de-comptes', '/serveis/assessoria-fiscal'];
        yield 'agc.cat audit in Catalan' => ['/ca/auditoria-de-comptes-ca', '/serveis/assessoria-fiscal'];
        yield 'agc.cat vehicles' => ['/gestoria-de-vehicles', '/serveis/assessoria-comptable'];
        yield 'agc.cat vehicles in Catalan' => ['/ca/gestoria-de-vehicles-ca', '/serveis/assessoria-comptable'];
        yield 'agc.cat legal' => ['/departament-juridic', '/serveis/legal-service'];
        yield 'agc.cat legal in Catalan' => ['/ca/departament-juridic-ca', '/serveis/legal-service'];
        yield 'agc.cat insurance' => ['/departament-d-assegurances', '/serveis/insurance'];
        yield 'agc.cat insurance in Catalan' => ['/ca/departament-d-assegurances-ca', '/serveis/insurance'];
        yield 'agc.cat finance' => ['/departament-financer', '/serveis'];
        yield 'agc.cat finance in Catalan' => ['/ca/departament-financer-ca', '/serveis'];
        yield 'agc.cat property' => ['/gestio-de-finques', '/serveis/real-estate'];
        yield 'agc.cat property in Catalan' => ['/ca/gestio-de-finques-ca', '/serveis/real-estate'];
        yield 'agc.cat external services' => ['/serveis-exteriors', '/serveis'];
        yield 'agc.cat external services in Catalan' => ['/ca/serveis-exteriors-ca', '/serveis'];
        yield 'agc.cat news' => ['/actualidad', '/actualitat'];
        yield 'agc.cat news in Catalan' => ['/ca/actualidad-ca', '/actualitat'];
        yield 'agc.cat contact' => ['/contacto', '/contacte'];
        yield 'agc.cat contact in Catalan' => ['/ca/contacte', '/contacte'];
        yield 'agc.cat politica-cookies' => ['/politica-cookies', '/pages/cookie-policy'];
        yield 'agc.cat informacion-legal' => ['/informacion-legal', '/pages/legal-notice'];
        yield 'agc.cat normas-uso' => ['/normas-uso', '/pages/legal-notice'];
    }

    #[DataProvider('legacyUrls')]
    public function test_legacy_url_redirects_permanently(string $from, string $to): void
    {
        $this->get($from)->assertStatus(301)->assertRedirect($to);
    }

    public function test_redirect_keeps_the_query_string(): void
    {
        $this->get('/nosaltres?utm_source=google&utm_medium=cpc')
            ->assertStatus(301)
            ->assertRedirect('/pages/who-we-are?utm_medium=cpc&utm_source=google');
    }

    public function test_unknown_urls_still_return_404(): void
    {
        $this->get('/hola-mundo')->assertNotFound();
        $this->get('/serveis/departament-inexistent')->assertNotFound();
        $this->get('/ca/inexistent')->assertNotFound();
    }
}
