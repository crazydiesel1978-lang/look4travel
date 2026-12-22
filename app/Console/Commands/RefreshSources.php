<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class RefreshSources extends Command
{
    protected $signature = 'sources:refresh';

    protected $description = 'Ночная проверка сторонних источников: туры, концерты и круизы';

    public function handle(): int
    {
        $this->info('Ночная проверка источников…');
        $failed = false;

        foreach (['tours:refresh', 'concerts:refresh', 'infoflot:refresh'] as $command) {
            $this->info('→ '.$command);
            $code = Artisan::call($command);
            $this->output->write(Artisan::output());
            if ($code !== self::SUCCESS) {
                $failed = true;
            }
            gc_collect_cycles();
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
