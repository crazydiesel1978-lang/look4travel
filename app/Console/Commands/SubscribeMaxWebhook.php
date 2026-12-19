<?php

namespace App\Console\Commands;

use App\Services\Max\MaxClient;
use App\Services\Max\MaxException;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SubscribeMaxWebhook extends Command
{
    protected $signature = 'blog:max-webhook {--url= : Полный HTTPS URL вебхука}';

    protected $description = 'Подписывает бота MAX на webhook для постов канала';

    public function handle(MaxClient $max): int
    {
        if (blank($max->token())) {
            $this->error('Токен бота MAX не задан.');

            return self::FAILURE;
        }

        $secret = $max->webhookSecret();
        if (blank($secret)) {
            $secret = Str::random(32);
            $this->warn('Сгенерируйте MAX_WEBHOOK_SECRET / сохраните в админке: '.$secret);
        }

        $url = $this->option('url') ?: rtrim((string) config('app.url'), '/').'/max/webhook';

        try {
            $max->subscribeWebhook($url, ['message_created', 'message_edited'], $secret);
        } catch (MaxException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Webhook MAX подключён: '.$url);

        return self::SUCCESS;
    }
}
