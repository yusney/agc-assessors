<?php

declare(strict_types=1);

namespace AGC\Filament\Resources;

use AGC\Filament\Resources\ContactMessageResource\Pages\ListContactMessages;
use AGC\Filament\Resources\ContactMessageResource\Pages\ViewContactMessage;
use AGC\Infrastructure\Persistence\Eloquent\Models\ContactMessage;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ContactMessageResource extends Resource
{
    protected static ?string $model = ContactMessage::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static string|\UnitEnum|null $navigationGroup = 'Solicitudes';

    protected static ?int $navigationSort = 0;

    public static function getModelLabel(): string
    {
        return 'Mensaje de contacto';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Mensajes de contacto';
    }

    /** Messages only come from the public form. */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $unread = ContactMessage::whereNull('read_at')->count();

        return $unread > 0 ? (string) $unread : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Sin leer';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Mensaje')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('name')->label('Nombre'),
                    TextEntry::make('created_at')->label('Recibido')->dateTime('d/m/Y H:i'),
                    TextEntry::make('email')->label('Email')->copyable(),
                    TextEntry::make('phone')->label('Teléfono')->placeholder('—')->copyable(),
                    TextEntry::make('subject')->label('Asunto'),
                    IconEntry::make('email_sent')->label('Aviso enviado por correo')->boolean(),
                    TextEntry::make('message')->label('Mensaje')->columnSpanFull()->extraAttributes(['style' => 'white-space: pre-wrap']),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Recibido')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('name')->label('Nombre')->searchable()->sortable(),
                TextColumn::make('email')->label('Email')->searchable()->copyable(),
                TextColumn::make('subject')->label('Asunto')->searchable()->limit(50),
                IconColumn::make('read_at')->label('Leído')->boolean()->state(fn (ContactMessage $record): bool => $record->read_at !== null),
                IconColumn::make('email_sent')->label('Correo enviado')->boolean(),
            ])
            ->filters([
                TernaryFilter::make('read_at')->label('Leído')->nullable(),
            ])
            ->actions([
                ViewAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContactMessages::route('/'),
            'view' => ViewContactMessage::route('/{record}'),
        ];
    }
}
