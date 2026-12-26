<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use AGC\Infrastructure\Persistence\Eloquent\Models\NewsModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class NewsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_article_is_visible(): void
    {
        $this->createArticle('published-article', true);

        $this->get('/actualitat/published-article')
            ->assertOk()
            ->assertSee('Títol de prova');
    }

    public function test_unpublished_article_returns_not_found_in_every_locale(): void
    {
        $this->createArticle('draft-article', false);

        foreach (['', '/es', '/en'] as $prefix) {
            $this->get($prefix.'/actualitat/draft-article')->assertNotFound();
        }
    }

    /** @return iterable<string, array{0: string, 1: string, 2?: string}> */
    public static function localizedDates(): iterable
    {
        yield 'Catalan' => ['', '18 d\'abril de 2026'];
        yield 'Catalan consonant' => ['', '3 de març de 2026', '2026-03-03 10:00:00'];
        yield 'Spanish' => ['/es', '18 de abril de 2026'];
        yield 'English' => ['/en', 'April 18, 2026'];
    }

    #[DataProvider('localizedDates')]
    public function test_article_date_is_written_in_the_page_language(string $prefix, string $date, string $publishedAt = '2026-04-18 10:00:00'): void
    {
        $this->createArticle('dated-article', true, $publishedAt);

        foreach (['/actualitat', '/actualitat/dated-article'] as $path) {
            $this->get($prefix.$path)->assertOk()->assertSee($date);
        }
    }

    public function test_article_title_is_not_drawn_over_the_photo(): void
    {
        $this->createArticle('published-article', true);

        $html = (string) $this->get('/actualitat/published-article')->assertOk()->getContent();

        $this->assertStringNotContainsString('bg-black/40', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
    }

    public function test_news_list_links_to_the_older_articles(): void
    {
        foreach (range(1, 8) as $day) {
            $this->createArticle("article-$day", true, "2026-04-0$day 10:00:00");
        }

        foreach (['' => 'Veure més notícies', '/es' => 'Ver más noticias', '/en' => 'See more news'] as $prefix => $label) {
            $this->get($prefix.'/actualitat')
                ->assertOk()
                ->assertSee($label)
                ->assertSee($prefix.'/actualitat?page=2"', false)
                ->assertDontSee('/actualitat/article-1"', false);

            $this->get($prefix.'/actualitat?page=2')
                ->assertOk()
                ->assertSee('/actualitat/article-1"', false)
                ->assertDontSee($label);
        }
    }

    public function test_short_news_list_has_no_more_button(): void
    {
        $this->createArticle('only-article', true);

        $this->get('/es/actualitat')->assertOk()->assertDontSee('Ver más noticias');
    }

    private function createArticle(string $slug, bool $published, ?string $publishedAt = null): void
    {
        // Quietly: the saved hook builds a PostgreSQL-only search vector.
        (new NewsModel)->forceFill([
            'slug' => $slug,
            'title' => ['ca' => 'Títol de prova', 'es' => 'Título de prueba', 'en' => 'Test title'],
            'excerpt' => ['ca' => 'Extracte', 'es' => 'Extracto', 'en' => 'Excerpt'],
            'body' => ['ca' => '<p>Cos</p>', 'es' => '<p>Cuerpo</p>', 'en' => '<p>Body</p>'],
            'seo_title' => [],
            'seo_description' => [],
            'published' => $published,
            'published_at' => $published ? ($publishedAt ?? now()) : null,
        ])->saveQuietly();
    }
}
