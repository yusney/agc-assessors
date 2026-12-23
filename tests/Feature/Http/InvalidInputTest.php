<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

final class InvalidInputTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['/actualitat/___'])]
    #[TestWith(['/serveis/___'])]
    #[TestWith(['/actualitat/-'])]
    public function test_slugs_without_valid_characters_return_404(string $url): void
    {
        $this->get($url)->assertNotFound();
    }

    #[TestWith(['/search?q[]=a'])]
    #[TestWith(['/search?q=%00'])]
    #[TestWith(['/actualitat?page=99999999999999999999'])]
    #[TestWith(['/actualitat?page[]=2'])]
    public function test_malformed_query_parameters_do_not_fail(string $url): void
    {
        $this->get($url)->assertOk();
    }
}
