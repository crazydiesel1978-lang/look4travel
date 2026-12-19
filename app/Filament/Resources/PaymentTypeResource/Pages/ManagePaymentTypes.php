<?php

namespace App\Filament\Resources\PaymentTypeResource\Pages;

use App\Filament\Resources\PaymentTypeResource;
use App\Services\Finance\PaymentTypeClassifier;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManagePaymentTypes extends ManageRecords
{
    protected static string $resource = PaymentTypeResource::class;

    public function getTitle(): string
    {
        return 'Типы платежей и ключевые фразы';
    }

    public function getSubheading(): ?string
    {
        return 'Укажите фразы для каждого типа. Если фраза есть в основании платежа — тип определится сам.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('applyKeywords')
                ->label('Применить фразы к платежам')
                ->color('gray')
                ->action(function (): void {
                    $updated = app(PaymentTypeClassifier::class)->classifyUntyped();

                    Notification::make()
                        ->title('Готово')
                        ->body("Проставлено типов: {$updated}.")
                        ->success()
                        ->send();
                }),
            CreateAction::make()
                ->label('Добавить тип')
                ->modalHeading('Новый тип платежа')
                ->modalSubmitActionLabel('Сохранить и применить')
                ->mutateFormDataUsing(function (array $data): array {
                    $data['keywords'] = PaymentTypeResource::textToKeywords($data['keywords_text'] ?? '');
                    unset($data['keywords_text']);

                    return $data;
                })
                ->after(function (): void {
                    PaymentTypeResource::applyKeywordsToUntypedPayments();
                }),
        ];
    }
}
