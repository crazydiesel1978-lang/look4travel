<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CruisePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        config([
            'services.infoflot.key' => 'test-key',
            'services.infoflot.live_http' => true,
            'services.infoflot.search_live' => true,
        ]);

        $cruise = [
            'id' => 15,
            'name' => 'CODE',
            'beautifulName' => 'Северная Венеция',
            'routeShort' => 'Ярославль – Санкт-Петербург',
            'route' => 'Ярославль – Кижи – Санкт-Петербург',
            'dateStart' => '2027-05-23 00:00:00',
            'dateEnd' => '2027-05-30 00:00:00',
            'nights' => 7,
            'startCityName' => 'Ярославль',
            'min_price_rur' => 121303,
            'minPriceUsd' => 1400,
            'type' => ['name' => 'Река'],
            'isRussianGroup' => true,
            'ship' => ['id' => 42, 'name' => 'Мстислав Ростропович'],
            'startCity' => 945,
            'startCityName' => 'Шанхай',
            'photos' => [['filename' => 'https://example.com/ship.jpg']],
            'description' => '<p>Тихие стоянки у островов.</p>',
            'include' => 'Питание на борту',
            'timetable' => [[
                'place' => 'Луксор (Египет)',
                'dateArrival' => '2027-05-23 08:00:00',
                'dateDeparture' => '2027-05-23 18:00:00',
                'description' => 'Посещение долины.',
                'excursions' => [[
                    'name' => 'Экскурсия с посещением Долины Царей, колоссов Мемнона и Храма Хатшепсут',
                    'description' => '',
                ]],
            ]],
        ];

        Http::fake([
            'https://restapi.infoflot.com/cities-departures*seaAsOnMainSite*' => Http::response([
                'data' => [
                    ['id' => 273, 'name' => 'Барселона'],
                    ['id' => 945, 'name' => 'Майами'],
                ],
            ]),
            'https://restapi.infoflot.com/cities-departures*riverAsOnMainSite*' => Http::response([
                'data' => [['id' => 95, 'name' => 'Москва']],
            ]),
            'https://restapi.infoflot.com/cities-departures*riverForeignAsOnMainSite*' => Http::response([
                'data' => [['id' => 537, 'name' => 'Луксор']],
            ]),
            'https://restapi.infoflot.com/ships/42*' => Http::response([
                'id' => 42,
                'name' => 'Мстислав Ростропович',
                'typeName' => 'Речной теплоход',
                'operatorBrandName' => 'Инфофлот',
                'descriptionBig' => '<p>Комфортный лайнер для круизов по Волге.</p><p>РАЗМЕЩЕНИЕ</p><p>Уютные каюты на всех палубах.</p><p>ПИТАНИЕ</p><p>Ресторан шведской линии.</p>',
                'techSpecifications' => [
                    'length' => 129.1,
                    'width' => 16.7,
                    'passengers' => 216,
                    'decks' => 4,
                ],
                'photos' => [
                    ['filename' => 'https://example.com/ship-1.jpg', 'description' => 'Салон'],
                    ['filename' => 'https://example.com/ship-2.jpg', 'description' => 'Палуба'],
                ],
                'cabinTypes' => [[
                    'id' => 7,
                    'name' => 'Люкс с балконом',
                    'photos' => [
                        'https://example.com/cabin-1.jpg',
                        'https://example.com/cabin-2.jpg',
                        'https://example.com/cabin-3.jpg',
                    ],
                ]],
            ]),
            'https://restapi.infoflot.com/ships*' => Http::response([
                'data' => [
                    [
                        'id' => 1087,
                        'name' => 'Adora Flora City',
                        'type' => 22,
                        'operatorId' => 514,
                        'operatorName' => 'Adora Cruises',
                        'operatorBrandName' => 'Adora Cruises',
                    ],
                    [
                        'id' => 1089,
                        'name' => 'Adora Magic City',
                        'type' => 22,
                        'operatorId' => 514,
                        'operatorName' => 'Adora Cruises',
                        'operatorBrandName' => 'Adora Cruises',
                    ],
                    [
                        'id' => 1090,
                        'name' => 'Adora Mediterranea',
                        'type' => 22,
                        'operatorId' => 514,
                        'operatorName' => 'Adora Cruises',
                        'operatorBrandName' => 'Adora Cruises',
                    ],
                    [
                        'id' => 42,
                        'name' => 'Мстислав Ростропович',
                        'type' => 2,
                        'operatorId' => 64,
                        'operatorName' => 'ВодоходЪ ООО',
                        'operatorBrandName' => '',
                    ],
                    [
                        'id' => 1020,
                        'name' => 'Jaz Al Qassida',
                        'type' => 12,
                        'operatorId' => 486,
                        'operatorName' => 'Речные линии (Jaz Cruises, Al Qassida)',
                        'operatorBrandName' => 'Al Qassida',
                    ],
                ],
                'pagination' => ['pages' => ['total' => 1], 'records' => ['total' => 5]],
            ]),
            'https://restapi.infoflot.com/cruises/15/cabins*' => Http::response([
                'svgScheme' => ['url' => 'https://example.com/scheme.svg'],
                'prices' => [
                    7 => [
                        'type_name' => 'Люкс с балконом',
                        'type_description' => '<p>Просторная каюта с видом на воду.</p>',
                        'prices' => ['main_bottom_currencies' => ['rub' => 185000]],
                        'services' => [
                            ['name' => 'Балкон'],
                            ['name' => 'Мини-бар'],
                        ],
                    ],
                ],
            ]),
            'https://restapi.infoflot.com/cruises/15' => Http::response($cruise),
            'https://restapi.infoflot.com/cruises*' => Http::response([
                'data' => [[
                    ...$cruise,
                    'minPriceRub' => 121303,
                    'prices' => ['old' => 150000],
                ]],
                'pagination' => ['records' => ['total' => 12], 'pages' => ['total' => 1]],
            ]),
        ]);
    }

    public function test_cruise_page_shows_search_banners_and_destinations(): void
    {
        $this->get('/landingcruise')
            ->assertOk()
            ->assertSee('Морские круизы')
            ->assertSee('Речные по России')
            ->assertSee('Речные по миру')
            ->assertSee('Круизы из Китая')
            ->assertSee('Круизы по Нилу')
            ->assertSee('Круизы без визы')
            ->assertSee('Русские группы')
            ->assertDontSee('Из Сочи')
            ->assertDontSee('Круизы MSC')
            ->assertSee('Направление')
            ->assertDontSee('Карибский бассейн')
            ->assertDontSee('Карелия')
            ->assertSee('Порт отправления')
            ->assertSee('Когда')
            ->assertSee('Длительность')
            ->assertSee('Лайнер')
            ->assertSee('Гости')
            ->assertSee('Найти круиз')
            ->assertSee('Быстрый выбор')
            ->assertSee('Мстислав Ростропович')
            ->assertSee('cruise-ship-count', false)
            ->assertSee('Наши менеджеры уже листают картотеки и подбирают туры')
            ->assertSee('cruise-preloader-brand', false)
            ->assertSee('cruise-preloader', false)
            ->assertSee('Нужна помощь с подбором круиза')
            ->assertSee('tv-moduleid-996827', false)
            ->assertSee('Северная Венеция')
            ->assertSee('−19%')
            ->assertSee('is-ru', false)
            ->assertSee('Популярные')
            ->assertSee('Ярославль — Санкт-Петербург')
            ->assertSee('Шанхай')
            ->assertSee('от 121 303 ₽', false)
            ->assertSee('cruise-list is-four', false)
            ->assertSee('Все круизы')
            ->assertDontSee('cruise-dest', false);
    }

    public function test_out_of_scope_search_does_not_leave_showcase(): void
    {
        $this->get('/landingcruise?type=sea&destination=region-2')
            ->assertOk()
            ->assertSee('Популярные')
            ->assertDontSee('Найдено');

        Http::assertNotSent(function ($request): bool {
            return ($request['regions'] ?? null) === '2';
        });
    }

    public function test_nile_search_stays_in_scope(): void
    {
        $this->get('/landingcruise?type=river&river=96')
            ->assertOk()
            ->assertSee('Найдено')
            ->assertSee('Круизы по Нилу')
            ->assertDontSee('Карелия')
            ->assertDontSee('Карибский бассейн');
    }

    public function test_china_quick_link_searches_china_cruises(): void
    {
        $this->get('/landingcruise?type=sea&country=90')
            ->assertOk()
            ->assertSee('Найдено')
            ->assertSee('Круизы из Китая');

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), '/cruises')
                && ($request['type'] ?? null) === 'sea'
                && (string) ($request['startCountry'] ?? '') === '90';
        });
    }

    public function test_visa_free_quick_link_searches_visa_free_cruises(): void
    {
        $this->get('/landingcruise?visa=1')
            ->assertOk()
            ->assertSee('Найдено')
            ->assertSee('Круизы без визы');

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), '/cruises')
                && (string) ($request['noVisa'] ?? '') === '1'
                && empty($request['type'])
                && (string) ($request['limit'] ?? '') === '12';
        });
    }

    public function test_russian_group_quick_link_searches_russian_groups(): void
    {
        $this->get('/landingcruise?group=1')
            ->assertOk()
            ->assertSee('Найдено')
            ->assertSee('Русские группы');

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), '/cruises')
                && (string) ($request['isRussianGroup'] ?? '') === '1'
                && empty($request['type'])
                && (string) ($request['limit'] ?? '') === '12';
        });
    }

    public function test_sea_tab_searches_sea_cruises(): void
    {
        $this->get('/landingcruise?type=sea')
            ->assertOk()
            ->assertSee('Найдено')
            ->assertSee('Морские круизы');

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), '/cruises')
                && ($request['type'] ?? null) === 'sea'
                && (string) ($request['limit'] ?? '') === '12';
        });
    }

    public function test_russian_river_tab_searches_russian_rivers(): void
    {
        $this->get('/landingcruise?type=river')
            ->assertOk()
            ->assertSee('Найдено')
            ->assertSee('Речные по России');

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), '/cruises')
                && ($request['type'] ?? null) === 'riverAsOnMainSite'
                && (string) ($request['limit'] ?? '') === '12';
        });
    }

    public function test_world_river_tab_searches_foreign_rivers(): void
    {
        $this->get('/landingcruise?type=riverForeign')
            ->assertOk()
            ->assertSee('Найдено')
            ->assertSee('Речные по миру');

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), '/cruises')
                && ($request['type'] ?? null) === 'riverForeignAsOnMainSite'
                && (string) ($request['limit'] ?? '') === '12';
        });
    }

    public function test_promo_section_lists_cached_offers_and_filters_cruises(): void
    {
        \Illuminate\Support\Facades\Cache::put('infoflot.promos.v1', [
            ['ids' => '10,11', 'title' => 'Акция «Черная пятница»', 'text' => 'Скидка на выбранные даты.', 'count' => 4],
            ['ids' => '12', 'title' => 'Круизы в рассрочку', 'text' => 'Оплата частями.', 'count' => 2],
            ['ids' => '13', 'title' => 'Дети бесплатно', 'text' => 'Ребёнок едет бесплатно.', 'count' => 3],
            ['ids' => '14', 'title' => 'Акция «Лишняя»', 'text' => 'Не показываем в превью.', 'count' => 1],
        ], 600);

        $this->get('/landingcruise')
            ->assertOk()
            ->assertSee('Акции')
            ->assertSee('Акция «Черная пятница»')
            ->assertSee('Круизы в рассрочку')
            ->assertSee('Дети бесплатно')
            ->assertSee('Смотреть все акции')
            ->assertSee('Подробнее')
            ->assertSee('data-promo-dialog', false)
            ->assertDontSee('Акция «Лишняя»')
            ->assertSee('4 круиза');

        $this->get('/landingcruise/akcii')
            ->assertOk()
            ->assertSee('Акция «Лишняя»')
            ->assertSee('Акция «Черная пятница»');

        $this->get('/landingcruise?promo=10,11')
            ->assertOk()
            ->assertSee('Популярные')
            ->assertDontSee('Найдено');

        Http::assertNotSent(function ($request): bool {
            return ($request['suggestions'] ?? null) === '10,11';
        });
    }

    public function test_cruise_search_lists_matches(): void
    {
        $this->get('/landingcruise?type=sea&city=945')
            ->assertOk()
            ->assertSee('Найдено')
            ->assertSee('Ярославль — Санкт-Петербург')
            ->assertSee('Морские круизы');
    }

    public function test_cruise_search_filters_by_selected_ships(): void
    {
        $this->get('/landingcruise?type=sea&ship[]=42')
            ->assertOk()
            ->assertSee('Найдено')
            ->assertSee('Мстислав Ростропович');

        Http::assertSent(function ($request): bool {
            if (! str_contains($request->url(), '/cruises')) {
                return false;
            }

            return ($request['ship'] ?? null) === '42';
        });
    }

    public function test_cruise_page_shows_one_cruise(): void
    {
        $this->get('/landingcruise/15')
            ->assertOk()
            ->assertSee('Северная Венеция')
            ->assertSee('Мстислав Ростропович')
            ->assertSee('Питание на борту')
            ->assertSee('Ярославль – Кижи – Санкт-Петербург')
            ->assertSee('cruise-day', false)
            ->assertSee('Экскурсия с посещением Долины Царей, колоссов Мемнона и Храма Хатшепсут', false)
            ->assertSee('scheme-modal', false)
            ->assertSee('https://example.com/scheme.svg', false)
            ->assertSee('Люкс с балконом')
            ->assertSee('cabin-modal', false)
            ->assertSee('https://example.com/cabin-1.jpg', false)
            ->assertSee('https://example.com/cabin-2.jpg', false)
            ->assertSee('https://example.com/cabin-3.jpg', false)
            ->assertSee('от 185 000 ₽', false)
            ->assertSee('Комфортный лайнер для круизов по Волге.')
            ->assertSee('cruise-ship-section', false)
            ->assertSee('РАЗМЕЩЕНИЕ')
            ->assertSee('Уютные каюты на всех палубах.')
            ->assertSee('ПИТАНИЕ')
            ->assertSee('Ресторан шведской линии.')
            ->assertSee('Речной теплоход')
            ->assertSee('129,1 м', false)
            ->assertSee('https://example.com/ship-1.jpg', false)
            ->assertSee('https://example.com/ship-2.jpg', false)
            ->assertSee('ship-photo-modal', false);
    }

    public function test_admin_integration_page_is_available(): void
    {
        $this->actingAs(User::query()->first());

        $this->get('/admin/integrations')
            ->assertOk()
            ->assertSee('Infoflot');
    }
}
