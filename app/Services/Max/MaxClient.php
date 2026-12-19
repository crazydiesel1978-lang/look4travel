<?php

namespace App\Services\Max;

use App\Models\SiteSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class MaxClient
{
    public function token(): ?string
    {
        $stored = SiteSetting::current()->max_bot_token;

        return filled($stored) ? $stored : config('services.max.bot_token');
    }

    public function chatId(): ?string
    {
        $stored = SiteSetting::current()->max_chat_id;

        return filled($stored) ? (string) $stored : (filled(config('services.max.chat_id'))
            ? (string) config('services.max.chat_id')
            : null);
    }

    public function webhookSecret(): ?string
    {
        $stored = SiteSetting::current()->max_webhook_secret;

        return filled($stored) ? $stored : config('services.max.webhook_secret');
    }

    public function channelUrl(): ?string
    {
        $stored = SiteSetting::current()->max_channel_url;

        return filled($stored) ? $stored : config('services.max.channel_url');
    }

    public function configured(): bool
    {
        return filled($this->token()) && filled($this->chatId());
    }

    /**
     * @return array<string, mixed>
     */
    public function me(): array
    {
        return $this->get('/me');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function messages(?string $chatId = null, int $count = 50, ?int $from = null): array
    {
        $chatId ??= $this->chatId();
        if (blank($chatId)) {
            throw new MaxException('chat_id канала MAX не задан.');
        }

        $query = [
            'chat_id' => $chatId,
            'count' => max(1, min(100, $count)),
        ];
        if ($from !== null) {
            $query['from'] = $from;
        }

        $payload = $this->get('/messages', $query);
        $messages = $payload['messages'] ?? [];

        return is_array($messages) ? array_values($messages) : [];
    }

    /**
     * @param  list<string>  $updateTypes
     * @return array<string, mixed>
     */
    public function subscribeWebhook(string $url, array $updateTypes, ?string $secret = null): array
    {
        $body = [
            'url' => $url,
            'update_types' => array_values($updateTypes),
        ];

        $secret ??= $this->webhookSecret();
        if (filled($secret)) {
            $body['secret'] = $secret;
        }

        return $this->post('/subscriptions', $body);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function get(string $path, array $query = []): array
    {
        try {
            return $this->decode($this->request()->get($path, $query));
        } catch (ConnectionException $exception) {
            throw new MaxException('Нет связи с MAX API: '.$exception->getMessage(), 0, $exception);
        }
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function post(string $path, array $body = []): array
    {
        try {
            return $this->decode($this->request()->post($path, $body));
        } catch (ConnectionException $exception) {
            throw new MaxException('Нет связи с MAX API: '.$exception->getMessage(), 0, $exception);
        }
    }

    private function request(): PendingRequest
    {
        $token = $this->token();
        if (blank($token)) {
            throw new MaxException('Токен бота MAX не задан.');
        }

        $request = Http::baseUrl(rtrim((string) config('services.max.url'), '/'))
            ->withHeaders(['Authorization' => $token])
            ->acceptJson()
            ->asJson()
            ->timeout(25);

        if (! config('services.max.verify_ssl', true)) {
            return $request->withoutVerifying();
        }

        $caBundle = config('services.max.ca_bundle');
        if (filled($caBundle) && is_file((string) $caBundle)) {
            return $request->withOptions(['verify' => $caBundle]);
        }

        return $request;
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(Response $response): array
    {
        $json = $response->json();
        if ($response->failed()) {
            $message = is_array($json)
                ? ((string) ($json['message'] ?? $json['code'] ?? ('HTTP '.$response->status())))
                : ('HTTP '.$response->status());

            throw new MaxException('MAX API ошибка: '.$message);
        }

        if (! is_array($json)) {
            throw new MaxException('MAX API вернул пустой ответ.');
        }

        return $json;
    }
}
