<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use AGC\Infrastructure\Persistence\Eloquent\Models\NewsletterSubscriberModel;
use App\Mail\ContactFormMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class SpamProtectionTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function contactData(int $secondsOnPage): array
    {
        return [
            'name' => 'Anna', 'email' => 'anna@example.com', 'subject' => 'IRPF',
            'message' => 'Hola', 'privacy' => '1',
            '_form_token' => encrypt(now()->timestamp - $secondsOnPage),
        ];
    }

    public function test_rejected_submission_is_explained_and_keeps_the_input(): void
    {
        Mail::fake();

        $this->from('/contacte')->followingRedirects()
            ->post('/contacte', $this->contactData(0))
            ->assertOk()
            ->assertSee(__('messages.spam.rejected'))
            ->assertSee('anna@example.com')
            ->assertSee('x-data="{ accepted: true }"', false);

        Mail::assertNothingSent();
    }

    public function test_honeypot_and_missing_or_invalid_tokens_are_rejected(): void
    {
        Mail::fake();
        $valid = $this->contactData(10);

        foreach ([['_h_url' => 'x'], ['_h_name' => 'x'], ['_form_token' => null], ['_form_token' => 'x'], ['_form_token' => ['x']]] as $change) {
            $this->from('/contacte')->post('/contacte', [...$valid, ...$change])
                ->assertRedirect('/contacte')
                ->assertSessionHas('error');
        }

        Mail::assertNothingSent();
    }

    public function test_ajax_rejection_does_not_report_success(): void
    {
        $this->post('/newsletter', [
            'email' => 'anna@example.com', 'newsletter_privacy' => '1',
            '_form_token' => encrypt(now()->timestamp),
        ], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(422)
            ->assertJson(['success' => false, 'message' => __('messages.spam.rejected')]);

        $this->assertSame(0, NewsletterSubscriberModel::count());
    }

    public function test_valid_submission_is_sent_and_stays_in_the_visitor_language(): void
    {
        Mail::fake();

        $this->get('/es/contacte')->assertOk()->assertSee('action="/es/contacte"', false);
        $this->post('/es/contacte', $this->contactData(10))->assertRedirect('/es/contacte')->assertSessionHas('success');

        Mail::assertSent(ContactFormMail::class, 1);
    }
}
