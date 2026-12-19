<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MagTravelOrderResource\Pages\ManageMagTravelOrders;
use App\Models\MagTravelOrder;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class MagTravelOrderResource extends Resource
{
    protected static ?string $model = MagTravelOrder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Отчёты';

    protected static ?string $navigationLabel = 'Отчёт Mag.Travel';

    protected static ?string $modelLabel = 'заказ Mag.Travel';

    protected static ?string $pluralModelLabel = 'Отчёт Mag.Travel';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'agreement_code';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_on', 'desc')
            ->persistSortInSession()
            ->columns([
                TextColumn::make('agreement_code')
                    ->label('№ заказа')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('supplier_booking_code')
                    ->label('№ у туроператора')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->placeholder('—'),
                TextColumn::make('created_on')
                    ->label('Дата создания')
                    ->date('d.m.Y')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('check_in_on')
                    ->label('Дата заезда')
                    ->date('d.m.Y')
                    ->sortable()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('tourist_name')
                    ->label('ФИО туриста')
                    ->searchable()
                    ->wrap()
                    ->placeholder('—'),
                TextColumn::make('tourist_amount')
                    ->label('Сумма от туриста')
                    ->alignEnd()
                    ->sortable()
                    ->formatStateUsing(fn ($state, MagTravelOrder $record): string => self::money((float) $state, $record->currency)),
                TextColumn::make('operator_amount')
                    ->label('Оплачено ТО')
                    ->alignEnd()
                    ->sortable()
                    ->formatStateUsing(fn ($state, MagTravelOrder $record): string => self::money((float) $state, $record->currency)),
                TextColumn::make('planned_profit')
                    ->label('План. прибыль')
                    ->alignEnd()
                    ->sortable()
                    ->color(fn ($state): string => ((float) $state) >= 0 ? 'success' : 'danger')
                    ->formatStateUsing(fn ($state, MagTravelOrder $record): string => self::money((float) $state, $record->currency)),
                TextColumn::make('fact_profit')
                    ->label('Реал. прибыль')
                    ->alignEnd()
                    ->sortable()
                    ->color(fn ($state): string => ((float) $state) >= 0 ? 'success' : 'danger')
                    ->formatStateUsing(fn ($state, MagTravelOrder $record): string => self::money((float) $state, $record->currency)),
                TextColumn::make('status_name')
                    ->label('Статус')
                    ->badge()
                    ->toggleable(),
                TextColumn::make('operator_pay_status')
                    ->label('Оплата ТО')
                    ->toggleable(),
                TextColumn::make('supplier')
                    ->label('ТО')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('country')
                    ->label('Страна')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status_name')
                    ->label('Статус')
                    ->options(fn (): array => MagTravelOrder::query()
                        ->whereNotNull('status_name')
                        ->distinct()
                        ->orderBy('status_name')
                        ->pluck('status_name', 'status_name')
                        ->all()),
                Filter::make('created_on')
                    ->label('Дата создания')
                    ->columns(2)
                    ->form([
                        DatePicker::make('from')->label('Создание с'),
                        DatePicker::make('until')->label('Создание по'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_on', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_on', '<=', $date));
                    }),
                Filter::make('check_in_on')
                    ->label('Дата заезда')
                    ->columns(2)
                    ->form([
                        DatePicker::make('from')->label('Заезд с'),
                        DatePicker::make('until')->label('Заезд по'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('check_in_on', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('check_in_on', '<=', $date));
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns([
                'default' => 1,
                'md' => 2,
                'xl' => 3,
            ])
            ->deferFilters(false)
            ->recordActions([])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMagTravelOrders::route('/'),
        ];
    }

    private static function money(float $value, ?string $currency): string
    {
        $suffix = filled($currency) ? ' '.$currency : ' ₽';

        return number_format($value, 2, ',', ' ').$suffix;
    }
}
