<?php

namespace App\Filament\Resources\NotificationDispatchResource\Pages;

use App\Filament\Resources\NotificationDispatchResource;
use App\Models\NotificationDispatch;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ManageNotificationDispatches extends ManageRecords
{
    protected static string $resource = NotificationDispatchResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Все'),
            'delivered' => Tab::make('Доставленные')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', NotificationDispatch::STATUS_SENT))
                ->badge(fn (): int => NotificationDispatch::query()->where('status', NotificationDispatch::STATUS_SENT)->count()),
            'failed' => Tab::make('Не доставлено')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', NotificationDispatch::STATUS_FAILED))
                ->badge(fn (): int => NotificationDispatch::query()->where('status', NotificationDispatch::STATUS_FAILED)->count()),
            'opened' => Tab::make('Прочитанные')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('opened_at'))
                ->badge(fn (): int => NotificationDispatch::query()->whereNotNull('opened_at')->count()),
            'unsubscribed' => Tab::make('Отписавшиеся')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('unsubscribed_at'))
                ->badge(fn (): int => NotificationDispatch::query()->whereNotNull('unsubscribed_at')->count()),
        ];
    }
}
