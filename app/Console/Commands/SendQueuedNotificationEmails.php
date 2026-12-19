<?php

namespace App\Console\Commands;

use App\Services\Notifications\NotificationEventRunner;
use Illuminate\Console\Command;

class SendQueuedNotificationEmails extends Command
{
    protected $signature = 'notifications:send-queued';

    protected $description = 'Отправляет одно письмо из общей очереди (события и массовые, не чаще 1 в минуту)';

    public function handle(NotificationEventRunner $runner): int
    {
        $stats = $runner->sendNextQueued();

        $this->info(sprintf(
            'Очередь: отправлено %d, ошибок %d, пропущено %d, осталось %d',
            $stats['sent'],
            $stats['failed'],
            $stats['skipped'],
            $stats['remaining'],
        ));

        return self::SUCCESS;
    }
}
