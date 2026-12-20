<?php

namespace Tests\Feature;

use App\Models\Tour;
use App\Models\TourPrice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        config([
            'services.infoflot.key' => 'test-key',
            'services.infoflot.url' => 'https://restapi.infoflot.com',
        ]);
        Cache::forget('infoflot.home.nearest.v5');
        Http::fake([
            'https://restapi.infoflot.com/*' => Http::response(['data' => []], 200),
        ]);
    }

    public function test_home_shows_banner_menu_and_tourvisor(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Ищем туры');
        $response->assertSee('Туры по всему миру');
        $response->assertSee('Туры по России');
        $response->assertSee('Круизы');
        $response->assertSee('Авиабилеты');
        $response->assertSee('Отели');
        $response->assertSee('Акции');
        $response->assertSee('Отзывы');
        $response->assertSee('+7 916 551 83 49');
        $response->assertSee('order@look4travel.ru');
        $response->assertSee('Подписаться на канал');
        $response->assertSee('https://vk.ru/look4travel', false);
        $response->assertSee('https://t.me/look4travel', false);
        $response->assertSee('https://max.ru/id9723099365_biz', false);
        $response->assertSee('tv-moduleid-9978619', false);
        $response->assertSee('tv-moduleid-996827', false);
        $response->assertSee('Нужна помощь с подбором тура');
        $response->assertSee('tourvisor.ru/module/init.js', false);
        $response->assertSee('mag-ai.ru/widget/tourqual.js', false);
        $response->assertSee('de75df30394c462c89d86aa555c40b61', false);
        $response->assertSee("min-width: 900px", false);
        $response->assertSee('Куда');
        $response->assertSee('Вьетнам');
        $response->assertSee('Вау вау фо бо');
        $response->assertSee('Мальдивы');
        $response->assertSee('Уединение и релакс');
        $response->assertSee('Таиланд');
        $response->assertSee('Пляжи и экзотика');
        $response->assertSee('Китай');
        $response->assertSee('Отдых и экскурсионные туры');
        $response->assertSee('Египет');
        $response->assertSee('Бухты без ветра');
        $response->assertSee('Занзибар');
        $response->assertSee('Пряности и бирюза');
        $response->assertSee('Бали');
        $response->assertSee('Храмы и океан');
        $response->assertSee('Шри-Ланка');
        $response->assertSee('Чай и океан');
        $response->assertSee('Сейшелы');
        $response->assertSee('Гранит и лагуны');
        $response->assertSee('Маврикий');
        $response->assertSee('Лагуны и вулканы');
        $response->assertSee('Катар');
        $response->assertSee('Доха и дюны');
        $response->assertSee('Турция');
        $response->assertSee('All inclusive без долгой дороги');
        $response->assertSee('/vietnam', false);
        $response->assertSee('/maldives', false);
        $response->assertSee('/thailand', false);
        $response->assertSee('/kitaj', false);
        $response->assertSee('/egypt', false);
        $response->assertSee('/tanzania', false);
        $response->assertSee('/indonesia', false);
        $response->assertSee('/sri-lanka', false);
        $response->assertSee('/seychelles', false);
        $response->assertSee('/mauritius', false);
        $response->assertSee('/qatar', false);
        $response->assertSee('/turkey', false);
        $response->assertSee('/images/destinations/vietnam.jpg?v=2', false);
        $response->assertSee('Подбираем туры онлайн', false);
        $response->assertSee('Мы используем файлы cookie');
        $response->assertSee('152-ФЗ', false);
        $response->assertSee('look4travel-cookie-consent', false);
    }

    public function test_home_shows_nearest_quick_link_cruises(): void
    {
        $card = [
            'id' => 101,
            'title' => 'Шанхай и острова',
            'route' => 'Шанхай – о. Чеджу',
            'routeTitle' => 'Шанхай — о. Чеджу',
            'routeNote' => '',
            'ship' => 'MSC Bellissima',
            'city' => null,
            'nights' => 7,
            'nightsLabel' => '7 ночей',
            'when' => '10 марта',
            'start' => '10.03.2027',
            'end' => '17.03.2027',
            'soon' => false,
            'visaFree' => false,
            'price' => 89000,
            'oldPrice' => null,
            'discount' => null,
            'priceUsd' => 980,
            'photo' => 'https://example.com/china-cruise.jpg',
            'type' => 'Море',
        ];
        $nile = ['id' => 202, 'title' => 'Луксор и Асуан', 'routeTitle' => 'Луксор — Асуан', 'ship' => 'Nile Legend'] + $card;
        $nile['route'] = 'Луксор – Асуан';
        $nile['price'] = 112000;
        $nile['photo'] = 'https://example.com/nile-cruise.jpg';
        $nile['type'] = 'Река';
        $visa = ['id' => 303, 'title' => 'Стамбул без визы', 'routeTitle' => 'Стамбул — Кушадасы', 'ship' => 'Costa Venezia'] + $card;
        $visa['route'] = 'Стамбул – Кушадасы';
        $visa['price'] = 76000;
        $visa['photo'] = 'https://example.com/visa-cruise.jpg';
        $group = ['id' => 404, 'title' => 'Волга русской группой', 'routeTitle' => 'Москва — Углич', 'ship' => 'Мстислав Ростропович'] + $card;
        $group['route'] = 'Москва – Углич';
        $group['price'] = 64000;
        $group['photo'] = 'https://example.com/group-cruise.jpg';
        $group['type'] = 'Река';

        $this->mock(\App\Services\Infoflot\CruiseCatalog::class, function ($mock) use ($card, $nile, $visa, $group) {
            $mock->shouldReceive('homeNearest')->once()->andReturn([
                'china' => [$card, $card, $card, $card],
                'nile' => [$nile, $nile, $nile, $nile],
                'visaFree' => [$visa, $visa, $visa, $visa],
                'russianGroup' => [$group, $group, $group, $group],
            ]);
        });

        $this->get('/')
            ->assertOk()
            ->assertSee('Ближайшие')
            ->assertSee('Круизы из Китая')
            ->assertSee('Круизы по Нилу')
            ->assertSee('Круизы без визы')
            ->assertSee('Русские группы')
            ->assertSee('Шанхай — о. Чеджу')
            ->assertSee('Луксор — Асуан')
            ->assertSee('Стамбул — Кушадасы')
            ->assertSee('Москва — Углич')
            ->assertSee('MSC Bellissima')
            ->assertSee('Nile Legend')
            ->assertSee('Costa Venezia')
            ->assertSee('Мстислав Ростропович')
            ->assertSee('Ближайшие', false)
            ->assertSee('события', false)
            ->assertSee('Все концерты и шоу')
            ->assertSee('/koncerty-i-shou/', false);
    }

    public function test_home_shows_four_nearest_concerts_under_cruises(): void
    {
        $nearest = \App\Support\ConcertCatalog::nearest(4);
        $this->assertNotEmpty($nearest);
        $this->assertLessThanOrEqual(4, count($nearest));

        $response = $this->get('/');
        $response->assertOk()->assertSee('Ближайшие', false)->assertSee('события', false);

        foreach ($nearest as $event) {
            $response->assertSee($event['title'], false);
            $response->assertSee(route('concerts.show', $event['slug'], false), false);
        }

        $html = $response->getContent();
        $concertsPos = strpos($html, 'home-concerts');
        $this->assertNotFalse($concertsPos);
        $cruisesPos = strpos($html, 'home-cruises');
        if ($cruisesPos !== false) {
            $this->assertGreaterThan($cruisesPos, $concertsPos);
        }
    }

    public function test_popular_tour_card_links_to_the_tour_page(): void
    {
        $expensive = Tour::query()->create([
            'source_url' => 'https://www.chinatravel.ru/tours/expensive/',
            'title' => 'Дорогой популярный',
            'slug' => 'dorogoj-populyarnyj',
            'country' => 'Китай',
            'route' => 'Пекин',
            'nights' => 7,
            'is_popular' => true,
            'show_in_banner' => false,
        ]);
        TourPrice::query()->create([
            'tour_id' => $expensive->id,
            'sort' => 1,
            'depart_on' => '2026-12-20',
            'nights' => 7,
            'price_dbl_rub' => 350000,
        ]);

        $tour = Tour::query()->create([
            'source_url' => 'https://www.chinatravel.ru/tours/dve-stolicy-pekin-shanhaj8-8-7/',
            'title' => 'Две Столицы',
            'slug' => 'dve-stolicy',
            'country' => 'Китай',
            'route' => 'Пекин - Шанхай',
            'nights' => 7,
            'included' => 'авиаперелет и отель',
            'is_popular' => true,
            'show_in_banner' => false,
        ]);
        TourPrice::query()->create([
            'tour_id' => $tour->id,
            'sort' => 1,
            'depart_on' => '2026-12-17',
            'nights' => 7,
            'room' => 'Standard Room',
            'price_dbl_rub' => 198146,
        ]);
        Tour::query()->create([
            'source_url' => 'https://example.com/hidden-tour',
            'title' => 'Скрытый тур',
            'slug' => 'skrytyj-tur',
            'is_popular' => false,
        ]);

        $home = $this->get('/')
            ->assertOk()
            ->assertSee('Популярные')
            ->assertSee('Две Столицы')
            ->assertSee('Пекин - Шанхай')
            ->assertSee('от 198 146 ₽', false)
            ->assertDontSee('Скрытый тур')
            ->assertDontSee('hero-copy-tour', false);

        $cheapPos = strpos($home->getContent(), 'Две Столицы');
        $expensivePos = strpos($home->getContent(), 'Дорогой популярный');
        $this->assertNotFalse($cheapPos);
        $this->assertNotFalse($expensivePos);
        $this->assertLessThan($expensivePos, $cheapPos);

        $this->get('/tours/dve-stolicy')
            ->assertOk()
            ->assertSee('Даты и цены')
            ->assertSee('17.12.2026')
            ->assertSee('авиаперелет и отель');
    }

    public function test_tour_appears_in_hero_banner_only_when_enabled(): void
    {
        $bannerTour = Tour::query()->create([
            'source_url' => 'https://itmgroup.ru/msk/tours/msk-eastern-china-wuzhen.html',
            'title' => 'Восточный Китай с Учжень и Giraffe Manor Park',
            'slug' => 'vostochnyj-kitaj-banner',
            'country' => 'Китай',
            'route' => 'Ханчжоу - Хучжоу - Учжэнь - Шанхай',
            'nights' => 7,
            'show_in_banner' => true,
            'is_popular' => false,
        ]);
        TourPrice::query()->create([
            'tour_id' => $bannerTour->id,
            'sort' => 1,
            'depart_on' => '2026-11-29',
            'nights' => 7,
            'price_dbl_rub' => 127970,
        ]);

        $other = Tour::query()->create([
            'source_url' => 'https://example.com/other-tour',
            'title' => 'Другой тур без баннера',
            'slug' => 'drugoj-tur-bez-bannera',
            'country' => 'Китай',
            'route' => 'Пекин - Шанхай',
            'show_in_banner' => false,
            'is_popular' => false,
        ]);
        TourPrice::query()->create([
            'tour_id' => $other->id,
            'sort' => 1,
            'depart_on' => '2026-12-01',
            'nights' => 7,
            'price_dbl_rub' => 150000,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('hero-copy-tour', false)
            ->assertSee('Восточный Китай с Учжень и Giraffe Manor Park')
            ->assertSee('Ханчжоу — Хучжоу — Учжэнь — Шанхай')
            ->assertSee('заезд 29.11.2026')
            ->assertDontSee('Другой тур без баннера');
    }

    public function test_header_channel_button_has_mobile_label(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('header-tg-full', false)
            ->assertSee('header-tg-short', false)
            ->assertSee('Подписаться на канал')
            ->assertSee('>Канал<', false);
    }

    public function test_menu_page_is_published_from_admin_content(): void
    {
        $this->get('/about')
            ->assertOk()
            ->assertSee('О нас')
            ->assertSee('20 марта 2020')
            ->assertSee('ООО «ЛУКФОР»')
            ->assertSee('РТА 0000816')
            ->assertSee('Морские и речные круизы')
            ->assertSee('t.me/look4travel', false);
        $this->get('/russian')
            ->assertOk()
            ->assertSee('Туры по России')
            ->assertSee('Россия рядом')
            ->assertSee('Поиск туров по России')
            ->assertSee('/images/russian/hero.jpg', false)
            ->assertSee('stells.info/assets/js/partner.fire.js', false)
            ->assertSee('s-partnership', false)
            ->assertSee('jpUBaiuSknMtZ%2ByhI5D3MXwz2xzyVkzyh7jeIYCcUlo%3D', false)
            ->assertSee('Нужна помощь с подбором тура')
            ->assertSee('tv-moduleid-996827', false)
            ->assertSee('tourvisor.ru/module/init.js', false);
        $this->get('/avia')
            ->assertOk()
            ->assertSee('Авиабилеты')
            ->assertSee('Летите туда')
            ->assertSee('ak-app-1636', false)
            ->assertSee('widgets.aviakassa.com/partner.js', false)
            ->assertSee('Поиск дешёвых авиабилетов');
        $this->get('/hotels')
            ->assertOk()
            ->assertSee('Отели')
            ->assertSee('Ночь там')
            ->assertSee('Поиск отелей')
            ->assertSee('/images/hotels/hero.jpg', false)
            ->assertSee('tv-moduleid-9978731', false)
            ->assertSee('tv-moduleid-996827', false)
            ->assertSee('Нужна помощь с подбором отеля')
            ->assertSee('tourvisor.ru/module/init.js', false);
        $this->get('/vietnam')
            ->assertOk()
            ->assertSee('Вьетнам')
            ->assertSee('Вау вау фо бо')
            ->assertSee('/images/destinations/vietnam.jpg', false)
            ->assertSee('Фукуок')
            ->assertSee('Рекомендованные отели')
            ->assertSee('Дананг')
            ->assertSee('Отели, проверенные лично')
            ->assertSee('Нячанг')
            ->assertSee('Выбор наших менеджеров')
            ->assertSee('/vietnam-phuquoc', false)
            ->assertSee('/vietnam-danang', false)
            ->assertSee('/vietnam-nhatrang', false)
            ->assertSee('Зачем туристу ехать во Вьетнам')
            ->assertSee('Курорты и пляжи Вьетнама')
            ->assertSee('Хойан')
            ->assertSee('/images/destinations/maps/vietnam-phuquoc.jpg', false)
            ->assertSee('vietnam-seo', false);
        $this->get('/vietnam-phuquoc')
            ->assertOk()
            ->assertSee('Фукуок')
            ->assertSee('рекомендованные отели')
            ->assertSee('tv-moduleid-9997303', false)
            ->assertSee('tv-country', false)
            ->assertSee('tourvisor.ru/module/init.js', false);
        $this->get('/vietnam-danang')
            ->assertOk()
            ->assertSee('Дананг')
            ->assertSee('проверенные лично')
            ->assertSee('tv-moduleid-9997304', false)
            ->assertSee('tv-country', false)
            ->assertSee('tourvisor.ru/module/init.js', false);
        $this->get('/vietnam-nhatrang')
            ->assertOk()
            ->assertSee('Нячанг')
            ->assertSee('выбор наших менеджеров')
            ->assertSee('tv-moduleid-9997305', false)
            ->assertSee('tv-country', false)
            ->assertSee('tourvisor.ru/module/init.js', false);
        $this->get('/maldives')
            ->assertOk()
            ->assertSee('Мальдивы')
            ->assertSee('Уединение и релакс')
            ->assertSee('Отели с домашним рифом')
            ->assertSee('Отели для молодежи')
            ->assertSee('Отели класса люкс')
            ->assertSee('/maldives-home-reef', false)
            ->assertSee('/maldives-youth', false)
            ->assertSee('/maldives-luxury', false)
            ->assertSee('/images/destinations/maldives-home-reef.jpg', false)
            ->assertSee('Зачем туристу ехать на Мальдивы')
            ->assertSee('Атоллы и острова Мальдив')
            ->assertSee('Северный Мале-атолл')
            ->assertSee('Южный Мале-атолл')
            ->assertSee('Ари-атолл')
            ->assertSee('Баа-атолл')
            ->assertSee('/images/destinations/maps/maldives-male-north.jpg', false)
            ->assertSee('maldives-seo', false);
        $this->get('/maldives-home-reef')
            ->assertOk()
            ->assertSee('Отели с домашним рифом')
            ->assertSee('tv-moduleid-9997285', false)
            ->assertSee('tv-country', false)
            ->assertSee('tourvisor.ru/module/init.js', false);
        $this->get('/maldives-youth')
            ->assertOk()
            ->assertSee('Отели для молодежи')
            ->assertSee('/images/destinations/maldives-youth.jpg', false);
        $this->get('/maldives-luxury')
            ->assertOk()
            ->assertSee('Отели класса люкс')
            ->assertSee('/images/destinations/maldives-luxury.jpg', false)
            ->assertSee('tv-moduleid-9997287', false)
            ->assertSee('tv-country', false)
            ->assertSee('tourvisor.ru/module/init.js', false);
        $this->get('/thailand')
            ->assertOk()
            ->assertSee('Таиланд')
            ->assertSee('Пляжи и экзотика')
            ->assertSee('Паттайя')
            ->assertSee('Рекомендуемые отели')
            ->assertSee('Инстаграмные отели')
            ->assertSee('Отели со своим пляжем')
            ->assertSee('/thailand-pattaya', false)
            ->assertSee('/thailand-phuket-insta', false)
            ->assertSee('/thailand-phuket-beach', false)
            ->assertSee('Зачем туристу ехать в Таиланд')
            ->assertSee('Курорты и пляжи Таиланда')
            ->assertSee('Самуи')
            ->assertSee('Краби')
            ->assertSee('/images/destinations/maps/thailand-phuket.jpg', false)
            ->assertSee('thailand-seo', false);
        $this->get('/thailand-pattaya')
            ->assertOk()
            ->assertSee('Паттайя')
            ->assertSee('рекомендуемые отели')
            ->assertSee('tv-moduleid-9997306', false)
            ->assertSee('tv-country', false)
            ->assertSee('tourvisor.ru/module/init.js', false);
        $this->get('/thailand-phuket-insta')
            ->assertOk()
            ->assertSee('инстаграмные отели')
            ->assertSee('tv-moduleid-9997307', false)
            ->assertSee('tv-country', false)
            ->assertSee('tourvisor.ru/module/init.js', false);
        $this->get('/thailand-phuket-beach')
            ->assertOk()
            ->assertSee('отели со своим пляжем')
            ->assertSee('tv-moduleid-9997308', false)
            ->assertSee('tv-country', false)
            ->assertSee('tourvisor.ru/module/init.js', false);
        $chinaTour = \App\Models\Tour::query()->create([
            'source_url' => 'https://r-express.ru/guide/china/tours/test-china-page/',
            'title' => 'Тестовый тур по Китаю',
            'slug' => 'testovyj-tur-po-kitayu',
            'country' => 'Китай',
            'route' => 'Пекин – Шанхай',
            'nights' => 7,
        ]);

        $cheap = \App\Models\Tour::query()->create([
            'source_url' => 'https://example.com/china-cheap',
            'title' => 'Дешёвый тур Китай',
            'slug' => 'deshevyj-tur-kitaj',
            'country' => 'Китай',
            'nights' => 12,
        ]);
        \App\Models\TourPrice::query()->create([
            'tour_id' => $cheap->id,
            'sort' => 1,
            'depart_on' => now()->addDays(20)->toDateString(),
            'nights' => 12,
            'price_dbl_usd' => 900,
        ]);
        $pricey = \App\Models\Tour::query()->create([
            'source_url' => 'https://example.com/china-pricey',
            'title' => 'Дорогой тур Китай',
            'slug' => 'dorogoj-tur-kitaj',
            'country' => 'Китай',
            'nights' => 5,
        ]);
        \App\Models\TourPrice::query()->create([
            'tour_id' => $pricey->id,
            'sort' => 1,
            'depart_on' => now()->addDays(25)->toDateString(),
            'nights' => 5,
            'price_dbl_usd' => 2500,
        ]);

        $this->get('/kitaj')
            ->assertOk()
            ->assertSee('Китай')
            ->assertSee('Отдых и экскурсионные туры')
            ->assertSee('Туры по Китаю')
            ->assertSee('Сортировка')
            ->assertSee('Сначала дешевле')
            ->assertSee('Тестовый тур по Китаю')
            ->assertSee(route('tours.show', $chinaTour), false)
            ->assertSee('Зачем туристу ехать в Китай')
            ->assertSee('Курорты и города Китая')
            ->assertSee('Пекин')
            ->assertSee('Шанхай')
            ->assertSee('Хайнань')
            ->assertSee('Чжанцзяцзе')
            ->assertSee('/images/destinations/maps/china-beijing.jpg', false)
            ->assertSee('china-seo', false);

        $priceAsc = $this->get('/kitaj?sort=price_asc')->assertOk();
        $priceAsc->assertSeeInOrder(['Дешёвый тур Китай', 'Дорогой тур Китай']);

        $nightsAsc = $this->get('/kitaj?sort=nights_asc')->assertOk();
        $nightsAsc->assertSeeInOrder(['Дорогой тур Китай', 'Дешёвый тур Китай']);

        $this->get('/china')->assertRedirect('/kitaj');
        $this->get('/egypt')
            ->assertOk()
            ->assertSee('Египет')
            ->assertSee('Бухты без ветра')
            ->assertSee('Отели с бухтами без ветра')
            ->assertSee('Подогреваемый аквапарк')
            ->assertSee('Красивый риф')
            ->assertSee('Для молодежи')
            ->assertSee('Инстаграммные отели')
            ->assertSee('Для взрослых 18+')
            ->assertSee('/egypt-calm-bay', false)
            ->assertSee('/egypt-aquapark', false)
            ->assertSee('/egypt-reef', false)
            ->assertSee('/egypt-youth', false)
            ->assertSee('/egypt-insta', false)
            ->assertSee('/egypt-adults', false)
            ->assertSee('Зачем туристу ехать в Египет')
            ->assertSee('Тёплое море почти весь год')
            ->assertSee('Риф рядом с отелем')
            ->assertSee('Курорты и пляжи Египта')
            ->assertSee('Хургада')
            ->assertSee('Шарм-эль-Шейх')
            ->assertSee('Марса Алам')
            ->assertSee('Эль-Гуна')
            ->assertSee('/images/destinations/maps/hurghada.jpg?v=3', false)
            ->assertSee('/images/destinations/maps/sharm.jpg?v=3', false)
            ->assertSee('/images/destinations/maps/marsa-alam.jpg?v=3', false)
            ->assertSee('/images/destinations/maps/el-gouna.jpg?v=3', false)
            ->assertSee('Карта курорта Хургада')
            ->assertSee('egypt-seo', false);
        $this->get('/tanzania')
            ->assertOk()
            ->assertSee('Занзибар')
            ->assertSee('Зачем туристу ехать на Занзибар')
            ->assertSee('Тёплый Индийский океан')
            ->assertSee('Районы и пляжи Занзибара')
            ->assertSee('Стоун-Таун')
            ->assertSee('Нунгви / Кендва')
            ->assertSee('/images/destinations/maps/zanzibar-stone-town.jpg', false)
            ->assertSee('tanzania-seo', false)
            ->assertSee('Подобрать тур на Занзибар');
        $this->get('/indonesia')
            ->assertOk()
            ->assertSee('Бали')
            ->assertSee('Зачем туристу ехать на Бали')
            ->assertSee('Остров с разным характером')
            ->assertSee('Районы Бали')
            ->assertSee('Убуд')
            ->assertSee('Улувату')
            ->assertSee('/images/destinations/maps/bali-ubud.jpg', false)
            ->assertSee('indonesia-seo', false)
            ->assertSee('Подобрать тур на Бали');
        $this->get('/sri-lanka')
            ->assertOk()
            ->assertSee('Шри-Ланка')
            ->assertSee('Зачем туристу ехать на Шри-Ланку')
            ->assertSee('Пляж и остров в одном')
            ->assertSee('Регионы Шри-Ланки')
            ->assertSee('Юг (Галле / Унаватуна)')
            ->assertSee('Нагорье (Нувара-Элия)')
            ->assertSee('/images/destinations/maps/sri-lanka-galle.jpg', false)
            ->assertSee('sri-lanka-seo', false)
            ->assertSee('Подобрать тур на Шри-Ланку');
        $this->get('/seychelles')
            ->assertOk()
            ->assertSee('Сейшелы')
            ->assertSee('Зачем туристу ехать на Сейшелы')
            ->assertSee('Пляжи как с открытки')
            ->assertSee('Острова Сейшел')
            ->assertSee('Маэ')
            ->assertSee('Праслен')
            ->assertSee('Ла-Диг')
            ->assertSee('/images/destinations/maps/seychelles-mahe.jpg', false)
            ->assertSee('/images/destinations/maps/seychelles-la-digue.jpg', false)
            ->assertSee('seychelles-seo', false)
            ->assertSee('Подобрать тур на Сейшелы');
        $this->get('/mauritius')
            ->assertOk()
            ->assertSee('Маврикий')
            ->assertSee('Зачем туристу ехать на Маврикий')
            ->assertSee('Лагуна вокруг острова')
            ->assertSee('Регионы Маврикия')
            ->assertSee('Север (Grand Baie)')
            ->assertSee('Le Morne')
            ->assertSee('Восток (Belle Mare)')
            ->assertSee('/images/destinations/maps/mauritius-grand-baie.jpg', false)
            ->assertSee('/images/destinations/maps/mauritius-le-morne.jpg', false)
            ->assertSee('mauritius-seo', false)
            ->assertSee('Подобрать тур на Маврикий');
        $this->get('/qatar')
            ->assertOk()
            ->assertSee('Катар')
            ->assertSee('Зачем туристу ехать в Катар')
            ->assertSee('City-break у Персидского залива')
            ->assertSee('Районы и маршруты Катара')
            ->assertSee('Corniche / West Bay')
            ->assertSee('Souq Waqif')
            ->assertSee('Пустыня / Inland Sea')
            ->assertSee('/images/destinations/maps/qatar-corniche.jpg', false)
            ->assertSee('/images/destinations/maps/qatar-inland-sea.jpg', false)
            ->assertSee('qatar-seo', false)
            ->assertSee('Подобрать тур в Катар');
        $this->get('/turkey')
            ->assertOk()
            ->assertSee('Турция')
            ->assertSee('Зачем туристу ехать в Турцию')
            ->assertSee('Близко и понятно')
            ->assertSee('Курорты Турции: что выбрать')
            ->assertSee('Анталья / Лара')
            ->assertSee('Кемер')
            ->assertSee('Белек')
            ->assertSee('Сиде')
            ->assertSee('/images/destinations/maps/turkey-antalya.jpg', false)
            ->assertSee('/images/destinations/maps/turkey-belek.jpg', false)
            ->assertSee('/images/destinations/maps/turkey-kemer.jpg', false)
            ->assertSee('/images/destinations/maps/turkey-side.jpg', false)
            ->assertSee('tv-moduleid-9982831', false)
            ->assertSee('tv-search-form', false)
            ->assertSee('tourvisor.ru/module/init.js', false)
            ->assertSee('/poleznye-ssylki/turkey', false)
            ->assertSee('turkey-seo', false)
            ->assertSee('Подобрать тур в Турцию');
        $this->get('/egypt-calm-bay')
            ->assertOk()
            ->assertSee('бухтами без ветра')
            ->assertSee('tv-moduleid-9997309', false)
            ->assertSee('tv-country', false)
            ->assertSee('tourvisor.ru/module/init.js', false);
        $this->get('/egypt-aquapark')
            ->assertOk()
            ->assertSee('подогреваемым аквапарком')
            ->assertSee('tv-moduleid-9997310', false)
            ->assertSee('tv-country', false)
            ->assertSee('tourvisor.ru/module/init.js', false);
        $this->get('/egypt-reef')
            ->assertOk()
            ->assertSee('красивым рифом')
            ->assertSee('tv-moduleid-9997311', false)
            ->assertSee('tv-country', false)
            ->assertSee('tourvisor.ru/module/init.js', false);
        $this->get('/egypt-youth')
            ->assertOk()
            ->assertSee('для молодежи')
            ->assertSee('tv-moduleid-9997312', false)
            ->assertSee('tv-country', false)
            ->assertSee('tourvisor.ru/module/init.js', false);
        $this->get('/egypt-insta')
            ->assertOk()
            ->assertSee('Инстаграммные')
            ->assertSee('tv-moduleid-9997313', false)
            ->assertSee('tv-country', false)
            ->assertSee('tourvisor.ru/module/init.js', false);
        $this->get('/egypt-adults')
            ->assertOk()
            ->assertSee('18+')
            ->assertSee('tv-moduleid-9997314', false)
            ->assertSee('tv-country', false)
            ->assertSee('tourvisor.ru/module/init.js', false);
        $this->get('/contract-offer')
            ->assertOk()
            ->assertSee('Договор оферты')
            ->assertSee('Предмет договора')
            ->assertSee('Турагент обязуется');
        $this->get('/politika-konfidentsialnosti')
            ->assertOk()
            ->assertSee('Политика конфиденциальности')
            ->assertSee('ООО «Лукфор»')
            ->assertSee('персональных данных')
            ->assertSee('Использование cookie-файлов')
            ->assertSee('id="cookies"', false);
        $this->get('/requisite')
            ->assertOk()
            ->assertSee('Реквизиты')
            ->assertSee('ООО «ЛУКФОР»')
            ->assertSee('9723099365')
            ->assertSee('40702810701500066075')
            ->assertSee('Банк Точка');
        $this->get('/kakoplatit')
            ->assertOk()
            ->assertSee('Как забронировать')
            ->assertSee('Шаг № 1')
            ->assertSee('Онлайн картой')
            ->assertSee('без переплат');
        $this->get('/contakt')
            ->assertOk()
            ->assertSee('Контакты')
            ->assertSee('+7 916 551 83 49')
            ->assertSee('order@look4travel.ru')
            ->assertSee('Маркова Юлия')
            ->assertSee('Марченко Ольга')
            ->assertSee('идеальный отпуск');
        $this->get('/otzyvy')
            ->assertOk()
            ->assertSee('Отзывы')
            ->assertSee('proofwall.ru/w.js', false)
            ->assertSee('proofwall-form', false)
            ->assertSee('3e172f8a-1e90-4946-82e8-e794312a9bde', false)
            ->assertSee('a2e8c5b9-fb90-44cf-90aa-b3dc259859eb', false);
        $this->get('/action')
            ->assertOk()
            ->assertSee('Акции')
            ->assertSee('Брендированные сувениры')
            ->assertSee('Чехол на чемодан')
            ->assertSee('Пляжная сумка')
            ->assertSee('Пляжный сейф')
            ->assertSee('Наши довольные клиенты')
            ->assertSee('Отзывы на видео')
            ->assertSee('/storage/action/photos/', false)
            ->assertSee('/storage/action/videos/', false)
            ->assertSee('data-action-slider', false)
            ->assertSee('data-action-video', false);
        $this->get('/poleznye-ssylki')
            ->assertOk()
            ->assertSee('Полезные')
            ->assertSee('Связь')
            ->assertSee('Оплата картой')
            ->assertSee('Памятка туриста')
            ->assertSee('Въезд в')
            ->assertSee('Китай')
            ->assertSee('dest-banner', false)
            ->assertSee('/svyaz', false)
            ->assertSee('/oplata-kartoy', false)
            ->assertSee('/poleznye-ssylki/pamyatka', false)
            ->assertSee('/poleznye-ssylki/kitaj', false)
            ->assertSee('/poleznye-ssylki/uae', false)
            ->assertSee('/images/svyaz/hero.jpg', false)
            ->assertSee('/images/oplata/hero.jpg', false);
        $this->get('/svyaz')
            ->assertOk()
            ->assertSee('Пока все планируют маршруты')
            ->assertSee('LOOK4')
            ->assertSee('MAY10')
            ->assertSee('250 МБ')
            ->assertDontSee('Двойной старт')
            ->assertSee('esim-btn', false)
            ->assertSee('https://app.justesim.com/?promocode=LOOK4', false)
            ->assertSee('/images/svyaz/hero.jpg', false)
            ->assertSee('/images/svyaz/globe.jpg', false);
        $this->get('/oplata-kartoy')
            ->assertOk()
            ->assertSee('Зарубежная карта')
            ->assertSee('Плати по всему миру')
            ->assertSee('190')
            ->assertSee('СБП')
            ->assertSee('esim-btn', false)
            ->assertSee('https://platipomiru.com/?utm_source=look4travel&amp;utm_medium=cpa', false)
            ->assertSee('/images/oplata/hero.jpg', false)
            ->assertSee('/images/oplata/world.jpg', false);
        $this->get('/missing-page')->assertNotFound();
    }

    public function test_admin_login_is_available(): void
    {
        $this->get('/admin/login')->assertOk();

        $this->actingAs(User::query()->first());

        $this->get('/admin')->assertOk();
        $this->get('/admin/settings')->assertOk();
        $this->get('/admin/menu-items')->assertOk();
        $this->get('/admin/banners')->assertOk();
        $this->get('/admin/pages')->assertOk();
        $this->get('/admin/action-media')->assertOk()->assertSee('Акции');
        $this->get('/admin/tours')->assertOk();
        $this->get('/admin/tours/create')->assertOk();
        $this->get('/admin/attractions')->assertOk();
        $this->get('/admin/mail')->assertOk()->assertSee('Интеграция с почтой');
    }
    public function test_concerts_catalog_and_event_pages(): void
    {
        $home = $this->get('/');
        $home->assertOk()->assertSee('Концерты и шоу');
        $home->assertSee('/koncerty-i-shou', false);

        $this->get('/koncerty-i-shou')
            ->assertOk()
            ->assertSee('Концерты и шоу')
            ->assertSee('Событийный туризм')
            ->assertSee('Концерт Андреа Бочелли в Абу-Даби')
            ->assertSee('rel="canonical"', false)
            ->assertSee('koncerty-i-shou', false)
            ->assertSee('CollectionPage', false)
            ->assertSee('ItemList', false)
            ->assertSee('BreadcrumbList', false)
            ->assertSee('property="og:title"', false);

        $this->get('/koncerty-i-shou/konczert-andrea-bocelli-v-abu-dabi-02-12-2026')
            ->assertOk()
            ->assertSee('Концерт Андреа Бочелли в Абу-Даби')
            ->assertSee('Билеты и цены')
            ->assertSee('Партер')
            ->assertSee('"@type":"Event"', false)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('FAQPage', false)
            ->assertSee('BreadcrumbList', false)
            ->assertSee('2026-12-02', false)
            ->assertSee('property="og:type" content="article"', false);
    }

}
