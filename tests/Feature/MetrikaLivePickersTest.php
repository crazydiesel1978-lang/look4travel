<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use App\Services\Metrika\LivePickersEstimator;
use App\Services\Metrika\MetrikaClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MetrikaLivePickersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Cache::forget(LivePickersEstimator::CACHE_KEY);
    }

    public function test_admin_metrika_page_is_available(): void
    {
        $this->actingAs(User::query()->first());

        $this->get('/admin/metrika')
            ->assertOk()
            ->assertSee('Яндекс.Метрика')
            ->assertSee('OAuth-токен (access_token)')
            ->assertSee('ID счётчика')
            ->assertSee('токен ещё не сохранён', false);
    }

    public function test_live_pickers_endpoint_returns_fallback_without_token(): void
    {
        $response = $this->getJson(route('live-pickers'))
            ->assertOk()
            ->assertJsonStructure(['count', 'resting', 'text', 'html', 'updated_at']);

        $this->assertGreaterThanOrEqual(LivePickersEstimator::PICKING_MIN, (int) $response->json('count'));
        $this->assertGreaterThanOrEqual(1, (int) $response->json('resting'));
    }

    public function test_home_shows_live_pickers_badge(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-live-pickers', false)
            ->assertSee('Сейчас с нами отдыха', false);
    }

    public function test_metrika_client_sums_recent_minute_buckets(): void
    {
        SiteSetting::current()->update([
            'metrika_counter_id' => '61666258',
            'metrika_oauth_token' => 'test-token',
        ]);

        Http::fake([
            'api-metrika.yandex.net/stat/v1/data/bytime*' => Http::response([
                'totals' => [[
                    1, 0, 2, 1, 0, 3, 1, 0, 2, 1, 4, 2,
                ]],
            ], 200),
        ]);

        $result = app(MetrikaClient::class)->recentUsers(10);

        // Last 10 buckets of [1,0,2,1,0,3,1,0,2,1,4,2] => 16
        $this->assertSame(16, $result['users']);
        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), '/stat/v1/data/bytime')
                && $request->hasHeader('Authorization', 'Bearer test-token');
        });
    }

    public function test_refresh_command_builds_resting_and_picking_copy(): void
    {
        SiteSetting::current()->update([
            'metrika_counter_id' => '61666258',
            'metrika_oauth_token' => 'test-token',
        ]);

        Http::fake([
            'api-metrika.yandex.net/stat/v1/data/bytime*' => Http::response([
                'totals' => [[0, 0, 0, 0, 0, 0, 0, 0, 0, 0]],
            ], 200),
            '2015.mag.travel/tourclient/api/OrderApi/Items*' => Http::response([
                'Items' => [
                    ['Id' => 1, 'TouristCount' => 2],
                    ['Id' => 2, 'TouristCount' => 3],
                ],
                'Counts' => ['TuristsCount' => 5, 'OrdersCount' => 2],
                'SearchInfo' => ['ResultsCount' => 2, 'PageCount' => 1],
            ], 200),
            '2015.mag.travel/tourclient/token' => Http::response([
                'access_token' => 'mag-token',
                'token_type' => 'bearer',
                'expires_in' => 3600,
            ], 200),
        ]);

        // Ensure Mag client thinks credentials exist for this test path.
        SiteSetting::current()->update([
            'mag_oauth_name' => 'look4travel',
            'mag_client_secret' => 'secret',
        ]);

        Artisan::call('metrika:refresh-live-pickers');

        $payload = app(LivePickersEstimator::class)->current();

        $this->assertGreaterThanOrEqual(LivePickersEstimator::PICKING_MIN, $payload['count']);
        $this->assertLessThanOrEqual(LivePickersEstimator::PICKING_MAX, $payload['count']);
        $this->assertSame(15, $payload['resting']);
        $this->assertStringContainsString('Сейчас с нами отдыхают', $payload['text']);
        $this->assertStringContainsString('подбирают и бронируют туры на ближайшие вылеты', $payload['text']);
        $this->assertStringContainsString('Забронируйте сейчас, пока есть места', $payload['text']);
    }
}
