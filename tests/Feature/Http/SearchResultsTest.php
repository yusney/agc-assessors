<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use AGC\Infrastructure\Persistence\Eloquent\Models\NewsModel;
use AGC\Infrastructure\Persistence\Eloquent\Models\PageModel;
use AGC\Infrastructure\Persistence\Eloquent\Models\ServiceModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class SearchResultsTest extends TestCase
{
    use RefreshDatabase;

    public function test_results_link_to_the_visitor_language(): void
    {
        $results = new Collection(array_map(
            static fn (string $type): object => (object) ['source_type' => $type, 'slug' => 'x', 'title' => 'X', 'snippet' => ''],
            ['news', 'service', 'page'],
        ));

        foreach (['ca' => '', 'es' => '/es'] as $locale => $prefix) {
            app()->setLocale($locale);
            $this->view('public.search.index', ['results' => $results, 'query' => 'abc', 'paginator' => new LengthAwarePaginator($results, 3, 10)])
                ->assertSee('href="'.$prefix.'/actualitat/x"', false)
                ->assertSee('href="'.$prefix.'/serveis/x"', false)
                ->assertSee('href="'.$prefix.'/pages/x"', false);
        }
    }

    public function test_saved_and_edited_content_is_found_in_each_language(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Full-text search needs PostgreSQL.');
        }

        $service = ServiceModel::create(['slug' => 'fiscal', 'name' => ['ca' => 'Vell', 'es' => 'Asesoría Fiscal'], 'description' => ['ca' => '<p>Impostos &amp; tributs</p>'], 'active' => true, 'sort_order' => 1]);
        $service->update(['name' => ['ca' => 'Assessoria Fiscal', 'es' => 'Asesoría Fiscal']]);
        ServiceModel::create(['slug' => 'ocult', 'name' => ['ca' => 'Assessoria oculta'], 'description' => ['ca' => 'x'], 'active' => false, 'sort_order' => 2]);
        NewsModel::create(['slug' => 'nova', 'title' => ['ca' => 'Reforma'], 'excerpt' => ['ca' => 'x'], 'body' => ['ca' => '<p>Nova assessoria</p>'], 'published' => true, 'published_at' => now()]);
        PageModel::create(['slug' => 'equip', 'title' => ['ca' => 'Qui som'], 'content' => ['ca' => 'Una assessoria propera'], 'published' => true, 'published_at' => now()]);

        $this->get('/search?q=assessoria')->assertOk()
            ->assertSee('href="/serveis/fiscal"', false)
            ->assertSee('href="/actualitat/nova"', false)
            ->assertSee('href="/pages/equip"', false)
            ->assertDontSee('/serveis/ocult')
            ->assertSee('<mark>Assessoria</mark> Fiscal', false)
            ->assertDontSee('<p>Impostos', false);
        $this->get('/search?q=vell')->assertOk()->assertDontSee('/serveis/fiscal');
        foreach (['asesoria', 'asesoría', 'ASESORÍA'] as $query) {
            $this->get('/es/search?q='.urlencode($query), ['Accept-Language' => 'es'])->assertOk()->assertSee('href="/es/serveis/fiscal"', false);
        }
    }
}
