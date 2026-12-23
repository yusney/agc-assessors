<?php

declare(strict_types=1);

namespace AGC\Filament\Resources\JobApplicationResource\Pages;

use AGC\Filament\Resources\JobApplicationResource;
use Filament\Resources\Pages\ListRecords;

class ListJobApplications extends ListRecords
{
    protected static string $resource = JobApplicationResource::class;
}
