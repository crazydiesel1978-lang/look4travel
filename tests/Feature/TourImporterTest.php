<?php

namespace Tests\Feature;

use App\Models\Attraction;
use App\Models\Tour;
use App\Services\Tours\TourImporter;
use App\Services\Tours\TourParseException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TourImporterTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_stores_the_tour_and_the_sight_directory(): void
    {
        Storage::fake('public');

        $tourHtml = file_get_contents(dirname(__DIR__).'/Fixtures/chinatravel-tour.html');
        $sightHtml = <<<'HTML'
        <h1 class="headline">Великая Китайская стена</h1>
        <div class="ct-ckeditor-content">
          <p>Великая Китайская стена тянется через северный Китай и каждый год принимает миллионы путешественников со всего мира.</p>
          <p><img src="/media/uploads/2026/10/02/wall.png" alt=""></p>
        </div>
        HTML;

        $hotelHtml = <<<'HTML'
        <h1>Отель Yu Yang Hotel — Пекин, Китай</h1>
        <div class="ott-hotel-stars">★★★★</div>
        <div class="ott-commercial-summary__item ott-commercial-summary__item--rating">
          <span>Рейтинг гостей</span><strong class="ott-commercial-summary__value">7,5</strong><span>из 10</span>
        </div>
        <div class="ott-location-card">Пекин 18 Xinyuanxili Middle Street Координаты: 39,9, 116,4 Открыть на карте</div>
        <article class="ott-amenity-group"><h3>Еда и напитки</h3><ul><li>Бар</li><li>Ресторан</li></ul></article>
        HTML;

        $canvas = imagecreatetruecolor(640, 400);
        ob_start();
        imagepng($canvas);
        $png = (string) ob_get_clean();

        Http::fake(function ($request) use ($tourHtml, $sightHtml, $hotelHtml, $png) {
            $url = $request->url();
            if (str_contains($url, '/media/')) {
                return Http::response($png, 200, ['Content-Type' => 'image/png']);
            }
            if (str_contains($url, '/sights/')) {
                return Http::response($sightHtml, 200);
            }
            if (str_contains($url, '/hotels/')) {
                return Http::response($hotelHtml, 200);
            }

            return Http::response($tourHtml, 200);
        });

        $tour = app(TourImporter::class)->import('https://www.chinatravel.ru/tours/dve-stolicy-pekin-shanhaj8-8-7/');

        $this->assertSame('Две Столицы', $tour->title);
        $this->assertSame(1, $tour->days()->count());
        $this->assertSame(1, $tour->prices()->count());
        $this->assertSame('2026-12-17', $tour->prices()->first()->depart_on->toDateString());
        $this->assertSame(3, Attraction::query()->count());

        $hotel = Attraction::query()->where('type', 'hotel')->first();
        $this->assertSame('Yu Yang Hotel', $hotel?->name);
        $this->assertSame('Пекин', $hotel->city);
        $this->assertStringContainsString('Отель 4★, рейтинг гостей 7,5 из 10.', (string) $hotel->description);
        $this->assertStringContainsString('Адрес: Пекин 18 Xinyuanxili Middle Street.', (string) $hotel->description);
        $this->assertStringContainsString('Еда и напитки: Бар, Ресторан.', (string) $hotel->description);

        $this->assertSame(
            ['Великая Китайская Стена', 'Храм Неба', 'Yu Yang Hotel Beijing'],
            $tour->days()->first()->links()->pluck('label')->all(),
        );

        $wall = Attraction::query()->where('name', 'Великая Китайская стена')->first();

        $this->get(route('tours.show', $tour))
            ->assertOk()
            ->assertSee('class="inline-link inline-link-hotel" type="button" data-sight="'.$hotel->id.'"', false)
            ->assertSee('<template id="sight-'.$hotel->id.'">', false)
            ->assertSee('data-gallery', false)
            ->assertSee($wall->photoUrls()[0], false);

        $this->assertNotNull($wall);
        $this->assertSame('Пекин', $wall->city);
        $this->assertStringContainsString('миллионы путешественников', (string) $wall->description);
        $this->assertTrue($tour->days()->first()->attractions->contains($wall));
        $this->assertCount(1, $wall->photos);
        Storage::disk('public')->assertExists($wall->photos[0]);
        $this->assertNotNull($wall->photos_checked_at);

        $wall->update(['description' => 'Своё описание стены']);
        app(TourImporter::class)->import($tour->source_url, $tour->fresh());

        $this->assertSame('Своё описание стены', $wall->fresh()->description);
        $this->assertSame(1, Tour::query()->count());
    }

    public function test_it_rejects_an_internal_address(): void
    {
        $this->expectException(TourParseException::class);

        app(TourImporter::class)->import('http://127.0.0.1/tours/secret');
    }
    public function test_it_imports_r_express_tour_as_from_price_only(): void
    {
        Storage::fake('public');

        Attraction::query()->create([
            'name' => 'Озеро Баофэн',
            'slug' => 'ozero-baofeng',
            'type' => 'sight',
            'city' => 'Чжанцзяцзе',
            'country' => 'Китай',
            'description' => 'Озеро среди скал.',
            'photos' => ['attractions/baofeng.webp'],
        ]);
        Attraction::query()->create([
            'name' => 'Национальный лесопарк Тяньмэньшань',
            'slug' => 'tianmenshan',
            'type' => 'sight',
            'city' => 'Чжанцзяцзе',
            'country' => 'Китай',
            'description' => 'Горы и стеклянная тропа.',
            'photos' => ['attractions/tianmen.webp'],
        ]);
        Attraction::query()->create([
            'name' => 'Чжанцзяцзе',
            'slug' => 'zhangjiajie-city',
            'type' => 'city',
            'country' => 'Китай',
            'description' => 'Город у гор Аватара.',
        ]);

        $tourHtml = file_get_contents(dirname(__DIR__).'/Fixtures/rexpress-tour.html');
        Http::fake([
            'https://r-express.ru/*' => Http::response($tourHtml, 200),
        ]);

        $tour = app(TourImporter::class)->import(
            'https://r-express.ru/guide/china/tours/avatar-i-gorod-vosmi-izmerenij/',
        );

        $this->assertSame('Аватар и Город восьми измерений', $tour->title);
        $this->assertSame('Китай', $tour->country);
        $this->assertSame(7, $tour->nights);
        $this->assertSame(8, $tour->days()->count());
        $this->assertSame('1 день', $tour->days()->orderBy('sort')->first()->day_label);
        $this->assertSame('Москва – Чунцин', $tour->days()->orderBy('sort')->first()->cities);
        $this->assertStringContainsString('медицинская страховка', (string) $tour->included);
        $this->assertStringContainsString('Fairfield by Marriott', (string) $tour->hotels);

        $this->assertFalse($tour->showsPriceDirectory());
        $this->assertGreaterThan(1, $tour->prices()->count());
        $price = $tour->prices()->orderBy('depart_on')->first();
        $this->assertNotNull($price?->depart_on);
        $this->assertSame(104268, (int) $price?->price_dbl_rub);
        $this->assertSame('от 104 268 ₽', $tour->offer('RUB'));
        $this->assertTrue($tour->prices()->whereDate('depart_on', '2026-11-27')->exists());

        $day3 = $tour->days()->with('attractions')->where('sort', 3)->first();
        $day4 = $tour->days()->with('attractions')->where('sort', 4)->first();
        $this->assertTrue($day3?->attractions->contains('name', 'Озеро Баофэн'));
        $this->assertTrue($day3?->attractions->contains('name', 'Чжанцзяцзе'));
        $this->assertTrue($day4?->attractions->contains('name', 'Национальный лесопарк Тяньмэньшань'));
        $this->assertSame(3, Attraction::query()->count());
    }

    public function test_it_imports_r_express_gallery_hotels_and_notes(): void
    {
        Storage::fake('public');

        $tourHtml = file_get_contents(dirname(__DIR__).'/Fixtures/rexpress-giraffes-tour.html');
        $canvas = imagecreatetruecolor(640, 400);
        imagefilledrectangle($canvas, 0, 0, 639, 399, imagecolorallocate($canvas, 20, 120, 180));
        ob_start();
        imagejpeg($canvas, null, 90);
        $jpeg = (string) ob_get_clean();

        Http::fake(function ($request) use ($tourHtml, $jpeg) {
            $url = $request->url();
            if (str_contains($url, '/imagecache/')) {
                return Http::response($jpeg, 200, ['Content-Type' => 'image/jpeg']);
            }

            return Http::response($tourHtml, 200);
        });

        $tour = app(TourImporter::class)->import(
            'https://r-express.ru/guide/china/tours/sanhajskie-istorii-v-gosti-k-zirafam/',
        );

        $this->assertSame('Шанхайские истории: в гости к жирафам', $tour->title);
        $this->assertSame('Москва – Ханчжоу', $tour->days()->orderBy('sort')->value('cities'));
        $this->assertStringContainsString('Huzhou Giraffe Manor', (string) $tour->hotels);
        $this->assertStringContainsString('Отели могут быть заменены', (string) $tour->hotels);
        $this->assertStringContainsString('жирафов переводят в крытый павильон', (string) $tour->notes);
        $this->assertStringNotContainsString('Развернуть/Свернуть', (string) $tour->notes);
        $this->assertGreaterThanOrEqual(1, $tour->days()->whereNotNull('image_path')->count());
        Storage::disk('public')->assertExists((string) $tour->days()->orderBy('sort')->value('image_path'));

        $this->get(route('tours.show', $tour))
            ->assertOk()
            ->assertSee('Размещение по программе')
            ->assertSee('Huzhou Giraffe Manor')
            ->assertSee('Дополнительно')
            ->assertSee('жирафов переводят в крытый павильон');
    }

    public function test_it_imports_r_express_program_variants_and_all_calendar_dates(): void
    {
        Storage::fake('public');

        $tourHtml = file_get_contents(dirname(__DIR__).'/Fixtures/rexpress-variants-tour.html');
        Http::fake([
            'https://r-express.ru/*' => Http::response($tourHtml, 200),
        ]);

        $tour = app(TourImporter::class)->import(
            'https://r-express.ru/guide/china/tours/pandy-avatar-i-gorod-vosmi-izmerenij/',
        );

        $this->assertSame('Панды, Аватар и Город восьми измерений', $tour->title);
        $this->assertSame(2, $tour->programVariants()->count());
        $this->assertSame(7, $tour->days()->count());
        $this->assertSame(6, $tour->prices()->count());

        $tuesday = $tour->programVariants()->where('weekday', 2)->first();
        $friday = $tour->programVariants()->where('weekday', 5)->first();
        $this->assertNotNull($tuesday);
        $this->assertNotNull($friday);
        $this->assertSame(10, $tuesday->nights);
        $this->assertSame(11, $friday->nights);
        $this->assertSame(3, $tuesday->days()->count());
        $this->assertSame(4, $friday->days()->count());

        $this->assertTrue($tour->prices()->whereDate('depart_on', '2026-12-08')->where('tour_program_variant_id', $tuesday->id)->exists());
        $this->assertTrue($tour->prices()->whereDate('depart_on', '2026-12-11')->where('tour_program_variant_id', $friday->id)->exists());
        $this->assertSame(120000, (int) $tour->prices()->first()->price_dbl_rub);
        $this->assertSame('от 120 000 ₽', $tour->offer('RUB'));

        $this->get(route('tours.show', $tour))
            ->assertOk()
            ->assertSee('Программа тура')
            ->assertSee('вылеты по вторникам', false)
            ->assertSee('вылеты по пятницам', false)
            ->assertSee('Даты заездов')
            ->assertSee('Цена от')
            ->assertSee('120 000 ₽', false)
            ->assertSee('depart-calendar', false)
            ->assertSee('data-depart-date="2026-12-08"', false);
    }

    public function test_it_imports_itm_group_tour_with_catalog_sights(): void
    {
        Storage::fake('public');

        Attraction::query()->create([
            'name' => 'Ханчжоу',
            'slug' => 'hangzhou',
            'type' => 'city',
            'country' => 'Китай',
            'description' => 'Город у озера Сиху.',
            'photos' => ['attractions/hangzhou.webp'],
        ]);
        Attraction::query()->create([
            'name' => 'Озеро Сиху',
            'slug' => 'xihu',
            'type' => 'sight',
            'city' => 'Ханчжоу',
            'country' => 'Китай',
            'description' => 'Западное озеро.',
            'photos' => ['attractions/xihu.webp'],
        ]);
        Attraction::query()->create([
            'name' => 'Шанхай',
            'slug' => 'shanghai',
            'type' => 'city',
            'country' => 'Китай',
            'description' => 'Мегаполис.',
        ]);
        Attraction::query()->create([
            'name' => 'Сад Радости Юйюань',
            'slug' => 'yuyuan',
            'type' => 'sight',
            'city' => 'Шанхай',
            'country' => 'Китай',
            'description' => 'Классический сад.',
            'photos' => ['attractions/yuyuan.webp'],
        ]);

        $tourHtml = file_get_contents(dirname(__DIR__).'/Fixtures/itm-wuzhen-tour.html');
        $canvas = imagecreatetruecolor(640, 400);
        imagefilledrectangle($canvas, 0, 0, 639, 399, imagecolorallocate($canvas, 40, 140, 90));
        ob_start();
        imagejpeg($canvas, null, 90);
        $jpeg = (string) ob_get_clean();

        Http::fake(function ($request) use ($tourHtml, $jpeg) {
            $url = $request->url();
            if (str_contains($url, '/ai/')) {
                return Http::response($jpeg, 200, ['Content-Type' => 'image/jpeg']);
            }

            return Http::response($tourHtml, 200);
        });

        $tour = app(TourImporter::class)->import(
            'https://itmgroup.ru/msk/tours/msk-eastern-china-wuzhen.html',
        );

        $this->assertSame('Восточный Китай с Учжень и Giraffe Manor Park', $tour->title);
        $this->assertSame('Китай', $tour->country);
        $this->assertSame(7, $tour->nights);
        $this->assertFalse($tour->showsPriceDirectory());
        $this->assertSame(8, $tour->days()->count());
        $this->assertGreaterThanOrEqual(40, $tour->prices()->count());
        $this->assertSame('2026-11-22', $tour->prices()->reorder()->orderBy('depart_on')->value('depart_on')?->toDateString());
        $this->assertSame('2027-06-29', $tour->prices()->reorder()->orderByDesc('depart_on')->value('depart_on')?->toDateString());
        $this->assertSame(1484.0, (float) $tour->prices()->value('price_dbl_usd'));
        $this->assertSame(128270, (int) $tour->prices()->value('price_dbl_rub'));
        $this->assertStringContainsString('Huzhou Giraffe Manor', (string) $tour->hotels);
        $this->assertStringContainsString('мед.страховка', (string) $tour->included);
        $this->assertGreaterThanOrEqual(1, $tour->days()->whereNotNull('image_path')->count());

        $day2 = $tour->days()->with('attractions')->where('sort', 2)->first();
        $day6 = $tour->days()->with('attractions')->where('sort', 6)->first();
        $this->assertSame('Ханчжоу', $day2?->cities);
        $this->assertTrue($day2?->attractions->contains('name', 'Ханчжоу'));
        $this->assertTrue($day2?->attractions->contains('name', 'Озеро Сиху'));
        $this->assertTrue($day6?->attractions->contains('name', 'Шанхай'));
        $this->assertTrue($day6?->attractions->contains('name', 'Сад Радости Юйюань'));

        $this->get(route('tours.show', $tour))
            ->assertOk()
            ->assertSee('Размещение по программе')
            ->assertSee('Озеро Сиху')
            ->assertSee('Даты заездов')
            ->assertSee('29.06.2027')
            ->assertSee('Цена от')
            ->assertSee('1 484 $', false);
    }

    public function test_it_keeps_manual_from_prices_on_refresh(): void
    {
        Storage::fake('public');

        $tourHtml = file_get_contents(dirname(__DIR__).'/Fixtures/rexpress-variants-tour.html');
        Http::fake([
            'https://r-express.ru/*' => Http::response($tourHtml, 200),
        ]);

        $tour = app(TourImporter::class)->import(
            'https://r-express.ru/guide/china/tours/pandy-avatar-i-gorod-vosmi-izmerenij/',
        );

        $tour->update([
            'price_from_rub' => 199000,
            'price_from_usd' => 2100,
        ]);

        $tour = app(TourImporter::class)->import($tour->source_url, $tour->fresh());

        $this->assertSame(199000, $tour->price_from_rub);
        $this->assertSame(2100, $tour->price_from_usd);
        $this->assertSame('от 199 000 ₽', $tour->offer('RUB'));
        $this->assertSame('от 2 100 $', $tour->offer('USD'));

        $this->get(route('tours.show', $tour))
            ->assertOk()
            ->assertSee('Цена от')
            ->assertSee('2 100 $', false);
    }

}
