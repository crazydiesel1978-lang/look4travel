<?php

namespace App\Filament\Resources\TourResource\Pages;

use App\Filament\Resources\TourResource;
use App\Services\Tours\TourImporter;
use App\Services\Tours\TourParseException;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateTour extends CreateRecord
{
    protected static string $resource = TourResource::class;

    protected static ?string $title = 'Разбор тура по ссылке';

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Разобрать');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Тур разобран';
    }

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(TourImporter::class)->import($data['source_url']);
        } catch (TourParseException $exception) {
            throw ValidationException::withMessages([
                'source_url' => $exception->getMessage(),
            ]);
        }
    }
}
