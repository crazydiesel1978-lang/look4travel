<?php

namespace Tests\Unit;

use App\Services\Tours\ChinaTravelParser;
use App\Services\Tours\TourParseException;
use PHPUnit\Framework\TestCase;

class ChinaTravelParserTest extends TestCase
{
    public function test_it_reads_program_prices_and_sights(): void
    {
        $html = file_get_contents(dirname(__DIR__).'/Fixtures/chinatravel-tour.html');
        $parsed = (new ChinaTravelParser)->parse($html, 'https://www.chinatravel.ru/tours/dve-stolicy-pekin-shanhaj8-8-7/');

        $this->assertSame('Две Столицы', $parsed['title']);
        $this->assertSame('Китай', $parsed['country']);
        $this->assertSame('Пекин - Шанхай', $parsed['route']);
        $this->assertStringContainsString('авиаперелет', (string) $parsed['flight']);
        $this->assertStringContainsString('не требуется', (string) $parsed['visa']);
        $this->assertStringContainsString('железнодорожные билеты', (string) $parsed['included']);
        $this->assertStringContainsString('медицинская страховка', (string) $parsed['excluded']);
        $this->assertSame(7, $parsed['nights']);
        $this->assertCount(1, $parsed['days']);
        $this->assertSame('День 1', $parsed['days'][0]['day_label']);
        $this->assertSame('Пекин', $parsed['days'][0]['cities']);
        $this->assertStringContainsString('Великая Китайская Стена', (string) $parsed['days'][0]['body']);
        $this->assertSame(
            'https://www.chinatravel.ru/countries/china/sights/pekin/great-wall-china/',
            $parsed['days'][0]['sights'][0]['url'],
        );
        $this->assertSame('Пекин', $parsed['days'][0]['sights'][1]['city']);
        $this->assertSame('2026-12-17', $parsed['prices'][0]['depart_on']);
        $this->assertSame(4, $parsed['prices'][0]['stars']);
        $this->assertSame(2295.0, $parsed['prices'][0]['price_dbl_usd']);
        $this->assertSame(198146, $parsed['prices'][0]['price_dbl_rub']);
        $this->assertSame(2595.0, $parsed['prices'][0]['price_sngl_usd']);
        $this->assertSame(594440, $parsed['prices'][0]['price_trpl_rub']);
    }

    public function test_it_tells_cities_sights_and_hotels_apart(): void
    {
        $parser = new ChinaTravelParser;

        $this->assertSame('city', $parser->linkType('/countries/china/sights/pekin/pekin/'));
        $this->assertSame('sight', $parser->linkType('/countries/china/sights/pekin/hram-neba-tyantan/'));
        $this->assertSame('hotel', $parser->linkType('/countries/china/hotels/pekin/yu-yang-hotel/'));
        $this->assertNull($parser->linkType('/countries/china/pekin/'));
        $this->assertNull($parser->linkType('#program'));
    }

    public function test_it_keeps_a_closing_quote_in_the_title(): void
    {
        $html = str_replace(
            'Тур: &quot;Две Столицы&quot;',
            'Тур: Гранд Тур: &quot;Китай&quot;',
            (string) file_get_contents(dirname(__DIR__).'/Fixtures/chinatravel-tour.html'),
        );

        $parsed = (new ChinaTravelParser)->parse($html, 'https://www.chinatravel.ru/tours/grand/');

        $this->assertSame('Гранд Тур: "Китай"', $parsed['title']);
    }

    public function test_it_rejects_a_page_without_a_tour(): void
    {
        $this->expectException(TourParseException::class);

        (new ChinaTravelParser)->parse('<html><body><h1 class="headline">Пусто</h1></body></html>', 'https://www.chinatravel.ru/');
    }

    public function test_it_keeps_a_short_sight_description(): void
    {
        $html = <<<'HTML'
        <ul class="breadcrumb"><li>Китай</li><li>Путеводители</li><li>Пекин</li><li>Стена</li></ul>
        <h1 class="headline">Великая Китайская стена</h1>
        <div class="ct-ckeditor-content">
          <p>Карта</p>
          <p>Великая Китайская стена — самое длинное сооружение, построенное человеком, и главная достопримечательность страны у Пекина.</p>
        </div>
        HTML;

        $sight = (new ChinaTravelParser)->parseSight($html, 'https://www.chinatravel.ru/countries/china/sights/pekin/great-wall-china/');

        $this->assertSame('Великая Китайская стена', $sight['name']);
        $this->assertSame('Пекин', $sight['city']);
        $this->assertSame('Китай', $sight['country']);
        $this->assertStringContainsString('самое длинное сооружение', (string) $sight['description']);
    }
}
