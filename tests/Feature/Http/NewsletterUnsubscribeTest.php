<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use AGC\Infrastructure\Persistence\Eloquent\Models\NewsletterSubscriberModel;
use App\Mail\NewsletterUnsubscribeMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

final class NewsletterUnsubscribeTest extends TestCase
{
    use RefreshDatabase;

    private function subscriber(bool $active = true): NewsletterSubscriberModel
    {
        return NewsletterSubscriberModel::create(['email' => 'anna@example.com', 'is_active' => $active, 'subscribed_at' => now()]);
    }

    /** @return array<string, mixed> */
    private function form(string $email): array
    {
        return ['email' => $email, '_form_token' => encrypt(now()->timestamp - 10)];
    }

    public function test_form_sends_a_confirmation_link_instead_of_unsubscribing(): void
    {
        Mail::fake();
        $subscriber = $this->subscriber();

        $this->post('/newsletter/unsubscribe', $this->form('anna@example.com'))
            ->assertOk()->assertSee(__('messages.newsletter.unsubscribe_requested_message'));

        $this->assertTrue($subscriber->fresh()->is_active);
        Mail::assertSent(NewsletterUnsubscribeMail::class, fn ($mail) => $mail->hasTo('anna@example.com'));
    }

    public function test_form_does_not_reveal_whether_an_address_is_subscribed(): void
    {
        Mail::fake();
        $this->subscriber(active: false);

        foreach (['anna@example.com', 'unknown@example.com'] as $email) {
            $this->post('/newsletter/unsubscribe', $this->form($email))
                ->assertOk()->assertSee(__('messages.newsletter.unsubscribe_requested_message'));
        }

        Mail::assertNothingSent();
    }

    public function test_signed_link_asks_for_confirmation_and_then_unsubscribes(): void
    {
        foreach (['ca', 'es', 'en'] as $locale) {
            $subscriber = NewsletterSubscriberModel::create(['email' => $locale.'@example.com', 'is_active' => true]);
            $url = $subscriber->unsubscribeUrl($locale);

            // Mail scanners open links, so opening it must not change anything.
            $this->withSession(['locale' => 'es'])->get($url)->assertOk();
            $this->assertTrue($subscriber->fresh()->is_active);

            $this->post($url)->assertOk();
            $this->assertFalse($subscriber->fresh()->is_active);
        }
    }

    public function test_emailed_link_ignores_a_forged_host(): void
    {
        config(['app.url' => 'https://agcassessors.com']);
        Mail::fake();
        $this->subscriber();

        // The test client takes the Host header from the URL.
        $this->post('http://evil.example/newsletter/unsubscribe', $this->form('anna@example.com'))->assertOk();
        $this->travel(11)->minutes();
        $this->post('/newsletter/unsubscribe', $this->form('anna@example.com'), ['X-Forwarded-Host' => 'evil.example'])->assertOk();

        Mail::assertSent(NewsletterUnsubscribeMail::class, 2);
        Mail::assertSent(NewsletterUnsubscribeMail::class, fn ($mail) => str_contains($mail->render(), 'href="https://agcassessors.com/unsubscribe/'));
        Mail::assertNotSent(NewsletterUnsubscribeMail::class, fn ($mail) => str_contains($mail->render(), 'evil.example'));
    }

    public function test_a_subscriber_cannot_be_flooded_with_emails(): void
    {
        Mail::fake();
        $this->subscriber();

        foreach ([1, 1, 2] as $expected) {
            if ($expected === 2) {
                $this->travel(11)->minutes();
            }
            $this->post('/newsletter/unsubscribe', $this->form('anna@example.com'))
                ->assertOk()->assertSee(__('messages.newsletter.unsubscribe_requested_message'));
            Mail::assertSent(NewsletterUnsubscribeMail::class, $expected);
        }
    }

    public function test_old_links_lead_to_the_form_in_the_same_language(): void
    {
        $this->get('/es/unsubscribe/'.base64_encode('anna@example.com'))->assertRedirect('/es/newsletter/unsubscribe');
    }

    public function test_mail_failure_is_reported_without_revealing_the_subscription(): void
    {
        Exceptions::fake();
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
        $this->subscriber();

        $this->post('/newsletter/unsubscribe', $this->form('anna@example.com'))
            ->assertOk()->assertSee(__('messages.newsletter.unsubscribe_requested_message'));

        Exceptions::assertReported(TransportException::class);
    }

    public function test_unsigned_or_altered_links_are_rejected(): void
    {
        $subscriber = $this->subscriber();
        $other = NewsletterSubscriberModel::create(['email' => 'other@example.com', 'is_active' => true]);
        $altered = str_replace('/unsubscribe/'.$subscriber->id, '/unsubscribe/'.$other->id, $subscriber->unsubscribeUrl('ca'));

        foreach (['/unsubscribe/'.$subscriber->id, $altered, '/unsubscribe/'.base64_encode('other@example.com')] as $url) {
            $this->get($url)->assertRedirect('/newsletter/unsubscribe');
            $this->post($url)->assertForbidden();
        }

        $this->assertTrue($subscriber->fresh()->is_active);
        $this->assertTrue($other->fresh()->is_active);
    }

    public function test_mail_contains_a_working_link(): void
    {
        $subscriber = $this->subscriber();

        (new NewsletterUnsubscribeMail($subscriber, 'es'))
            ->assertSeeInHtml($subscriber->unsubscribeUrl('es'))
            ->assertHasSubject(__('messages.newsletter.unsubscribe_mail_subject', [], 'es'));
    }
}
