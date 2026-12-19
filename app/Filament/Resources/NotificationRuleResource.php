<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NotificationRuleResource\Pages\CreateNotificationRule;
use App\Filament\Resources\NotificationRuleResource\Pages\EditNotificationRule;
use App\Filament\Resources\NotificationRuleResource\Pages\ListNotificationRules;
use App\Models\NotificationRule;
use App\Services\Notifications\NotificationEventRunner;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Throwable;
use UnitEnum;

class NotificationRuleResource extends Resource
{
    protected static ?string $model = NotificationRule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static string|UnitEnum|null $navigationGroup = 'Уведомления';

    protected static ?string $navigationLabel = 'События';

    protected static ?string $modelLabel = 'событие';

    protected static ?string $pluralModelLabel = 'События';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Правило')
                ->schema([
                    TextInput::make('name')
                        ->label('Название')
                        ->required()
                        ->maxLength(180)
                        ->columnSpanFull(),
                    Select::make('event_type')
                        ->label('Тип события')
                        ->options(NotificationRule::eventTypeOptions())
                        ->required()
                        ->native(false)
                        ->live()
                        ->helperText(fn (Get $get): ?string => $get('event_type') === NotificationRule::TYPE_ALL_WITH_EMAIL
                            ? 'Массовая рассылка: ставится в очередь вручную, отправка по 1 письму в минуту, с отпиской.'
                            : null),
                    TextInput::make('offset_days')
                        ->label('Смещение, дней')
                        ->numeric()
                        ->default(0)
                        ->required()
                        ->visible(fn (Get $get): bool => $get('event_type') !== NotificationRule::TYPE_ALL_WITH_EMAIL)
                        ->helperText('Отрицательное — до даты, 0 — в день, положительное — после. Для дня рождения: −7 = за неделю.'),
                    Toggle::make('is_active')
                        ->label('Включено')
                        ->default(true),
                    TextInput::make('sort')
                        ->label('Сортировка')
                        ->numeric()
                        ->default(0),
                ])
                ->columns(2),
            Section::make('Письмо')
                ->description('Плейсхолдеры: {{name}} (имя и отчество) {{full_name}} {{email}} {{phone}} {{agreement}} {{country}} {{check_in}} {{check_out}} {{birthday}} {{passport_expires}} {{paid_at}} {{paid_amount}} {{manager}} {{supplier}} {{country_memo}} {{before_trip}} {{country_memo_url}} {{travel_memo_url}}. {{country_memo}} подставляет памятку по стране тура, {{before_trip}} — чеклист перед вылетом. В массовой рассылке — List-Unsubscribe и ссылка отписки.')
                ->schema([
                    TextInput::make('email_subject')
                        ->label('Тема письма')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),
                    Textarea::make('email_body')
                        ->label('HTML письма')
                        ->required()
                        ->rows(22)
                        ->helperText('Полный HTML с инлайн-стилями и кнопками. Rich-редактор отключён: он ломал таблицы и CTA в почтовых клиентах.')
                        ->extraInputAttributes(['style' => 'font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:12px;line-height:1.45;'])
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('name')
                    ->label('Название')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('event_type')
                    ->label('Событие')
                    ->formatStateUsing(fn (NotificationRule $record): string => $record->eventTypeLabel())
                    ->badge(),
                TextColumn::make('offset_days')
                    ->label('Когда')
                    ->formatStateUsing(fn (NotificationRule $record): string => $record->offsetLabel()),
                ToggleColumn::make('is_active')
                    ->label('Вкл'),
                TextColumn::make('updated_at')
                    ->label('Обновлено')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                Action::make('runNow')
                    ->label('Запустить сейчас')
                    ->icon(Heroicon::OutlinedPlay)
                    ->requiresConfirmation()
                    ->action(function (): void {
                        try {
                            $stats = app(NotificationEventRunner::class)->run();
                            Notification::make()
                                ->title('События поставлены в очередь')
                                ->body('В очередь: '.$stats['queued'].', ошибок: '.$stats['failed'].', пропущено: '.$stats['skipped'].'. Отправка — 1 письмо в минуту.')
                                ->success()
                                ->send();
                        } catch (Throwable $exception) {
                            Notification::make()
                                ->title('Не удалось запустить')
                                ->body($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNotificationRules::route('/'),
            'create' => CreateNotificationRule::route('/create'),
            'edit' => EditNotificationRule::route('/{record}/edit'),
        ];
    }
}
