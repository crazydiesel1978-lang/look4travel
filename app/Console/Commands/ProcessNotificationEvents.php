<?php

namespace App\Console\Commands;

use App\Services\MagTravel\MagTravelException;
use App\Services\MagTravel\MagTravelOrderSync;
use App\Services\Notifications\NotificationEventRunner;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class ProcessNotificationEvents extends Command
{
    protected $signature = 'notifications:process
        {--date= : Дата триггера d.m.Y (по умолчанию сегодня, Europe/Moscow)}
        {--sync : Перед рассылкой подтянуть заказы Mag вокруг даты}';

    protected $description = 'Обрабатывает события уведомлений (письма клиентам Mag)';

    public function handle(NotificationEventRunner $runner, MagTravelOrderSync $sync): int
    {
        $dateOption = $this->option('date');
        $on = filled($dateOption)
            ? Carbon::createFromFormat('d.m.Y', (string) $dateOption, 'Europe/Moscow')->startOfDay()
            : now('Europe/Moscow')->startOfDay();

        if ($this->option('sync')) {
            try {
                $from = $on->copy()->subDays(45)->format('d.m.Y');
                $to = $on->copy()->addDays(45)->format('d.m.Y');
                $checkIn = $sync->syncCheckInBetween($from, $to);
                $checkOut = $sync->syncCheckOutBetween($from, $to);
                $this->info('Mag sync: check-in '.$checkIn['imported'].', check-out '.$checkOut['imported']);
            } catch (MagTravelException $exception) {
                $this->warn('Mag sync пропущен: '.$exception->getMessage());
            }

            try {
                $names = $sync->enrichCustomerNames();
                $this->info('Имена/отчества: обновлено '.$names['updated'].', без карточки '.$names['missing']);
            } catch (MagTravelException $exception) {
                $this->warn('Обогащение ФИО пропущено: '.$exception->getMessage());
            }
        }

        $stats = $runner->run($on);
        $this->info(sprintf(
            'Уведомления за %s: в очередь %d, ошибок %d, пропущено %d (отправка 1 письмо/мин)',
            $on->format('d.m.Y'),
            $stats['queued'],
            $stats['failed'],
            $stats['skipped'],
        ));

        return self::SUCCESS;
    }
}
