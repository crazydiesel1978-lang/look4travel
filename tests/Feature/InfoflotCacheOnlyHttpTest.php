<?php

namespace Tests\Feature;

use App\Services\Infoflot\CruiseCatalog;
use App\Services\Infoflot\InfoflotException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InfoflotCacheOnlyHttpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        config([
            'services.infoflot.key' => 'test-key',
            'services.infoflot.url' => 'https://restapi.infoflot.com',
            'services.infoflot.live_http' => false,
            'services.infoflot.search_live' => true,
        ]);
        Cache::flush();
        config(['services.page_cache' => false]);
        Http::fake([
            'https://restapi.infoflot.com/*' => Http::response(['data' => [['id' => 1]]], 200),
        ]);
    }

    public function test_home_nearest_does_not_call_infoflot_without_cache(): void
    {
        $nearest = app(CruiseCatalog::class)->homeNearest();

        $this->assertSame(['china' => [], 'nile' => [], 'visaFree' => [], 'russianGroup' => []], $nearest);
        Http::assertNothingSent();
    }

    public function test_default_catalog_page_does_not_call_infoflot_without_cache(): void
    {
        $page = app(CruiseCatalog::class)->page([]);

        $this->assertFalse($page['searching']);
        $this->assertSame([], $page['collections']);
        $this->assertSame([], $page['banners']);
        Http::assertNothingSent();
    }

    public function test_home_nearest_serves_warm_cache_without_api(): void
    {
        Cache::put('infoflot.home.nearest.v5', [
            'china' => [['id' => 10, 'title' => 'China']],
            'nile' => [['id' => 20, 'title' => 'Nile']],
            'visaFree' => [['id' => 30, 'title' => 'Visa']],
            'russianGroup' => [['id' => 40, 'title' => 'Group']],
        ], 3600);

        $nearest = app(CruiseCatalog::class)->homeNearest();

        $this->assertCount(1, $nearest['china']);
        $this->assertCount(1, $nearest['nile']);
        $this->assertCount(1, $nearest['visaFree']);
        $this->assertCount(1, $nearest['russianGroup']);
        Http::assertNothingSent();
    }

    public function test_cruise_detail_does_not_call_infoflot_without_cache(): void
    {
        try {
            app(CruiseCatalog::class)->cruise(15);
            $this->fail('Expected InfoflotException');
        } catch (InfoflotException) {
            // expected
        }

        Http::assertNothingSent();
        $this->get('/landingcruise/15')->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_cruise_detail_serves_warm_cache_without_api(): void
    {
        Cache::put('infoflot.cruise.v1.15', [
            'id' => 15,
            'title' => 'Северная Венеция',
            'route' => 'Ярославль — Санкт-Петербург',
            'ship' => 'Теплоход',
            'price' => 1000,
            'description' => 'Описание',
            'include' => '',
            'routeFull' => 'Ярославль — Санкт-Петербург',
            'daysCount' => 7,
            'freeCabins' => null,
            'shipBrand' => null,
            'shipOperator' => null,
            'shipType' => null,
            'shipText' => null,
            'shipPhotos' => [],
            'shipSpecs' => [],
            'decks' => [],
            'stops' => [],
            'included' => [],
            'excluded' => [],
            'cabins' => [],
            'schemes' => [],
            'infoflotUrl' => 'https://www.infoflot.com/cruise/15',
            'url' => '/landingcruise/15',
            'photo' => null,
            'dates' => 'май',
            'nights' => 7,
            'startCity' => 'Ярославль',
            'type' => 'Река',
            'oldPrice' => null,
        ], 3600);

        $item = app(CruiseCatalog::class)->cruise(15);

        $this->assertSame(15, $item['id']);
        Http::assertNothingSent();
    }

    public function test_search_with_search_live_disabled_does_not_call_api(): void
    {
        config(['services.infoflot.search_live' => false]);

        $page = app(CruiseCatalog::class)->page(['type' => 'riverForeign']);

        $this->assertTrue($page['searching']);
        $this->assertSame([], $page['results']['items'] ?? []);
        Http::assertNothingSent();
    }

    public function test_search_uses_local_snapshot_without_api(): void
    {
        config(['services.infoflot.search_live' => false]);
        Cache::put(CruiseCatalog::CATALOG_CACHE_KEY, [
            [
                'id' => 77,
                'title' => 'Нил',
                'route' => 'Луксор — Асуан',
                'routeNote' => 'Египет',
                'type' => 'Реки Европы',
                'direction' => 'nile',
                'city' => 'Луксор',
                'cityId' => 12,
                'shipId' => 5,
                'nights' => 7,
                'start' => '10.05.2027',
                'visaFree' => true,
                'russianGroup' => true,
                'price' => 90000,
                'photo' => '/storage/cruises/nile.webp',
            ],
            [
                'id' => 88,
                'title' => 'Балтика',
                'route' => 'Санкт-Петербург',
                'type' => 'Море',
                'direction' => 'sea',
                'city' => 'Санкт-Петербург',
                'cityId' => 1,
                'shipId' => 9,
                'nights' => 7,
                'start' => '12.06.2027',
                'visaFree' => false,
                'russianGroup' => false,
                'price' => 80000,
                'photo' => '/storage/cruises/sea.webp',
            ],
        ], 3600);

        $page = app(CruiseCatalog::class)->page(['type' => 'riverForeign', 'river' => '96']);

        $this->assertTrue($page['searching']);
        $this->assertSame([77], array_column($page['results']['items'] ?? [], 'id'));
        Http::assertNothingSent();
    }
}
