<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class ThrottleAggressiveBotsTest extends TestCase
{
    use RefreshDatabase;

    private string $botUa = 'Mozilla/5.0 AppleWebKit/537.36 (compatible; ClaudeBot/1.0; +claudebot@anthropic.com)';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        config([
            'services.infoflot.key' => 'test-key',
            'services.infoflot.url' => 'https://restapi.infoflot.com',
        ]);
        Http::fake([
            'https://restapi.infoflot.com/*' => Http::response(['data' => []], 200),
        ]);
        RateLimiter::clear('aggressive-bot:'.sha1(mb_strtolower($this->botUa).'|127.0.0.1'));
    }

    public function test_aggressive_bot_is_rate_limited(): void
    {
        $headers = ['User-Agent' => $this->botUa];

        for ($i = 0; $i < 8; $i++) {
            $this->withHeaders($headers)->get('/robots.txt')->assertOk();
        }

        $this->withHeaders($headers)
            ->get('/robots.txt')
            ->assertStatus(429)
            ->assertHeader('Retry-After');
    }

    public function test_regular_browser_is_not_throttled_as_bot(): void
    {
        $headers = ['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36'];

        for ($i = 0; $i < 12; $i++) {
            $this->withHeaders($headers)->get('/robots.txt')->assertOk();
        }
    }
}