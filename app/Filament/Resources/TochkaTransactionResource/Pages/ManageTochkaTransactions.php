<?php

namespace App\Filament\Resources\TochkaTransactionResource\Pages;

use App\Filament\Resources\TochkaTransactionResource;
use App\Services\Finance\PaymentTypeClassifier;
use App\Services\Tochka\TochkaException;
use App\Services\Tochka\TochkaStatementSync;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageTochkaTransactions extends ManageRecords
{
    protected static string $resource = TochkaTransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('classify')
                ->label('Проставить типы по словам')
                ->color('gray')
                ->action(function (): void {
                    $updated = app(PaymentTypeClassifier::class)->classifyUntyped();

                    Notification::make()
                        ->title('Готово')
                        ->body("Проставлено типов: {$updated}.")
                        ->success()
                        ->send();
                }),
            Action::make('sync')
                ->label('Загрузить за 30 дней')
                ->action(function (): void {
                    try {
                        $result = app(TochkaStatementSync::class)->sync();
                        Notification::make()
                            ->title('Готово')
                            ->body(sprintf(
                                'Приходов: %d, расходов: %d. Типов по словам: %d.',
                                $result['credits'],
                                $result['debits'],
                                $result['classified'] ?? 0,
                            ))
                            ->success()
                            ->send();
                    } catch (TochkaException $exception) {
                        Notification::make()
                            ->title('Ошибка')
                            ->body($exception->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }
}
