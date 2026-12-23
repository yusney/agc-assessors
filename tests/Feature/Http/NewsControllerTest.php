<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use AGC\Infrastructure\Persistence\Eloquent\Models\NewsModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    private function createArticle(string $slug, bool $published): void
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
            'published_at' => $published ? now() : null,
        ])->saveQuietly();
    }
}
