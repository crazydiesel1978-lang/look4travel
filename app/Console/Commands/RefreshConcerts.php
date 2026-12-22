<?php

namespace App\Console\Commands;

use App\Services\Concerts\BsiConcertSync;
use App\Services\Concerts\BsiConcertSyncException;
use Illuminate\Console\Command;
use Throwable;

class RefreshConcerts extends Command
{
    protected $signature = 'concerts:refresh {--pages=5 : Сколько страниц каталога BSI обойти}';

    protected $description = 'Обновляет события и цены с bsigroup.ru один раз в сутки';

    public function handle(BsiConcertSync $sync): int
    {
        $this->info('Обновление событий BSI…');

        try {
            $result = $sync->sync(max(1, (int) $this->option('pages')));
            $optimized = $sync->optimizeStoredImages();
        } catch (BsiConcertSyncException|Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Оптимизировано картинок: '.$optimized.'.');
        $this->info(sprintf(
            'Готово: всего %d, обновлено %d, новых %d, убрано дублей/устаревших %d.',
            $result['total'],
            $result['updated'],
            $result['created'],
            $result['removed'],
        ));

        return self::SUCCESS;
    }
}
