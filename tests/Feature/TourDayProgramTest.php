<?php

namespace Tests\Feature;

use App\Models\Attraction;
use App\Services\Tours\TourImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TourDayProgramTest extends TestCase
{
    use RefreshDatabase;

    public function test_itm_tour_page_shows_short_and_full_day_programs_with_catalog_links(): void
    {
        Storage::fake('public');

        $chongqing = Attraction::query()->create([
            'name' => 'Чунцин',
            'slug' => 'chongqing',
            'type' => 'city',
            'country' => 'Китай',
            'description' => 'Город на слиянии Янцзы и Цзялинцзян.',
        ]);
        $tianmen = Attraction::query()->create([
            'name' => 'Тяньмэньшань',
            'slug' => 'tianmen',
            'type' => 'sight',
            'city' => 'Чжанцзяцзе',
            'country' => 'Китай',
            'description' => 'Национальный парк с Небесными вратами.',
        ]);
        $hangzhouTea = Attraction::query()->create([
            'name' => 'Чайные плантации',
            'slug' => 'hangzhou-tea',
            'type' => 'sight',
            'city' => 'Ханчжоу',
            'country' => 'Китай',
            'description' => 'Плантации Лунцзин под Ханчжоу.',
        ]);

        $tourHtml = file_get_contents(dirname(__DIR__).'/Fixtures/itm-avatar-dual-tour.html');
        $canvas = imagecreatetruecolor(640, 400);
        imagefilledrectangle($canvas, 0, 0, 639, 399, imagecolorallocate($canvas, 40, 140, 90));
        ob_start();
        imagejpeg($canvas, null, 90);
        $jpeg = (string) ob_get_clean();

        Http::fake(function ($request) use ($tourHtml, $jpeg) {
            if (str_contains($request->url(), '/ai/')) {
                return Http::response($jpeg, 200, ['Content-Type' => 'image/jpeg']);
            }

            return Http::response($tourHtml, 200);
        });

        $tour = app(TourImporter::class)->import(
            'https://itmgroup.ru/msk/tours/msk-ot-gor-avatara-do-drevnih-gorodov.html',
        );

        $this->assertSame(2, $tour->programVariants()->count());
        $this->assertSame(23, $tour->days()->count());
        $this->assertTrue($tour->prices()->whereDate('depart_on', '2026-12-01')->exists());
        $this->assertTrue($tour->prices()->whereDate('depart_on', '2026-11-27')->exists());

        $tuesday = $tour->programVariants()->where('weekday', 2)->first();
        $friday = $tour->programVariants()->where('weekday', 5)->first();
        $this->assertNotNull($tuesday);
        $this->assertNotNull($friday);
        $this->assertSame(11, $tuesday->days()->count());
        $this->assertSame(12, $friday->days()->count());
        $this->assertSame('Вылет в Чунцин рейсом Tianjin Airlines', $tuesday->days()->orderBy('sort')->value('summary'));
        $this->assertTrue($tuesday->days()->whereHas('attractions', fn ($query) => $query->whereKey($chongqing->id))->exists());
        $this->assertTrue($friday->days()->whereHas('attractions', fn ($query) => $query->whereKey($tianmen->id))->exists());
        $this->assertFalse($tour->days()->whereHas('attractions', fn ($query) => $query->whereKey($hangzhouTea->id))->exists());

        $this->get(route('tours.show', $tour))
            ->assertOk()
            ->assertSee('Краткая программа')
            ->assertSee('class="tour-short-block"', false)
            ->assertSee('Полная программа')
            ->assertSee('Вылет в Чунцин рейсом Tianjin Airlines')
            ->assertSee('Дополнительная экскурсия по Чунцину')
            ->assertSee('11 дней / 10 ночей')
            ->assertSee('12 дней / 11 ночей')
            ->assertSee('вылеты по вторникам', false)
            ->assertSee('вылеты по пятницам', false)
            ->assertSee('class="inline-link inline-link-city" type="button" data-sight="'.$chongqing->id.'"', false)
            ->assertSee('class="inline-link inline-link-sight" type="button" data-sight="'.$tianmen->id.'"', false)
            ->assertSee('data-toggle-days', false)
            ->assertSee('01.12.2026')
            ->assertSee('27.11.2026');
    }
}
