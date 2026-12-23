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
        yield 'traffic' => ['/serveis/departament-de-transit/', '/serveis'];
        yield 'real estate' => ['/serveis/departament-dimmobiliaria/', '/serveis/real-estate'];
        yield 'tax draft' => ['/serveis/departament-fc-diseno-prueba/', '/serveis/assessoria-fiscal'];
        yield 'tax' => ['/serveis/departament-fiscal-comptable/', '/serveis/assessoria-fiscal'];
        yield 'legal' => ['/serveis/departament-juridic/', '/serveis/legal-service'];
        yield 'labour' => ['/serveis/departament-laboral/', '/serveis/assessoria-laboral'];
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
    }
}
