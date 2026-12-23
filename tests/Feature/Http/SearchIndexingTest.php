<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

final class SearchIndexingTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['https://agc.donduque.dev'])]
    #[TestWith(['https://agcassessors.com.example.test'])]
    public function test_other_hosts_are_not_indexable(string $host): void
    {
        $this->get($host.'/contacte')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex')
            ->assertSee('<meta name="robots" content="noindex">', false)
            ->assertDontSee('content="index, follow"', false);
    }

    #[TestWith(['https://agcassessors.com'])]
    #[TestWith(['https://www.agcassessors.com'])]
    public function test_public_domain_is_indexable(string $host): void
    {
        $this->get($host.'/contacte')
            ->assertOk()
            ->assertHeaderMissing('X-Robots-Tag')
            ->assertSee('<meta name="robots" content="index, follow">', false);
    }

    public function test_non_html_and_error_responses_carry_the_header(): void
    {
        $this->get('https://agc.donduque.dev/sitemap.xml')->assertOk()->assertHeader('X-Robots-Tag', 'noindex');
        $this->get('https://agc.donduque.dev/no-existe')->assertNotFound()->assertHeader('X-Robots-Tag', 'noindex');
    }
}
