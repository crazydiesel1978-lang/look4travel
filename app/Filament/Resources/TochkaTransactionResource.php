<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TochkaTransactionResource\Pages\ManageTochkaTransactions;
use App\Models\PaymentType;
use App\Models\TochkaTransaction;
use App\Services\Finance\PaymentTypeClassifier;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class TochkaTransactionResource extends Resource
{
    protected static ?string $model = TochkaTransaction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Интеграции';

    protected static ?string $navigationLabel = 'Платежи Точка';

    protected static ?string $modelLabel = 'платёж';

    protected static ?string $pluralModelLabel = 'Платежи Точка';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'transaction_id';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('document_date', 'desc')
            ->columns([
                TextColumn::make('document_date')
                    ->label('Дата')
                    ->date('d.m.Y')
                    ->sortable(),
                TextColumn::make('direction')
                    ->label('Приход/расход')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === TochkaTransaction::DIRECTION_CREDIT ? 'Приход' : 'Расход')
                    ->color(fn (string $state): string => $state === TochkaTransaction::DIRECTION_CREDIT ? 'success' : 'danger'),
                SelectColumn::make('payment_type_id')
                    ->label('Тип платежа')
                    ->options(fn (): array => PaymentType::query()
                        ->active()
                        ->orderBy('sort_order')
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->placeholder('Не задан')
                    ->searchable()
                    ->sortable()
                    ->updateStateUsing(function ($record, $state) {
                        if ($record instanceof TochkaTransaction) {
                            app(PaymentTypeClassifier::class)->assign(
                                $record,
                                filled($state) ? (int) $state : null,
                            );
                        }

                        return $state;
                    }),
                TextColumn::make('amount')
                    ->label('Сумма')
                    ->formatStateUsing(fn ($state, TochkaTransaction $record): string => number_format((float) $state, 2, ',', ' ').' '.$record->currency)
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('counterparty_name')
                    ->label('Контрагент')
                    ->searchable()
                    ->wrap()
                    ->placeholder('—'),
                TextColumn::make('description')
                    ->label('Основание')
                    ->limit(60)
                    ->wrap()
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('document_number')
                    ->label('№ док.')
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('synced_at')
                    ->label('Синхронизация')
                    ->dateTime('d.m.Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('direction')
                    ->label('Приход/расход')
                    ->options([
                        TochkaTransaction::DIRECTION_CREDIT => 'Приход',
                        TochkaTransaction::DIRECTION_DEBIT => 'Расход',
                    ]),
                SelectFilter::make('payment_type_id')
                    ->label('Тип платежа')
                    ->relationship('paymentType', 'name', hasEmptyOption: true)
                    ->emptyRelationshipOptionLabel('Без типа платежа')
                    ->searchable()
                    ->preload(),
            ], layout: FiltersLayout::Dropdown)
            ->recordActions([])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTochkaTransactions::route('/'),
        ];
    }
}
