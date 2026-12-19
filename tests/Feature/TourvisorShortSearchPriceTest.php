<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Services\Tourvisor\TourvisorShortSearchPrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TourvisorShortSearchPriceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_resolves_first_price_from_tvsearch_code(): void
    {
        Http::fake([
            'tourvisor.ru/api/v1.2/short-urls/*' => Http::response(
                '?ts_dosearch=1&s_nights_from=8&s_nights_to=14&x_hotel_codes=786&s_j_date_from=07.03.2027&s_j_date_to=27.03.2027&s_adults=2&s_flyfrom=1&s_country=2&s_currency=0',
                200
            ),
            'tourvisor.ru/xml/modsearch.php*' => Http::response([
                'result' => ['requestid' => 123456],
            ], 200),
            'search3.tourvisor.ru/modresult.php*' => Http::response([
                'data' => [
                    'block' => [
                        [
                            'hotel' => [
                                ['id' => 786, 'price' => 254057],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $price = app(TourvisorShortSearchPrice::class)->resolve('jwqz0e', useCache: false);

        $this->assertNotNull($price);
        $this->assertSame(254057, $price['amount']);
        $this->assertSame('от 254 057 ₽', $price['label']);
        $this->assertStringContainsString('tvsearch=jwqz0e', $price['search_url']);
    }

    public function test_blog_post_reads_tvsearch_from_markup_and_text_fallback_price(): void
    {
        $post = BlogPost::query()->create([
            'max_message_id' => 'mid-price',
            'text' => "SEA SAND SUN\n254 427 RUB  2 взрослых\nЦЕНЫ НА ВСЕ ДАТЫ СМОТРЕТЬ НА САЙТЕ",
            'markup' => [
                ['type' => 'link', 'from' => 40, 'length' => 10, 'url' => 'https://look4travel.ru/?tvsearch=jwqz0e'],
            ],
            'posted_at' => now(),
            'is_published' => true,
        ]);

        $this->assertSame(['jwqz0e'], $post->tvSearchCodes());

        $fallback = $post->priceFromTextFallback();
        $this->assertNotNull($fallback);
        $this->assertSame(254427, $fallback['amount']);
        $this->assertSame('от 254 427 ₽', $fallback['label']);
    }
}
