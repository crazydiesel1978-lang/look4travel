<?php

namespace App\Console\Commands;

use App\Models\Tour;
use App\Services\Tours\TourImporter;
use App\Services\Tours\TourParseException;
use Illuminate\Console\Command;

class RefreshTours extends Command
{
    protected $signature = 'tours:refresh';

    protected $description = 'Обновляет текст программы, даты и цены туров с сайта-источника';

    public function handle(TourImporter $importer): int
    {
        $query = Tour::query()->whereNotNull('source_url')->orderBy('id');
        if (! $query->exists()) {
            $this->info('Туров со ссылкой источника нет.');

            return self::SUCCESS;
        }

        foreach ($query->cursor() as $tour) {
            $fresh = null;
            try {
                $importer->import($tour->source_url, $tour);
                $fresh = $tour->fresh();
                $this->info($fresh->title.': '.$fresh->days()->count().' дней, '.$fresh->prices()->count().' цен.');
            } catch (TourParseException $exception) {
                $this->error($tour->title.': '.$exception->getMessage());
            }

            unset($tour, $fresh);
            gc_collect_cycles();
        }

        return self::SUCCESS;
    }
}
