<?php

namespace Tests\Feature;

use App\Models\MagTravelOrder;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\MagTravel\MagTravelOrderSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MagTravelOrderReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_admin_mag_travel_report_page_is_available(): void
    {
        $this->actingAs(User::query()->first());

        $this->get('/admin/mag-travel-orders')
            ->assertOk()
            ->assertSee('Отчёт Mag.Travel')
            ->assertSee('№ заказа')
            ->assertSee('ФИО туриста');
    }

    public function test_mag_travel_order_sync_maps_profit_fields(): void
    {
        SiteSetting::current()->update([
            'mag_oauth_name' => 'look4travel',
            'mag_client_secret' => 'secret-key',
            'mag_access_token' => 'mag-token',
            'mag_token_expires_at' => now()->addHour(),
        ]);

        Http::fake([
            'https://2015.mag.travel/tourclient/api/OrderApi/All*' => Http::response([
                'Items' => [[
                    'Id' => 4486,
                    'Code' => '060823A01',
                    'SupplierBookingCode' => 'TO-998877',
                    'CustomerIndividual' => 'КИШИНСКАЯ А. И.',
                    'CustomerName' => 'КИШИНСКАЯ',
                    'CustomerFirstName' => 'АНАСТАСИЯ',
                    'Payed' => 167000,
                    'OperatorPayed' => -157140,
                    'PlannedProfit' => 9860,
                    'FactProfit' => 9860,
                    'TotalPrice' => 167000,
                    'NetCost' => 157140,
                    'Currency' => 'RUB',
                    'StatusName' => 'OK',
                    'PayedTO' => 'Полностью',
                    'Supplier' => 'ТЕЗ ТУР',
                    'Country' => 'Турция',
                    'CreateDate' => [
                        'Serialized' => '21.07.2023',
                        'HasValue' => true,
                    ],
                    'CheckInDate' => [
                        'Serialized' => '01.08.2023',
                        'HasValue' => true,
                    ],
                ]],
                'SearchInfo' => [
                    'ResultsCount' => 1,
                    'PageCount' => 1,
                ],
            ], 200),
        ]);

        $result = app(MagTravelOrderSync::class)->syncCheckInBetween('01.11.2026', '30.11.2026');

        $this->assertSame(1, $result['imported']);
        $this->assertDatabaseHas('mag_travel_orders', [
            'mag_id' => 4486,
            'agreement_code' => '060823A01',
            'supplier_booking_code' => 'TO-998877',
            'tourist_name' => 'КИШИНСКАЯ А. И.',
            'tourist_amount' => 167000,
            'operator_amount' => 157140,
            'planned_profit' => 9860,
            'fact_profit' => 9860,
        ]);

        $order = MagTravelOrder::query()->first();
        $this->assertSame('2023-07-21', $order?->created_on?->toDateString());

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), '/api/OrderApi/All')
                && data_get($request->data(), 'DateBeginFrom.Serialized') === '01.11.2026';
        });
    }
}
