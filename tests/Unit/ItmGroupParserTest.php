<?php

namespace Tests\Unit;

use App\Services\Tours\ItmGroupParser;
use PHPUnit\Framework\TestCase;

class ItmGroupParserTest extends TestCase
{
    public function test_it_reads_dual_day_program_and_duration_dates(): void
    {
        $html = file_get_contents(dirname(__DIR__).'/Fixtures/itm-avatar-dual-tour.html');
        $parsed = (new ItmGroupParser)->parse($html, 'https://itmgroup.ru/msk/tours/msk-ot-gor-avatara-do-drevnih-gorodov.html');

        $this->assertSame('От гор Аватара до древних городов - туры в Китай из Москвы на блоках Tianjin Airlines', $parsed['title']);
        $this->assertSame('Китай', $parsed['country']);
        $this->assertSame(10, $parsed['nights']);
        $this->assertCount(2, $parsed['variants']);

        $short = $parsed['variants'][0];
        $long = $parsed['variants'][1];
        $this->assertSame('11 дней / 10 ночей', $short['title']);
        $this->assertSame(10, $short['nights']);
        $this->assertSame(2, $short['weekday']);
        $this->assertSame('вторникам', $short['weekday_label']);
        $this->assertCount(11, $short['days']);
        $this->assertSame('1 день', $short['days'][0]['day_label']);
        $this->assertSame('Вылет в Чунцин рейсом Tianjin Airlines', $short['days'][0]['summary']);
        $this->assertSame('Чунцин', $short['days'][1]['cities']);
        $this->assertStringContainsString('экскурсию по Чунцину', (string) $short['days'][1]['body']);
        $this->assertNotContains('Достопримечательности Чунцина', array_column($short['days'], 'cities'));

        $this->assertSame('12 дней / 11 ночей', $long['title']);
        $this->assertSame(11, $long['nights']);
        $this->assertSame(5, $long['weekday']);
        $this->assertCount(12, $long['days']);
        $this->assertSame('3 день', $long['days'][2]['day_label']);
        $this->assertSame('Достопримечательности Чунцина', $long['days'][2]['cities']);
        $this->assertSame('Дополнительная экскурсия по Чунцину', $long['days'][2]['summary']);

        $pricesByDate = [];
        foreach ($parsed['prices'] as $price) {
            $pricesByDate[$price['depart_on']] = $price;
        }
        $this->assertArrayHasKey('2026-12-01', $pricesByDate);
        $this->assertArrayHasKey('2026-11-27', $pricesByDate);
        $this->assertSame(10, $pricesByDate['2026-12-01']['nights']);
        $this->assertSame(2, $pricesByDate['2026-12-01']['weekday']);
        $this->assertSame(11, $pricesByDate['2026-11-27']['nights']);
        $this->assertSame(5, $pricesByDate['2026-11-27']['weekday']);
        $this->assertArrayHasKey('2026-12-29', $pricesByDate);
        $this->assertArrayHasKey('2027-04-27', $pricesByDate);
        $this->assertArrayHasKey('2027-06-29', $pricesByDate);
        $this->assertArrayHasKey('2027-02-26', $pricesByDate);
        $this->assertSame(1665.0, $parsed['prices'][0]['price_dbl_usd']);
    }

    public function test_it_still_reads_single_day_itm_program(): void
    {
        $html = file_get_contents(dirname(__DIR__).'/Fixtures/itm-wuzhen-tour.html');
        $parsed = (new ItmGroupParser)->parse($html, 'https://itmgroup.ru/msk/tours/msk-eastern-china-wuzhen.html');

        $this->assertSame([], $parsed['variants']);
        $this->assertCount(8, $parsed['days']);
        $this->assertSame('1 день', $parsed['days'][0]['day_label']);
        $this->assertSame(7, $parsed['nights']);
        $this->assertGreaterThanOrEqual(40, count($parsed['prices']));
        $this->assertSame('2026-11-22', $parsed['prices'][0]['depart_on']);
    }
}
