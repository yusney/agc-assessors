<?php

declare(strict_types=1);

namespace AGC\Filament\Resources\ContactMessageResource\Pages;

use AGC\Filament\Resources\ContactMessageResource;
use Filament\Resources\Pages\ListRecords;

class ListContactMessages extends ListRecords
{
    protected static string $resource = ContactMessageResource::class;
}
