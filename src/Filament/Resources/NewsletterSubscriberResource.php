<?php

declare(strict_types=1);

namespace AGC\Filament\Resources;

use AGC\Filament\Resources\NewsletterSubscriberResource\Pages\ListNewsletterSubscribers;
use AGC\Infrastructure\Persistence\Eloquent\Models\NewsletterSubscriberModel;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class NewsletterSubscriberResource extends Resource
{
    protected static ?string $model = NewsletterSubscriberModel::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-envelope';

    protected static string|\UnitEnum|null $navigationGroup = 'Solicitudes';

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return 'Suscriptor';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Suscriptores';
    }

    /** Subscriptions need the consent given in the public form. */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('subscribed_at', 'desc')
            ->columns([
                TextColumn::make('email')->label('Email')->searchable()->sortable()->copyable(),
                IconColumn::make('is_active')->label('Activo')->boolean(),
                TextColumn::make('subscribed_at')->label('Alta')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('unsubscribed_at')->label('Baja')->dateTime('d/m/Y H:i')->sortable()->placeholder('—'),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Activo'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNewsletterSubscribers::route('/'),
        ];
    }
}
