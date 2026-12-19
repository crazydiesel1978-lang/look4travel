<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NotificationDispatchResource\Pages\ManageNotificationDispatches;
use App\Models\NotificationDispatch;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class NotificationDispatchResource extends Resource
{
    protected static ?string $model = NotificationDispatch::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = 'Уведомления';

    protected static ?string $navigationLabel = 'Отправки';

    protected static ?string $modelLabel = 'отправка';

    protected static ?string $pluralModelLabel = 'Отправки';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->searchable()
            ->searchPlaceholder('Фамилия или email')
            ->searchUsing(function (Builder $query, string $search): void {
                $query->searchClients($search);
            })
            ->columns([
                TextColumn::make('created_at')
                    ->label('Когда')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                TextColumn::make('rule.name')
                    ->label('Событие')
                    ->wrap(),
                TextColumn::make('recipient_name')
                    ->label('Клиент')
                    ->description(fn (NotificationDispatch $record): string => (string) ($record->recipient_email ?: $record->recipient_phone ?: '')),
                TextColumn::make('context.manager')
                    ->label('Менеджер')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('delivery')
                    ->label('Доставка')
                    ->badge()
                    ->state(fn (NotificationDispatch $record): string => $record->deliveryLabel())
                    ->color(fn (NotificationDispatch $record): string => match ($record->status) {
                        NotificationDispatch::STATUS_SENT => 'success',
                        NotificationDispatch::STATUS_FAILED => 'danger',
                        NotificationDispatch::STATUS_QUEUED, NotificationDispatch::STATUS_SENDING => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('opened_at')
                    ->label('Прочитано')
                    ->placeholder('Нет')
                    ->dateTime('d.m.Y H:i')
                    ->description(fn (NotificationDispatch $record): ?string => $record->open_count > 0
                        ? 'открытий: '.$record->open_count
                        : null)
                    ->sortable()
                    ->toggleable(),
                IconColumn::make('unsubscribed')
                    ->label('Отписка')
                    ->boolean()
                    ->getStateUsing(fn (NotificationDispatch $record): bool => $record->isUnsubscribed())
                    ->trueIcon(Heroicon::OutlinedNoSymbol)
                    ->falseIcon(Heroicon::OutlinedMinus)
                    ->trueColor('danger')
                    ->falseColor('gray')
                    ->tooltip(fn (NotificationDispatch $record): ?string => $record->unsubscribed_at
                        ? 'Отписался '.$record->unsubscribed_at->format('d.m.Y H:i')
                        : ($record->isUnsubscribed() ? 'В списке отписок' : null)),
                TextColumn::make('mag_id')
                    ->label('Mag ID')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('trigger_on')
                    ->label('Дата триггера')
                    ->date('d.m.Y')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        NotificationDispatch::STATUS_SENT => 'Отправлено',
                        NotificationDispatch::STATUS_FAILED => 'Ошибка',
                        NotificationDispatch::STATUS_SKIPPED => 'Пропущено',
                        NotificationDispatch::STATUS_QUEUED => 'В очереди',
                        NotificationDispatch::STATUS_SENDING => 'Отправляется',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        NotificationDispatch::STATUS_SENT => 'success',
                        NotificationDispatch::STATUS_FAILED => 'danger',
                        NotificationDispatch::STATUS_QUEUED => 'warning',
                        NotificationDispatch::STATUS_SENDING => 'info',
                        default => 'gray',
                    })
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('rendered_subject')
                    ->label('Тема')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('error_message')
                    ->label('Ошибка')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('notification_rule_id')
                    ->label('Событие')
                    ->relationship('rule', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options([
                        NotificationDispatch::STATUS_SENT => 'Отправлено',
                        NotificationDispatch::STATUS_FAILED => 'Ошибка',
                        NotificationDispatch::STATUS_SKIPPED => 'Пропущено',
                        NotificationDispatch::STATUS_QUEUED => 'В очереди',
                        NotificationDispatch::STATUS_SENDING => 'Отправляется',
                    ]),
                TernaryFilter::make('opened')
                    ->label('Прочитано')
                    ->nullable()
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('opened_at'),
                        false: fn ($query) => $query->whereNull('opened_at'),
                    ),
                TernaryFilter::make('unsubscribed')
                    ->label('Отписался')
                    ->nullable()
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('unsubscribed_at'),
                        false: fn ($query) => $query->whereNull('unsubscribed_at'),
                    ),
            ])
            ->recordActions([
                Action::make('viewEmail')
                    ->label('Открыть письмо')
                    ->icon(Heroicon::OutlinedEye)
                    ->modalHeading(fn (NotificationDispatch $record): string => filled($record->rendered_subject)
                        ? (string) $record->rendered_subject
                        : 'Письмо')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Закрыть')
                    ->modalWidth('5xl')
                    ->visible(fn (NotificationDispatch $record): bool => filled($record->rendered_html))
                    ->modalContent(fn (NotificationDispatch $record) => view(
                        'filament.notifications.view-sent-email',
                        ['record' => $record],
                    )),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageNotificationDispatches::route('/'),
        ];
    }
}
