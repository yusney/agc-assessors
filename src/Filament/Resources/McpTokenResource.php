<?php

declare(strict_types=1);

namespace AGC\Filament\Resources;

use AGC\Filament\Resources\McpTokenResource\Pages\ListMcpTokens;
use AGC\Infrastructure\Persistence\Eloquent\Models\McpToken;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class McpTokenResource extends Resource
{
    protected static ?string $model = McpToken::class;

    protected static ?string $slug = 'mcp-tokens';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-key';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistema';

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return 'Acceso para asistentes';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Accesos para asistentes';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable(),
                TextColumn::make('status')->label('Estado')->badge()
                    ->state(fn (McpToken $record): string => match (true) {
                        $record->revoked_at !== null => 'Anulado',
                        $record->expires_at->isPast() => 'Caducado',
                        ! $record->isUsable() => 'Sin permiso',
                        default => 'Activo',
                    })
                    ->color(fn (string $state): string => $state === 'Activo' ? 'success' : 'gray'),
                TextColumn::make('can_write')->label('Permiso')->formatStateUsing(fn (bool $state): string => $state ? 'Leer y cambiar' : 'Solo leer'),
                TextColumn::make('user.name')->label('Creado por'),
                TextColumn::make('expires_at')->label('Caduca')->dateTime('d/m/Y'),
                TextColumn::make('last_used_at')->label('Último uso')->dateTime('d/m/Y H:i')->placeholder('Nunca'),
            ])
            ->actions([
                Action::make('revoke')
                    ->label('Anular')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->authorize('update')
                    ->requiresConfirmation()
                    ->modalDescription('El asistente que lo use dejará de tener acceso de inmediato. No se puede deshacer.')
                    ->visible(fn (McpToken $record): bool => $record->revoked_at === null)
                    ->action(fn (McpToken $record) => $record->revoke()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListMcpTokens::route('/')];
    }
}
