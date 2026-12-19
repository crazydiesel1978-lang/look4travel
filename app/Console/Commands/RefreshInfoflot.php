<?php

namespace App\Console\Commands;

use App\Services\Infoflot\CruiseCatalog;
use App\Services\Infoflot\InfoflotException;
use Illuminate\Console\Command;
use Throwable;

class RefreshInfoflot extends Command
{
    protected $signature = 'infoflot:refresh';

    protected $description = 'Прогревает кеш Infoflot (главная, каталог и карточки витрины) без нагрузки на HTTP';

    public function handle(CruiseCatalog $catalog): int
    {
        $this->info('Прогрев кеша Infoflot…');

        try {
            $result = $catalog->warm();
        } catch (InfoflotException|Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $line = sprintf(
            'Готово за %ss: home=%s, page=%s, buttons=%d, ship-groups=%d, sitemap-cruises=%d, details=%d, promos=%d.',
            $result['seconds'] ?? '?',
            $result['home'] ? 'ok' : 'empty',
            $result['page'] ? 'ok' : 'empty',
            $result['buttons'],
            $result['ships'],
            $result['cruises'] ?? 0,
            $result['details'] ?? 0,
            $result['promos'] ?? 0,
        );

        if (! $result['home'] || ! $result['page']) {
            $this->warn($line.' (частичный сбой — старый кеш сохранён, где возможно)');
        } else {
            $this->info($line);
        }

        return self::SUCCESS;
    }
}
