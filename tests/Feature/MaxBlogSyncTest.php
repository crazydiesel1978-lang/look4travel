<?php

namespace Tests\Feature;

use App\Filament\Pages\MaxIntegration;
use App\Models\BlogPost;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\Max\MaxBlogSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class MaxBlogSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        SiteSetting::current()->update([
            'max_bot_token' => 'test-max-token',
            'max_chat_id' => '-100123',
            'max_webhook_secret' => 'secret123',
            'max_channel_url' => 'https://max.ru/look4travel',
        ]);

        config([
            'services.max.bot_token' => 'test-max-token',
            'services.max.chat_id' => '-100123',
            'services.max.webhook_secret' => 'secret123',
            'services.max.verify_ssl' => false,
        ]);
    }

    public function test_admin_max_page_is_available(): void
    {
        $this->actingAs(User::query()->first());

        $this->get('/admin/max')->assertOk();

        Livewire::test(MaxIntegration::class)
            ->assertSuccessful()
            ->assertSee('Токен бота');
    }

    public function test_webhook_stores_channel_post(): void
    {
        $this->postJson('/max/webhook', [
            'update_type' => 'message_created',
            'timestamp' => 1764600000000,
            'message' => [
                'timestamp' => 1764600000000,
                'url' => 'https://max.ru/look4travel/42',
                'recipient' => [
                    'chat_id' => -100123,
                    'chat_type' => 'channel',
                ],
                'body' => [
                    'mid' => 'mid-42',
                    'text' => 'Пост из MAX о Вьетнаме ЦЕНЫ ТУТ',
                    'markup' => [
                        [
                            'type' => 'link',
                            'from' => 23,
                            'length' => 8,
                            'url' => 'https://example.com/prices',
                        ],
                    ],
                    'attachments' => [
                        [
                            'type' => 'image',
                            'payload' => ['url' => 'https://cdn.example.com/photo.jpg'],
                        ],
                    ],
                ],
            ],
        ], [
            'X-Max-Bot-Api-Secret' => 'secret123',
        ])->assertOk();

        $this->assertDatabaseHas('blog_posts', [
            'max_message_id' => 'mid-42',
            'text' => 'Пост из MAX о Вьетнаме ЦЕНЫ ТУТ',
            'max_url' => 'https://max.ru/look4travel/42',
        ]);

        $post = BlogPost::query()->where('max_message_id', 'mid-42')->firstOrFail();
        $this->assertSame(['https://cdn.example.com/photo.jpg'], $post->photos());
        $this->assertSame('link', $post->markup[0]['type'] ?? null);
        $this->assertStringContainsString('href="https://example.com/prices"', $post->displayHtml());
        $this->assertStringContainsString('ЦЕНЫ ТУТ', $post->displayHtml());
    }

    public function test_display_html_keeps_max_emoji_and_markup_offsets(): void
    {
        // 🎉 is a UTF-16 surrogate pair (2 code units); markup from MAX counts those units.
        $text = '🎉МАЛЬДИВЫ ЦЕНЫ';
        $post = BlogPost::query()->create([
            'max_message_id' => 'mid-emoji',
            'max_url' => 'https://max.ru/look4travel/emoji',
            'text' => $text,
            'markup' => [
                [
                    'type' => 'link',
                    'from' => 2,
                    'length' => 8,
                    'url' => 'https://example.com/maldives',
                ],
            ],
            'posted_at' => now(),
            'is_published' => true,
        ]);

        $html = $post->displayHtml();

        $this->assertStringContainsString('🎉', $html);
        $this->assertStringNotContainsString('??', $html);
        $this->assertStringContainsString('href="https://example.com/maldives"', $html);
        $this->assertStringContainsString('МАЛЬДИВЫ', $html);
        $this->assertStringContainsString('ЦЕНЫ', $html);
    }

    public function test_webhook_rejects_invalid_secret(): void
    {
        $this->postJson('/max/webhook', [
            'update_type' => 'message_created',
            'message' => [
                'recipient' => ['chat_id' => -100123, 'chat_type' => 'channel'],
                'body' => ['mid' => 'x', 'text' => 'nope'],
            ],
        ])->assertForbidden();
    }

    public function test_sync_from_api_imports_messages(): void
    {
        Http::fake([
            'https://platform-api2.max.ru/messages*' => Http::response([
                'messages' => [
                    [
                        'timestamp' => 1764600000000,
                        'url' => 'https://max.ru/look4travel/10',
                        'body' => [
                            'mid' => 'mid-10',
                            'text' => 'История канала MAX',
                            'attachments' => [],
                        ],
                    ],
                    [
                        'timestamp' => 1764500000000,
                        'url' => 'https://max.ru/look4travel/9',
                        'body' => [
                            'mid' => 'mid-9',
                            'text' => '',
                            'attachments' => [],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $result = app(MaxBlogSync::class)->syncFromApi(1);

        $this->assertSame(1, $result['imported']);
        $this->assertSame(1, $result['skipped']);
        $this->assertDatabaseHas('blog_posts', [
            'max_message_id' => 'mid-10',
            'text' => 'История канала MAX',
        ]);
    }

    public function test_sync_resolves_channel_url_to_numeric_chat_id(): void
    {
        SiteSetting::current()->update([
            'max_chat_id' => 'https://max.ru/id9723099365_biz',
            'max_channel_url' => null,
        ]);

        Http::fake([
            'https://max.ru/id9723099365_biz' => Http::response('channelId:69422758193765,isVerified:false', 200),
            'https://platform-api2.max.ru/chats/-69422758193765' => Http::response([
                'chat_id' => -69422758193765,
                'type' => 'channel',
            ], 200),
            'https://platform-api2.max.ru/messages*' => Http::response([
                'messages' => [
                    [
                        'timestamp' => 1764600000000,
                        'url' => 'https://max.ru/id9723099365_biz/10',
                        'body' => [
                            'mid' => 'mid-url',
                            'text' => 'Пост после разбора ссылки канала',
                            'attachments' => [],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $result = app(MaxBlogSync::class)->syncFromApi(1);

        $this->assertSame(1, $result['imported']);
        $this->assertSame('-69422758193765', SiteSetting::current()->fresh()->max_chat_id);
        $this->assertSame('https://max.ru/id9723099365_biz', SiteSetting::current()->fresh()->max_channel_url);
        $this->assertDatabaseHas('blog_posts', [
            'max_message_id' => 'mid-url',
            'text' => 'Пост после разбора ссылки канала',
        ]);
    }
}
