<?php

declare(strict_types=1);

namespace AGC\Filament\Resources\McpTokenResource\Pages;

use AGC\Filament\Resources\McpTokenResource;
use AGC\Infrastructure\Persistence\Eloquent\Models\McpToken;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ListRecords;

final class ListMcpTokens extends ListRecords
{
    protected static string $resource = McpTokenResource::class;

    protected ?string $subheading = 'Cada acceso permite a un asistente de IA consultar el contenido de la web y, si lo permites, cambiarlo. No da acceso a usuarios, candidaturas ni suscriptores.';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('issue')
                ->label('Crear acceso')
                ->authorize(fn (): bool => McpTokenResource::canCreate())
                ->schema([
                    TextInput::make('name')->label('Nombre')->placeholder('Claude del despacho')->required()->maxLength(100),
                    Select::make('days')->label('Caduca en')->options([30 => '30 días', 90 => '90 días', 365 => '1 año'])->default(90)->required(),
                    Toggle::make('can_write')->label('Puede cambiar el contenido')->helperText('Los cambios se publican al momento y quedan en el historial, donde puedes deshacerlos. Las noticias nuevas quedan como borrador.'),
                ])
                ->action(function (array $data): void {
                    [, $plain] = McpToken::issue(auth()->user(), $data['name'], now()->addDays((int) $data['days']), (bool) ($data['can_write'] ?? false));
                    $this->replaceMountedAction('showToken', ['token' => $plain]);
                }),
        ];
    }

    public function showTokenAction(): Action
    {
        return Action::make('showToken')
            ->modalHeading('Copia el token ahora')
            ->modalDescription('No se volverá a mostrar. Trátalo como una contraseña: no lo envíes por correo ni por chat.')
            ->schema(fn (array $arguments): array => [
                TextEntry::make('token')->label('Token')->state($arguments['token'] ?? '')->copyable()->fontFamily('mono'),
                TextEntry::make('url')->label('Dirección del servidor')->state(url('/mcp'))->copyable()->fontFamily('mono'),
            ])
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Ya lo he copiado');
    }
}
