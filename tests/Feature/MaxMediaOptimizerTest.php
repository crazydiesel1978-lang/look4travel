<?php

namespace Tests\Feature;

use App\Services\Max\MaxMediaOptimizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MaxMediaOptimizerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_image_is_converted_to_smaller_webp(): void
    {
        Storage::fake('public');

        $img = imagecreatetruecolor(1800, 1200);
        $bg = imagecolorallocate($img, 30, 140, 200);
        imagefilledrectangle($img, 0, 0, 1799, 1199, $bg);
        ob_start();
        imagejpeg($img, null, 95);
        $jpeg = ob_get_clean();
        imagedestroy($img);

        Storage::disk('public')->put('blog/max/sample.jpg', $jpeg);
        $before = strlen($jpeg);

        $optimizer = app(MaxMediaOptimizer::class);
        $result = $optimizer->optimize('blog/max/sample.jpg');

        $this->assertSame('blog/max/sample.webp', $result);
        $this->assertTrue(Storage::disk('public')->exists('blog/max/sample.webp'));
        $this->assertFalse(Storage::disk('public')->exists('blog/max/sample.jpg'));
        $this->assertLessThan($before, Storage::disk('public')->size('blog/max/sample.webp'));
    }

    public function test_sync_persists_optimized_image_extension(): void
    {
        Storage::fake('public');

        $img = imagecreatetruecolor(800, 600);
        imagefilledrectangle($img, 0, 0, 799, 599, imagecolorallocate($img, 10, 20, 30));
        ob_start();
        imagejpeg($img, null, 90);
        $jpeg = ob_get_clean();
        imagedestroy($img);

        \Illuminate\Support\Facades\Http::fake([
            'https://cdn.example.com/photo.jpg' => \Illuminate\Support\Facades\Http::response($jpeg, 200, [
                'Content-Type' => 'image/jpeg',
            ]),
            'https://platform-api2.max.ru/*' => \Illuminate\Support\Facades\Http::response(['messages' => []], 200),
        ]);

        \App\Models\SiteSetting::current()->update([
            'max_bot_token' => 'test-max-token',
            'max_chat_id' => '-100123',
        ]);
        config([
            'services.max.bot_token' => 'test-max-token',
            'services.max.chat_id' => '-100123',
            'services.max.verify_ssl' => false,
        ]);

        $sync = app(\App\Services\Max\MaxBlogSync::class);
        $ok = $sync->storeMessage([
            'timestamp' => 1764600000000,
            'url' => 'https://max.ru/look4travel/opt',
            'recipient' => ['chat_id' => -100123, 'chat_type' => 'channel'],
            'body' => [
                'mid' => 'mid-opt',
                'text' => 'Оптимизация',
                'attachments' => [
                    ['type' => 'image', 'payload' => ['url' => 'https://cdn.example.com/photo.jpg']],
                ],
            ],
        ]);

        $this->assertTrue($ok);
        $post = \App\Models\BlogPost::query()->where('max_message_id', 'mid-opt')->firstOrFail();
        $this->assertNotEmpty($post->photos());
        $this->assertStringEndsWith('.webp', $post->photos()[0]);
        $this->assertTrue(Storage::disk('public')->exists(ltrim(str_replace('/storage/', '', $post->photos()[0]), '/')));
    }
}
