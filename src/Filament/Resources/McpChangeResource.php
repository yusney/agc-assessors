<?php

declare(strict_types=1);

namespace AGC\Filament\Resources;

use AGC\Filament\Resources\McpChangeResource\Pages\ListMcpChanges;
use AGC\Infrastructure\Persistence\Eloquent\Models\McpChange;
use App\Mcp\ContentEditor;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

final class McpChangeResource extends Resource
{
    private const TYPES = [
        'home_section' => 'Sección de inicio', 'service' => 'Servicio', 'office' => 'Oficina', 'team_member' => 'Equipo',
        'news' => 'Noticia', 'page' => 'Página', 'menu_item' => 'Menú', 'setting' => 'Configuración',
    ];

    protected static ?string $model = McpChange::class;

    protected static ?string $slug = 'mcp-changes';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistema';

    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string
    {
        return 'Cambio de asistente';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Cambios de asistentes';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i'),
                TextColumn::make('token_name')->label('Acceso')->searchable(),
                TextColumn::make('content_type')->label('Tipo')->formatStateUsing(fn (string $state): string => self::TYPES[$state] ?? $state),
                TextColumn::make('content_label')->label('Contenido')->searchable()->limit(50),
                TextColumn::make('status')->label('Estado')->badge()
                    ->state(fn (McpChange $record): string => match (true) {
                        $record->reverted_at !== null => 'Deshecho',
                        $record->action === McpChange::CREATE => 'Borrador creado',
                        default => 'Aplicado',
                    })
                    ->color(fn (string $state): string => $state === 'Deshecho' ? 'gray' : 'success'),
            ])
            ->actions([
                Action::make('details')
                    ->label('Ver')
                    ->icon('heroicon-o-eye')
                    ->authorize('view')
                    ->visible(fn (McpChange $record): bool => $record->changes !== [])
                    ->modalHeading(fn (McpChange $record): string => $record->content_label)
                    ->schema(fn (McpChange $record): array => array_map(
                        fn (array $change, int $i): Section => Section::make($change['path'])->columns(2)->schema([
                            TextEntry::make("before{$i}")->label('Antes')->state(self::text($change['before'])),
                            TextEntry::make("after{$i}")->label('Después')->state(self::text($change['after'])),
                        ]),
                        $record->changes,
                        array_keys($record->changes),
                    ))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar'),
                Action::make('undo')
                    ->label('Deshacer')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('warning')
                    ->authorize('update')
                    ->requiresConfirmation()
                    ->modalDescription('La web volverá a mostrar el contenido anterior.')
                    ->visible(fn (McpChange $record): bool => $record->canBeUndone())
                    ->action(function (McpChange $record): void {
                        try {
                            app(ContentEditor::class)->undo($record, (string) auth()->user()?->name);
                            Notification::make()->title('Cambio deshecho')->success()->send();
                        } catch (ValidationException) {
                            Notification::make()->title('No se puede deshacer')->body('El contenido se volvió a cambiar después o ya no existe. Corrígelo a mano en su pantalla.')->danger()->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListMcpChanges::route('/')];
    }

    private static function text(mixed $value): string
    {
        return match (true) {
            $value === null, $value === '' => '(vacío)',
            is_bool($value) => $value ? 'Sí' : 'No',
            is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?: '',
            default => (string) $value,
        };
    }
}
