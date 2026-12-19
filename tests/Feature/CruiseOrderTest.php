<?php

namespace Tests\Feature;

use App\Mail\CruiseOrderMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CruiseOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        config([
            'services.infoflot.key' => 'test-key',
            'services.infoflot.live_http' => true,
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
            'ship' => ['id' => 42, 'name' => 'Мстислав Ростропович'],
            'photos' => [['filename' => 'https://example.com/ship.jpg']],
            'description' => '<p>Тихие стоянки у островов.</p>',
            'include' => 'Питание на борту',
            'timetable' => [],
        ];

        Http::fake([
            'https://restapi.infoflot.com/ships/42*' => Http::response([
                'id' => 42,
                'name' => 'Мстислав Ростропович',
            ]),
            'https://restapi.infoflot.com/cruises/15/cabins*' => Http::response([]),
            'https://restapi.infoflot.com/cruises/15' => Http::response($cruise),
            'https://restapi.infoflot.com/cruises*' => Http::response([
                'data' => [$cruise],
                'pagination' => ['records' => ['total' => 1], 'pages' => ['total' => 1]],
            ]),
        ]);
    }

    public function test_cruise_page_has_order_button(): void
    {
        $this->get(route('cruises.show', 15))
            ->assertOk()
            ->assertSee('Заказать')
            ->assertSee('data-tour-order-open', false)
            ->assertSee(route('cruises.order', 15), false);
    }

    public function test_cruise_order_sends_mail_with_site_and_infoflot_links(): void
    {
        Mail::fake();

        $this->postJson(route('cruises.order', 15), [
            'name' => 'Мария Петрова',
            'phone' => '+7 916 000-00-00',
            'email' => 'maria@example.com',
            'guests' => 2,
            'comment' => 'Каюта с окном',
        ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        Mail::assertSent(CruiseOrderMail::class, function (CruiseOrderMail $mail): bool {
            return $mail->hasTo('order@look4travel.ru')
                && $mail->customerName === 'Мария Петрова'
                && $mail->customerPhone === '+7 916 000-00-00'
                && $mail->customerEmail === 'maria@example.com'
                && $mail->guests === 2
                && $mail->comment === 'Каюта с окном'
                && str_contains($mail->cruiseUrl, '/landingcruise/15')
                && $mail->infoflotUrl === 'https://www.infoflot.com/cruise/15';
        });
    }
}
