<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use AGC\Infrastructure\Persistence\Eloquent\Models\EloquentOffice;
use AGC\Infrastructure\Persistence\Eloquent\Models\HomeSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class SeoCorrectionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://agcassessors.com']);
    }

    private function section(string $type, int $order, string $title): void
    {
        HomeSection::create([
            'type' => $type, 'slug' => $type.$order, 'title' => ['ca' => $title], 'sort_order' => $order, 'is_active' => true,
        ]);
    }

    private function office(): void
    {
        EloquentOffice::create([
            'name' => ['ca' => 'Oficina'], 'address' => ['ca' => 'Carrer 1'], 'city' => ['ca' => 'Granollers'],
            'slug' => ['ca' => 'granollers', 'es' => 'granollers-es'], 'is_active' => true,
        ]);
    }

    private function assertSingleHeading(string $title): void
    {
        $html = (string) $this->get('/')->assertOk()->getContent();

        $this->assertSame(1, preg_match_all('/<h1[^>]*>(.*?)<\/h1>/s', $html, $matches));
        $this->assertSame($title, trim($matches[1][0]));
    }

    public function test_first_visible_section_is_the_page_heading_without_a_hero(): void
    {
        $this->section('carousel', 1, 'Carousel without images renders nothing');
        $this->section('intro', 2, 'Intro');
        $this->section('services_highlight', 3, 'Serveis');

        $this->assertSingleHeading('Intro');
    }

    public function test_hero_is_the_only_page_heading_when_present(): void
    {
        $this->section('intro', 1, 'Intro');
        $this->section('hero', 2, 'Hero');
        $this->section('hero', 3, 'Second hero');

        $this->assertSingleHeading('Hero');
    }

    public function test_office_structured_data_uses_real_urls(): void
    {
        $this->office();

        foreach (['/oficines' => '/oficines/granollers', '/oficines/granollers' => '/oficines/granollers', '/es/oficines' => '/es/oficines/granollers-es'] as $page => $url) {
            $html = str_replace('\/', '/', (string) $this->get($page)->assertOk()->getContent());
            $this->assertStringContainsString('"url":"https://agcassessors.com'.$url.'"', str_replace('": "', '":"', $html));
            $this->assertStringNotContainsString('/oficinas/', $html);
        }
    }

    public function test_sitemap_lists_news_index_careers_and_active_offices(): void
    {
        $this->office();
        EloquentOffice::create(['name' => ['ca' => 'X'], 'address' => ['ca' => 'X'], 'city' => ['ca' => 'X'], 'slug' => ['ca' => 'tancada'], 'is_active' => false]);

        $xml = (string) $this->get('/sitemap.xml')->assertOk()->getContent();

        foreach (['/actualitat', '/es/actualitat', '/work-with-us', '/en/work-with-us', '/oficines/granollers', '/es/oficines/granollers-es'] as $path) {
            $this->assertStringContainsString("<loc>https://agcassessors.com{$path}</loc>", $xml);
        }
        $this->assertStringNotContainsString('tancada', $xml);
    }

    /** @return iterable<string, array{string|null, string, string}> */
    public static function canonicals(): iterable
    {
        yield 'none' => [null, '/es/serveis/fiscal', 'https://agcassessors.com/es/serveis/fiscal'];
        yield 'external' => ['https://example.com/a', '/serveis/fiscal', 'https://example.com/a'];
        yield 'path' => ['/serveis/altre', '/es/serveis/fiscal', 'https://agcassessors.com/es/serveis/altre'];
        yield 'own site keeps the page language' => ['https://agcassessors.com/serveis/altre', '/es/serveis/fiscal', 'https://agcassessors.com/es/serveis/altre'];
        yield 'invalid' => ['javascript:alert(1)', '/serveis/fiscal', 'https://agcassessors.com/serveis/fiscal'];
    }

    #[DataProvider('canonicals')]
    public function test_canonical_from_the_panel_is_used(?string $configured, string $page, string $expected): void
    {
        $common = ['seo_canonical' => $configured, 'created_at' => now(), 'updated_at' => now()];
        DB::table('services')->insert(['slug' => 'fiscal', 'name' => '{"ca":"Fiscal"}', 'description' => '{"ca":"x"}', 'active' => 1, 'sort_order' => 1, ...$common]);
        DB::table('pages')->insert(['slug' => 'fiscal', 'title' => '{"ca":"Fiscal"}', 'content' => '{"ca":"x"}', 'published' => 1, ...$common]);

        $this->get($page)->assertOk()->assertSee('<link rel="canonical" href="'.$expected.'">', false);

        $expectedPage = $configured === null || str_starts_with($configured, 'javascript') ? str_replace('/serveis/', '/pages/', $expected) : $expected;
        $this->get(str_replace('/serveis/', '/pages/', $page))->assertOk()->assertSee('<link rel="canonical" href="'.$expectedPage.'">', false);
    }
}
