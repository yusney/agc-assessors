<?php

declare(strict_types=1);

namespace AGC\Filament\Resources;

use AGC\Filament\Resources\JobApplicationResource\Pages\ListJobApplications;
use AGC\Filament\Resources\JobApplicationResource\Pages\ViewJobApplication;
use AGC\Infrastructure\Persistence\Eloquent\Models\JobApplication;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JobApplicationResource extends Resource
{
    protected static ?string $model = JobApplication::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-briefcase';

    protected static string|\UnitEnum|null $navigationGroup = 'Solicitudes';

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return 'Candidatura';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Candidaturas';
    }

    /** Applications only come from the public form. */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos de la candidatura')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('name')->label('Nombre'),
                    TextEntry::make('last_name')->label('Apellidos'),
                    TextEntry::make('email')->label('Email')->copyable(),
                    TextEntry::make('phone')->label('Teléfono')->placeholder('—'),
                    TextEntry::make('department')->label('Departamento')->badge(),
                    TextEntry::make('created_at')->label('Recibida')->dateTime('d/m/Y H:i'),
                    TextEntry::make('message')->label('Mensaje')->columnSpanFull()->extraAttributes(['style' => 'white-space: pre-wrap']),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Recibida')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('name')->label('Nombre')->searchable()->sortable(),
                TextColumn::make('last_name')->label('Apellidos')->searchable()->sortable(),
                TextColumn::make('email')->label('Email')->searchable(),
                TextColumn::make('department')->label('Departamento')->badge(),
                IconColumn::make('cv_path')->label('CV')->boolean()->state(fn (JobApplication $record): bool => $record->cv_path !== null),
            ])
            ->actions([
                ViewAction::make(),
                self::downloadCvAction(),
                DeleteAction::make(),
            ]);
    }

    public static function downloadCvAction(): Action
    {
        return Action::make('downloadCv')
            ->label('Descargar CV')
            ->icon('heroicon-o-arrow-down-tray')
            ->authorize('view')
            ->visible(fn (JobApplication $record): bool => $record->cv_path !== null
                && Storage::disk('private')->exists($record->cv_path))
            ->action(fn (JobApplication $record): StreamedResponse => Storage::disk('private')
                ->download($record->cv_path, $record->cvDownloadName()));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJobApplications::route('/'),
            'view' => ViewJobApplication::route('/{record}'),
        ];
    }
}
