<?php

namespace Tests\Unit;

use App\Services\Tours\PaksParser;
use PHPUnit\Framework\TestCase;

class PaksParserTest extends TestCase
{
    public function test_it_reads_program_dates_price_hotels_and_photos(): void
    {
        $html = file_get_contents(dirname(__DIR__).'/Fixtures/paks-robots-tour.html');
        $parsed = (new PaksParser)->parse($html, 'https://www.paks.ru/china/tours/tour-tur-new-140-robotov-hangjoy-shanghai-1');

        $this->assertSame('140 Роботов и завтрак с жирафами new. Ханчжоу - Хучжоу - Учжэнь - Шанхай (8 дней/7 ночей)', $parsed['title']);
        $this->assertSame('Китай', $parsed['country']);
        $this->assertSame('Ханчжоу - Хучжоу - Учжэнь - Шанхай', $parsed['route']);
        $this->assertSame(7, $parsed['nights']);
        $this->assertStringContainsString('JD608', (string) $parsed['flight']);
        $this->assertStringContainsString('Медицинская страховка', (string) $parsed['included']);
        $this->assertStringContainsString('Чаевые', (string) $parsed['excluded']);
        $this->assertStringContainsString('Grand Metropark Hotel 5*', (string) $parsed['hotels']);
        $this->assertStringContainsString('Huzhou Giraffe Manor 5*', (string) $parsed['hotels']);
        $this->assertStringContainsString('Wuzhen Tong\'an Inn', (string) $parsed['hotels']);
        $this->assertStringContainsString('2 день: обед', (string) $parsed['notes']);
        $this->assertCount(8, $parsed['days']);
        $this->assertSame('1 день', $parsed['days'][0]['day_label']);
        $this->assertSame('Москва', $parsed['days'][0]['cities']);
        $this->assertSame('Ханчжоу', $parsed['days'][1]['cities']);
        $this->assertStringContainsString('озеру Сиху', (string) $parsed['days'][1]['body']);
        $this->assertSame('Вылет из Москвы Шереметьево (С) в Ханчжоу JD608 (21:40-11:50+1)', $parsed['days'][0]['summary']);
        $this->assertCount(4, $parsed['photos']);
        $this->assertSame('https://www.paks.ru/webp/imagecache/orig/10948/1.jpg.webp', $parsed['photos'][0]);
        $this->assertCount(17, $parsed['prices']);
        $this->assertSame('2027-03-04', $parsed['prices'][0]['depart_on']);
        $this->assertSame('2027-06-24', $parsed['prices'][16]['depart_on']);
        $this->assertSame(151512, $parsed['prices'][0]['price_dbl_rub']);
        $this->assertSame(7, $parsed['prices'][0]['nights']);
    }
}
