<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GiftCertificateOrderResource\Pages\ManageGiftCertificateOrders;
use App\Models\GiftCertificateOrder;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class GiftCertificateOrderResource extends Resource
{
    protected static ?string $model = GiftCertificateOrder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static string|UnitEnum|null $navigationGroup = 'Заявки';

    protected static ?string $navigationLabel = 'Сертификаты';

    protected static ?string $modelLabel = 'сертификат';

    protected static ?string $pluralModelLabel = 'Сертификаты';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'code';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Код')
                    ->searchable()
                    ->copyable()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Создан')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                TextColumn::make('amount')
                    ->label('Номинал')
                    ->alignEnd()
                    ->sortable()
                    ->formatStateUsing(fn ($state): string => number_format((int) $state, 0, ',', ' ').' ₽'),
                TextColumn::make('buyer_name')
                    ->label('Покупатель')
                    ->searchable()
                    ->description(fn (GiftCertificateOrder $record): string => $record->buyer_phone),
                TextColumn::make('buyer_email')
                    ->label('Почта')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('recipient_name')
                    ->label('Кому')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('mode')
                    ->label('Режим')
                    ->badge()
                    ->formatStateUsing(fn (GiftCertificateOrder $record): string => $record->modeLabel()),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        GiftCertificateOrder::STATUS_PAID => 'success',
                        GiftCertificateOrder::STATUS_AWAITING_PAYMENT => 'warning',
                        GiftCertificateOrder::STATUS_CANCELLED => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (GiftCertificateOrder $record): string => $record->statusLabel()),
                TextColumn::make('wishes')
                    ->label('Пожелания')
                    ->limit(40)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options([
                        GiftCertificateOrder::STATUS_NEW => 'Новая',
                        GiftCertificateOrder::STATUS_AWAITING_PAYMENT => 'Ждёт оплаты',
                        GiftCertificateOrder::STATUS_PAID => 'Оплачен',
                        GiftCertificateOrder::STATUS_CANCELLED => 'Отменён',
                    ]),
                SelectFilter::make('mode')
                    ->label('Режим')
                    ->options([
                        GiftCertificateOrder::MODE_ORDER => 'Заказ',
                        GiftCertificateOrder::MODE_PAY => 'Оплата',
                    ]),
            ])
            ->recordActions([
                Action::make('markPaid')
                    ->label('Отметить оплаченным')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (GiftCertificateOrder $record): bool => $record->status !== GiftCertificateOrder::STATUS_PAID)
                    ->requiresConfirmation()
                    ->action(function (GiftCertificateOrder $record): void {
                        $record->markPaid();
                        Notification::make()->title('Сертификат отмечен оплаченным')->success()->send();
                    }),
                Action::make('cancel')
                    ->label('Отменить')
                    ->color('danger')
                    ->visible(fn (GiftCertificateOrder $record): bool => ! in_array($record->status, [
                        GiftCertificateOrder::STATUS_PAID,
                        GiftCertificateOrder::STATUS_CANCELLED,
                    ], true))
                    ->requiresConfirmation()
                    ->action(function (GiftCertificateOrder $record): void {
                        $record->update(['status' => GiftCertificateOrder::STATUS_CANCELLED]);
                        Notification::make()->title('Заявка отменена')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGiftCertificateOrders::route('/'),
        ];
    }
}
