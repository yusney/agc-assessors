<?php

declare(strict_types=1);

namespace AGC\Filament\Resources\JobApplicationResource\Pages;

use AGC\Filament\Resources\JobApplicationResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;

class ViewJobApplication extends ViewRecord
{
    protected static string $resource = JobApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            JobApplicationResource::downloadCvAction(),
            DeleteAction::make(),
        ];
    }
}
