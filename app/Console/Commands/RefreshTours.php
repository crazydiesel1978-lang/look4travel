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
        $tours = Tour::query()->whereNotNull('source_url')->get();
        if ($tours->isEmpty()) {
            $this->info('Туров со ссылкой источника нет.');

            return self::SUCCESS;
        }

        foreach ($tours as $tour) {
            try {
                $importer->import($tour->source_url, $tour);
                $fresh = $tour->fresh();
                $this->info($fresh->title.': '.$fresh->days()->count().' дней, '.$fresh->prices()->count().' цен.');
            } catch (TourParseException $exception) {
                $this->error($tour->title.': '.$exception->getMessage());
            }
        }

        return self::SUCCESS;
    }
}
