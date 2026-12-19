<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentTypeResource\Pages\ManagePaymentTypes;
use App\Models\PaymentType;
use App\Services\Finance\PaymentTypeClassifier;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class PaymentTypeResource extends Resource
{
    protected static ?string $model = PaymentType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'Интеграции';

    protected static ?string $navigationLabel = 'Типы платежей';

    protected static ?string $modelLabel = 'тип платежа';

    protected static ?string $pluralModelLabel = 'Типы платежей';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextInput::make('name')
                    ->label('Название типа')
                    ->required()
                    ->maxLength(120)
                    ->unique(ignoreRecord: true),
                Textarea::make('keywords_text')
                    ->label('Ключевые фразы')
                    ->rows(8)
                    ->placeholder("комиссия\nкомиссия за осуществление переводов\nплата за обслуживание")
                    ->helperText('По одной фразе на строку. Если фраза встречается в основании платежа — тип проставится автоматически.')
                    ->required(false),
                TextInput::make('sort_order')
                    ->label('Порядок в списке')
                    ->numeric()
                    ->default(0),
                Toggle::make('is_active')
                    ->label('Активен')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->label('Тип платежа')
                    ->searchable()
                    ->sortable()
                    ->description(fn (PaymentType $record): ?string => filled($record->keywords)
                        ? null
                        : 'Нет ключевых фраз — автоопределение не сработает'),
                TextColumn::make('keywords')
                    ->label('Ключевые фразы')
                    ->badge()
                    ->placeholder('Не заданы')
                    ->listWithLineBreaks()
                    ->limitList(8)
                    ->tooltip(fn (PaymentType $record): ?string => filled($record->keywords)
                        ? implode("\n", $record->keywords)
                        : null)
                    ->wrap(),
                ToggleColumn::make('is_active')
                    ->label('Активен'),
                TextColumn::make('transactions_count')
                    ->counts('transactions')
                    ->label('Платежей')
                    ->sortable(),
                TextColumn::make('sort_order')
                    ->label('Порядок')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Фразы')
                    ->modalHeading(fn (PaymentType $record): string => 'Ключевые фразы: '.$record->name)
                    ->modalSubmitActionLabel('Сохранить и применить')
                    ->mutateRecordDataUsing(function (array $data): array {
                        $data['keywords_text'] = self::keywordsToText($data['keywords'] ?? null);

                        return $data;
                    })
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['keywords'] = self::textToKeywords($data['keywords_text'] ?? '');
                        unset($data['keywords_text']);

                        return $data;
                    })
                    ->after(function (): void {
                        self::applyKeywordsToUntypedPayments();
                    }),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePaymentTypes::route('/'),
        ];
    }

    public static function keywordsToText(mixed $keywords): string
    {
        if (! is_array($keywords) || $keywords === []) {
            return '';
        }

        return collect($keywords)
            ->filter(fn ($item): bool => is_string($item) && trim($item) !== '')
            ->map(fn (string $item): string => trim($item))
            ->implode("\n");
    }

    /**
     * @return list<string>
     */
    public static function textToKeywords(mixed $text): array
    {
        return app(PaymentTypeClassifier::class)->normalizeKeywords(
            collect(preg_split('/\r\n|\r|\n/', (string) $text) ?: [])
                ->map(fn ($line): string => trim((string) $line))
                ->filter()
                ->values()
                ->all(),
        );
    }

    public static function applyKeywordsToUntypedPayments(): void
    {
        $updated = app(PaymentTypeClassifier::class)->classifyUntyped();

        Notification::make()
            ->title('Фразы сохранены')
            ->body($updated > 0
                ? "Тип автоматически проставлен у {$updated} платежей без типа."
                : 'Новых совпадений среди платежей без типа не найдено.')
            ->success()
            ->send();
    }
}
