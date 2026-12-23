<?php

declare(strict_types=1);

namespace AGC\Filament\Resources\NewsletterSubscriberResource\Pages;

use AGC\Filament\Resources\NewsletterSubscriberResource;
use Filament\Resources\Pages\ListRecords;

class ListNewsletterSubscribers extends ListRecords
{
    protected static string $resource = NewsletterSubscriberResource::class;
}
