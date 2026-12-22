<?php

namespace App\Console\Commands;

use App\Services\Infoflot\CruiseCatalog;
use App\Services\Infoflot\InfoflotClient;
use App\Services\Infoflot\InfoflotException;
use App\Services\Infoflot\InfoflotSnapshot;
use Illuminate\Console\Command;
use Throwable;

class RefreshInfoflot extends Command
{
    protected $signature = 'infoflot:refresh';

    protected $description = 'Раз в сутки прогревает снимок Infoflot: Китай, Нил, без визы и русские группы';

    public function handle(CruiseCatalog $catalog, InfoflotClient $client, InfoflotSnapshot $snapshot): int
    {
        $this->info('Прогрев кеша Infoflot…');
        ini_set('memory_limit', '384M');
        set_time_limit(0);

        if (! $client->configured()) {
            $snapshot->persist(['seconds' => 0], 'Ключ Infoflot не задан.');
            $this->error('Ключ Infoflot не задан.');

            return self::FAILURE;
        }

        try {
            $result = $catalog->warm();
        } catch (InfoflotException|Throwable $exception) {
            $snapshot->persist(['seconds' => 0], $exception->getMessage());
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
            $snapshot->persist($result, 'Витрина Infoflot пустая после прогрева.');
            $this->error($line.' (витрина пустая, прошлый снимок сохранён)');

            return self::FAILURE;
        }

        $snapshot->persist($result);
        $this->info($line);

        return self::SUCCESS;
    }
}
