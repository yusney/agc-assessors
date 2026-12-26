<?php

declare(strict_types=1);

namespace AGC\Filament\Resources\ContactMessageResource\Pages;

use AGC\Filament\Resources\ContactMessageResource;
use AGC\Infrastructure\Persistence\Eloquent\Models\ContactMessage;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;

class ViewContactMessage extends ViewRecord
{
    protected static string $resource = ContactMessageResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $message = $this->getRecord();
        if ($message instanceof ContactMessage && $message->read_at === null) {
            $message->update(['read_at' => now()]);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
