<?php

namespace App\Console\Commands;

use App\Services\Metrika\LivePickersEstimator;
use Illuminate\Console\Command;

class RefreshLivePickers extends Command
{
    protected $signature = 'metrika:refresh-live-pickers';

    protected $description = 'Обновляет кэш «сейчас подбирают туры» из Яндекс.Метрики';

    public function handle(LivePickersEstimator $estimator): int
    {
        $payload = $estimator->refresh();

        $this->info(sprintf(
            'Live pickers: %d (%s)%s',
            $payload['count'],
            $payload['source'],
            $payload['updated_at'] ? ' @ '.$payload['updated_at'] : '',
        ));

        return self::SUCCESS;
    }
}
