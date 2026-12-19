<?php

namespace App\Filament\Resources\ActionMediaResource\Pages;

use App\Filament\Resources\ActionMediaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageActionMedia extends ManageRecords
{
    protected static string $resource = ActionMediaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Добавить фото или видео'),
        ];
    }
}
