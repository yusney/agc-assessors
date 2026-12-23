<?php

declare(strict_types=1);

namespace AGC\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\URL;

final class NewsletterSubscriberModel extends Model
{
    use SoftDeletes;

    protected $table = 'newsletter_subscribers';

    protected $fillable = [
        'email',
        'is_active',
        'subscribed_at',
        'unsubscribed_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'subscribed_at' => 'datetime',
        'unsubscribed_at' => 'datetime',
    ];

    public function subscribe(): void
    {
        $this->update([
            'is_active' => true,
            'subscribed_at' => now(),
            'unsubscribed_at' => null,
        ]);
    }

    /**
     * The signature covers only the path so links survive a domain change. The
     * host comes from the configuration because request headers can be forged.
     */
    public function unsubscribeUrl(string $locale): string
    {
        return rtrim((string) config('app.url'), '/')
            .URL::signedRoute('newsletter.unsubscribe.'.$locale, ['subscriber' => $this->getKey()], absolute: false);
    }

    public function unsubscribe(): void
    {
        $this->update([
            'is_active' => false,
            'unsubscribed_at' => now(),
        ]);
    }
}
