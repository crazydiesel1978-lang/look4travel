<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use App\Services\MagTravel\MagTravelClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MagTravelIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_admin_mag_travel_page_is_available(): void
    {
        $this->actingAs(User::query()->first());

        $this->get('/admin/mag-travel')
            ->assertOk()
            ->assertSee('Mag.Travel')
            ->assertSee('OAuth name')
            ->assertSee('clientSecret')
            ->assertSee('2015.mag.travel/tourclient/dev/help', false);
    }

    public function test_mag_travel_client_requests_and_caches_token(): void
    {
        SiteSetting::current()->update([
            'mag_oauth_name' => 'look4travel',
            'mag_client_secret' => 'secret-key',
        ]);

        Http::fake([
            'https://2015.mag.travel/tourclient/token' => Http::response([
                'access_token' => 'mag-token-1',
                'token_type' => 'bearer',
                'expires_in' => 3600,
            ], 200),
            'https://2015.mag.travel/tourclient/api/OAuth/CheckToken' => Http::response([
                'Result' => true,
            ], 200),
        ]);

        $client = app(MagTravelClient::class);
        $token = $client->requestToken(force: true);
        $check = $client->checkToken();

        $this->assertSame('mag-token-1', $token['access_token']);
        $this->assertTrue($check['valid']);
        $this->assertDatabaseHas('site_settings', [
            'id' => 1,
            'mag_access_token' => 'mag-token-1',
        ]);

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://2015.mag.travel/tourclient/token'
                && $request['grant_type'] === 'mag_oauth_grant'
                && $request['name'] === 'look4travel'
                && $request['clientSecret'] === 'secret-key';
        });
    }
}
