<?php

namespace App\Filament\Resources\TourResource\Pages;

use App\Filament\Resources\TourResource;
use App\Services\Tours\TourImporter;
use App\Services\Tours\TourParseException;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditTour extends EditRecord
{
    protected static string $resource = TourResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $this->getRecord()->loadMissing(['days.attractions']);

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('saveTop')
                ->label('Сохранить')
                ->icon('heroicon-o-check')
                ->color('primary')
                ->action('save')
                ->keyBindings(['mod+s']),
            Action::make('reparse')
                ->label('Разобрать заново')
                ->icon('heroicon-o-arrow-path')
                ->requiresConfirmation()
                ->modalHeading('Разобрать страницу ещё раз')
                ->modalDescription('Программа, цены, даты и списки «включено / не включено» будут заменены данными со страницы. Описания в справочнике, которые уже заполнены, не перезаписываются.')
                ->action(function (): void {
                    $url = (string) ($this->data['source_url'] ?? $this->getRecord()->source_url);

                    try {
                        $this->record = app(TourImporter::class)->import($url, $this->getRecord());
                        $this->fillForm();
                        Notification::make()->success()->title('Тур обновлён по ссылке')->send();
                    } catch (TourParseException $exception) {
                        Notification::make()->danger()->title('Не удалось разобрать ссылку')->body($exception->getMessage())->send();
                    }
                }),
            DeleteAction::make(),
        ];
    }
}
