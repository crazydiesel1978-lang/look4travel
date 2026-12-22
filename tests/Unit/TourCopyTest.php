<?php

namespace Tests\Unit;

use App\Support\TourCopy;
use PHPUnit\Framework\TestCase;

class TourCopyTest extends TestCase
{
    public function test_it_formats_title_and_route(): void
    {
        $this->assertSame('Гранд Тур: «Китай»', TourCopy::title('Гранд Тур: "Китай"'));
        $this->assertSame(
            'Шанхай — Ханчжоу — Сучжоу — Сиань — Лоян — Пекин',
            TourCopy::route('Шанхай - Ханчжоу - Сучжоу - Сиань - Лоян - Пекин'),
        );
    }

    public function test_it_reads_hotel_table_and_notes(): void
    {
        $copy = TourCopy::hotels(<<<'TXT'
Город |
Категория |
Наименование отеля |
Шанхай (2 ночи) |
4* |
Harbour Plaza Metropolitan или отель аналогичной категории |
В Китае действует своя классификация отелей.
TXT);

        $this->assertCount(1, $copy['rows']);
        $this->assertSame('Шанхай (2 ночи)', $copy['rows'][0]['city']);
        $this->assertSame('4*', $copy['rows'][0]['stars']);
        $this->assertSame('Harbour Plaza Metropolitan или отель аналогичной категории', $copy['rows'][0]['name']);
        $this->assertSame(['В Китае действует своя классификация отелей.'], $copy['notes']);

        $withTrain = TourCopy::hotels(<<<'TXT'
Шанхай (2 ночи) |
4* |
Harbour Plaza Metropolitan или отель аналогичной категории |
на данном маршруте предусмотрена 1 ночь в поезде |
В Китае действует своя классификация отелей.
Отели, представленные в программе, предоставляются для размещения всей группы при наличии мест.
TXT);
        $this->assertCount(1, $withTrain['rows']);
        $this->assertSame('Шанхай (2 ночи)', $withTrain['rows'][0]['city']);
        $this->assertSame([
            'На данном маршруте предусмотрена 1 ночь в поезде.',
            'В Китае действует своя классификация отелей.',
            'Отели, представленные в программе, предоставляются для размещения всей группы при наличии мест.',
        ], $withTrain['notes']);
        $this->assertSame(
            'Железнодорожные билеты Шанхай — Сиань',
            TourCopy::item('железнодорожные билеты Шанхай-Сиань'),
        );
        $this->assertSame(
            ['ВАЖНО! Копия паспорта должна быть чёткой.', 'Документ нужен всем туристам.'],
            TourCopy::sentences('ВАЖНО! Копия паспорта должна быть чёткой. Документ нужен всем туристам.'),
        );
    }

    public function test_it_polishes_day_copy(): void
    {
        $this->assertSame(
            'с вылетом в 16:50 из а/п «Шереметьево»',
            TourCopy::line('с влетом в 16:50 из а/п "Шереметьево"'),
        );
        $this->assertSame(
            'По окончании экскурсионной программы в Сиане — переезд',
            TourCopy::line('По окончании экскурсионной программы с Сучжоу - переезд'),
        );
        $this->assertSame('Обед включён в стоимость тура', TourCopy::item('обед -включен в стоимость утра'));
    }

    public function test_it_fixes_broken_day_phrases(): void
    {
        $this->assertSame(
            'обед включён в стоимость тура',
            TourCopy::line('обед -включен в стоимость утра'),
        );
        $this->assertSame(
            'Заключительный гала-ужин в ресторане',
            TourCopy::line('Заключительныйгала-ужинв ресторане'),
        );
    }
}
