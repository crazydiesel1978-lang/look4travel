<?php

namespace App\Filament\Resources\MagTravelOrderResource\Pages;

use App\Filament\Resources\MagTravelOrderResource;
use App\Models\MagTravelOrder;
use App\Services\MagTravel\MagTravelException;
use App\Services\MagTravel\MagTravelOrderSync;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Enums\TextSize;

class ManageMagTravelOrders extends ManageRecords
{
    protected static string $resource = MagTravelOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('syncCheckInMonth')
                ->label('Загрузить заезды текущего месяца')
                ->action(function (): void {
                    try {
                        set_time_limit(180);
                        $from = now()->startOfMonth()->format('d.m.Y');
                        $to = now()->endOfMonth()->format('d.m.Y');
                        $result = app(MagTravelOrderSync::class)->syncCheckInBetween($from, $to);
                        Notification::make()
                            ->title('Заезды загружены')
                            ->body(sprintf(
                                'Путёвок с заездом %s–%s: %d.',
                                $from,
                                $to,
                                $result['imported'],
                            ))
                            ->success()
                            ->send();
                    } catch (MagTravelException $exception) {
                        Notification::make()
                            ->title('Ошибка Mag.Travel')
                            ->body($exception->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
            Action::make('sync')
                ->label('Загрузить все')
                ->color('gray')
                ->action(function (): void {
                    try {
                        set_time_limit(300);
                        $result = app(MagTravelOrderSync::class)->sync();
                        Notification::make()
                            ->title('Отчёт обновлён')
                            ->body(sprintf(
                                'Загружено записей: %d из ~%d (страниц: %d).',
                                $result['imported'],
                                $result['total'],
                                $result['pages'],
                            ))
                            ->success()
                            ->send();
                    } catch (MagTravelException $exception) {
                        Notification::make()
                            ->title('Ошибка Mag.Travel')
                            ->body($exception->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }

    public function content(Schema $schema): Schema
    {
        $totals = MagTravelOrder::query()
            ->selectRaw('COUNT(*) as orders_count')
            ->selectRaw('COALESCE(SUM(tourist_amount), 0) as tourist_sum')
            ->selectRaw('COALESCE(SUM(operator_amount), 0) as operator_sum')
            ->selectRaw('COALESCE(SUM(planned_profit), 0) as planned_sum')
            ->selectRaw('COALESCE(SUM(fact_profit), 0) as fact_sum')
            ->first();

        $money = static fn (float $value): string => number_format($value, 2, ',', ' ').' ₽';

        return $schema->components([
            Section::make('Сводка')
                ->schema([
                    Text::make('Заказов: '.number_format((int) ($totals->orders_count ?? 0), 0, ',', ' '))
                        ->size(TextSize::Small)
                        ->color('gray'),
                    Text::make('От туристов: '.$money((float) ($totals->tourist_sum ?? 0)))
                        ->size(TextSize::Small)
                        ->color('success'),
                    Text::make('К туроператору: '.$money((float) ($totals->operator_sum ?? 0)))
                        ->size(TextSize::Small)
                        ->color('danger'),
                    Text::make('План. прибыль: '.$money((float) ($totals->planned_sum ?? 0)))
                        ->size(TextSize::Small)
                        ->color('gray'),
                    Text::make('Реал. прибыль: '.$money((float) ($totals->fact_sum ?? 0)))
                        ->size(TextSize::Small)
                        ->color(((float) ($totals->fact_sum ?? 0)) >= 0 ? 'success' : 'danger'),
                ])
                ->columns([
                    'default' => 1,
                    'md' => 3,
                    'xl' => 5,
                ]),
            ...parent::content($schema)->getComponents(),
        ]);
    }
}
