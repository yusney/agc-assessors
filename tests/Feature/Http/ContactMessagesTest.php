<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use AGC\Infrastructure\Persistence\Eloquent\Models\ContactMessage;
use App\Mail\ContactFormMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

final class ContactMessagesTest extends TestCase
{
    use RefreshDatabase;

    /** @param array<string, mixed> $change */
    private function send(array $change = []): TestResponse
    {
        return $this->from('/es/contacte')->post('/es/contacte', [
            'name' => 'Anna Puig', 'email' => 'anna@example.com', 'phone' => '600 000 000',
            'subject' => 'IRPF', 'message' => "Hola\nadiós", 'privacy' => '1',
            '_form_token' => encrypt(now()->timestamp - 10), ...$change,
        ]);
    }

    private function breakMail(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));
    }

    public function test_message_is_stored_and_emailed(): void
    {
        Mail::fake();

        $this->send()->assertRedirect('/es/contacte')->assertSessionHas('success');

        Mail::assertSent(ContactFormMail::class, 1);
        $message = ContactMessage::sole();
        $this->assertSame(
            ['Anna Puig', 'anna@example.com', '600 000 000', 'IRPF', "Hola\nadiós", true, null],
            [$message->name, $message->email, $message->phone, $message->subject, $message->message, $message->email_sent, $message->read_at],
        );
    }

    public function test_message_is_kept_when_the_email_fails(): void
    {
        $this->breakMail();

        $this->send()->assertRedirect('/es/contacte')->assertSessionHas('success');

        $this->assertFalse(ContactMessage::sole()->email_sent);
    }

    public function test_message_is_still_emailed_when_it_cannot_be_stored(): void
    {
        Mail::fake();
        Schema::drop('contact_messages');

        $this->send()->assertRedirect('/es/contacte')->assertSessionHas('success');

        Mail::assertSent(ContactFormMail::class, 1);
    }

    public function test_visitor_is_told_when_the_message_is_neither_stored_nor_emailed(): void
    {
        Schema::drop('contact_messages');
        $this->breakMail();

        $this->send()->assertRedirect('/es/contacte')
            ->assertSessionHas('error')->assertSessionMissing('success')->assertSessionHasInput('email');
    }

    public function test_invalid_or_automatic_messages_are_not_stored(): void
    {
        Mail::fake();

        $this->send(['privacy' => null])->assertSessionHasErrors('privacy');
        $this->send(['_h_url' => 'x'])->assertSessionHas('error');

        $this->assertSame(0, ContactMessage::count());
    }
}
