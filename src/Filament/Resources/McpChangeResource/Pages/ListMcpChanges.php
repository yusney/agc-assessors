<?php

declare(strict_types=1);

namespace AGC\Filament\Resources\McpChangeResource\Pages;

use AGC\Filament\Resources\McpChangeResource;
use Filament\Resources\Pages\ListRecords;

final class ListMcpChanges extends ListRecords
{
    protected static string $resource = McpChangeResource::class;

    protected ?string $subheading = 'Todo lo que han cambiado los asistentes de IA. Los cambios hechos a mano en el panel no aparecen aquí.';
}
