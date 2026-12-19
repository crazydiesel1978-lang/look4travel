<?php

namespace App\Filament\Resources\NotificationRuleResource\Pages;

use App\Filament\Resources\NotificationRuleResource;
use App\Models\NotificationRule;
use Filament\Resources\Pages\CreateRecord;

class CreateNotificationRule extends CreateRecord
{
    protected static string $resource = NotificationRuleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['channel'] = 'email';

        if (($data['event_type'] ?? null) === NotificationRule::TYPE_ALL_WITH_EMAIL) {
            $data['offset_days'] = 0;
        }

        return $data;
    }
}
