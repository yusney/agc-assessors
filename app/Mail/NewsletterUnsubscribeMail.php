<?php

declare(strict_types=1);

namespace App\Mail;

use AGC\Infrastructure\Persistence\Eloquent\Models\NewsletterSubscriberModel;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class NewsletterUnsubscribeMail extends Mailable
{
    public function __construct(
        private readonly NewsletterSubscriberModel $subscriber,
        private readonly string $language,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('messages.newsletter.unsubscribe_mail_subject', [], $this->language),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.newsletter-unsubscribe',
            with: [
                'language' => $this->language,
                'url' => $this->subscriber->unsubscribeUrl($this->language),
            ],
        );
    }
}
