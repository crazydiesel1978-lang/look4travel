<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NotificationUnsubscribeResource\Pages\ManageNotificationUnsubscribes;
use App\Models\NotificationUnsubscribe;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class NotificationUnsubscribeResource extends Resource
{
    protected static ?string $model = NotificationUnsubscribe::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNoSymbol;

    protected static string|UnitEnum|null $navigationGroup = 'Уведомления';

    protected static ?string $navigationLabel = 'Отписки';

    protected static ?string $modelLabel = 'отписка';

    protected static ?string $pluralModelLabel = 'Отписки';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('source')
                    ->label('Источник')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'email_link' => 'Ссылка в письме',
                        'admin' => 'Вручную',
                        default => $state ?: '—',
                    })
                    ->color('gray'),
                TextColumn::make('created_at')
                    ->label('Когда')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageNotificationUnsubscribes::route('/'),
        ];
    }
}
