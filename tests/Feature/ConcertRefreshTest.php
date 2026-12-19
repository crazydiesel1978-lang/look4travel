<?php

namespace Tests\Feature;

use App\Support\ConcertCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConcertRefreshTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        @unlink(ConcertCatalog::storagePath());
    }

    protected function tearDown(): void
    {
        @unlink(ConcertCatalog::storagePath());

        parent::tearDown();
    }

    public function test_concerts_refresh_updates_prices_and_keeps_about_text(): void
    {
        ConcertCatalog::store([
            [
                'slug' => 'konczert-test-event',
                'title' => 'Тестовый концерт',
                'category' => 'Концерт',
                'subtitle' => '',
                'location' => '',
                'dates' => '10 января 2027',
                'venue' => 'Старая арена',
                'price_from' => 'от 10 000 ₽',
                'summary' => 'Уникальный текст Look4travel про тест.',
                'about' => 'Уникальный текст Look4travel про тест.',
                'venue_note' => 'Схема ориентировочная.',
                'hero_image' => '/images/logo.png',
                'scheme_image' => '',
                'tickets' => [
                    ['name' => 'Партер', 'price' => '10 000 ₽'],
                ],
                'included' => ['Билеты на концерт'],
                'faqs' => [],
            ],
        ]);

        $listHtml = '<a href="https://bsigroup.ru/event-tours/konczert-test-event/">event</a>';
        $detailHtml = <<<'HTML'
<html><head><meta property="og:image" content="https://example.com/hero.jpg"><h1>Тестовый концерт</h1></head><body>
<ul class="single-event__hero-facts">
  <li class="single-event__hero-fact">
    <span class="single-event__hero-fact-label">Даты</span>
    <span class="single-event__hero-fact-value">12 января 2027</span>
  </li>
  <li class="single-event__hero-fact">
    <span class="single-event__hero-fact-label">Площадка</span>
    <span class="single-event__hero-fact-value">Новая арена</span>
  </li>
  <li class="single-event__hero-fact single-event__hero-fact--price">
    <span class="single-event__hero-fact-label">Цена</span>
    <span class="single-event__hero-fact-value numfont js-event-price" data-price-rub="25000">25 000 ₽</span>
  </li>
</ul>
<div class="single-event__about-body"><p>Состоится концерт тестовой группы.</p></div>
<div class="single-event__tickets-list">
  <label class="ui-option" data-offer-ticket="Партер A">
    <span class="ui-option__price numfont js-event-price" data-price-rub="25000">25 000 ₽</span>
  </label>
</div>
</body></html>
HTML;

        Http::fake([
            'https://bsigroup.ru/sobytiynye-tury/' => Http::response($listHtml, 200),
            'https://bsigroup.ru/sobytiynye-tury/page/*' => Http::response($listHtml, 200),
            'https://bsigroup.ru/event-tours/konczert-test-event/' => Http::response($detailHtml, 200),
            'https://example.com/hero.jpg' => Http::response('fake-image', 200),
        ]);

        $exit = Artisan::call('concerts:refresh', ['--pages' => 1]);
        $this->assertSame(0, $exit);

        $event = ConcertCatalog::find('konczert-test-event');
        $this->assertNotNull($event);
        $this->assertSame('Уникальный текст Look4travel про тест.', $event['about']);
        $this->assertSame('12 января 2027', $event['dates']);
        $this->assertSame('Новая арена', $event['venue']);
        $this->assertSame('от 25 000 ₽', $event['price_from']);
        $this->assertSame('Партер A', $event['tickets'][0]['name']);
        $this->assertSame('25 000 ₽', $event['tickets'][0]['price']);
    }

    public function test_concerts_refresh_is_scheduled_daily(): void
    {
        $events = collect(app('Illuminate\Console\Scheduling\Schedule')->events())
            ->filter(fn ($event) => str_contains($event->command ?? '', 'concerts:refresh'));

        $this->assertTrue($events->isNotEmpty());
        $event = $events->first();
        $this->assertSame('30 8 * * *', $event->expression);
    }
}
