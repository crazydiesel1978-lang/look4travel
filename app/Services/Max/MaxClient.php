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
        $raw = $this->rawChatId();
        if (blank($raw)) {
            return null;
        }

        return $this->resolveChatId($raw);
    }

    public function rawChatId(): ?string
    {
        $stored = SiteSetting::current()->max_chat_id;

        return filled($stored) ? (string) $stored : (filled(config('services.max.chat_id'))
            ? (string) config('services.max.chat_id')
            : null);
    }

    public function resolveChatId(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            throw new MaxException('chat_id канала MAX не задан.');
        }

        if (preg_match('/^-?\d+$/', $value) === 1) {
            return $this->canonicalizeNumericChatId($value);
        }

        $slug = $this->channelSlug($value);
        if ($slug === null) {
            throw new MaxException('Укажите числовой chat_id канала MAX, а не ссылку. Сейчас сохранено: '.$value);
        }

        $channelId = $this->channelIdFromPublicPage($slug);
        $chatId = $this->canonicalizeNumericChatId('-'.$channelId);
        $this->persistResolvedChatId($chatId, $value);

        return $chatId;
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
        return filled($this->token()) && filled($this->rawChatId());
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

    private function canonicalizeNumericChatId(string $chatId): string
    {
        if (str_starts_with($chatId, '-')) {
            return $chatId;
        }

        try {
            $chat = $this->get('/chats/-'.$chatId);
            if (filled($chat['chat_id'] ?? null)) {
                return (string) $chat['chat_id'];
            }
        } catch (MaxException) {
            // Public pages expose an unsigned channelId; Bot API uses the signed chat_id.
        }

        return $chatId;
    }

    private function channelSlug(string $value): ?string
    {
        $value = trim($value);
        if (preg_match('~(?:https?://)?(?:www\.)?max\.ru/(@?[A-Za-z0-9._-]+)~i', $value, $matches) === 1) {
            return ltrim($matches[1], '@');
        }

        if (preg_match('/^@?[A-Za-z0-9._-]+$/', $value) === 1 && ! preg_match('/^-?\d+$/', $value)) {
            return ltrim($value, '@');
        }

        return null;
    }

    private function channelIdFromPublicPage(string $slug): string
    {
        try {
            $response = Http::timeout(20)
                ->withHeaders(['User-Agent' => 'Look4travelBot/1.0'])
                ->get('https://max.ru/'.$slug);
        } catch (ConnectionException $exception) {
            throw new MaxException('Не удалось открыть страницу канала MAX: '.$exception->getMessage(), 0, $exception);
        }

        if (! $response->successful()) {
            throw new MaxException('Не удалось открыть канал MAX https://max.ru/'.$slug);
        }

        if (preg_match('/channelId:(-?\d+)/', $response->body(), $matches) !== 1) {
            throw new MaxException('На странице канала MAX не найден числовой chat_id. Укажите ID вручную, например -69422758193765.');
        }

        return ltrim($matches[1], '-');
    }

    private function persistResolvedChatId(string $chatId, string $original): void
    {
        $setting = SiteSetting::current();
        $payload = ['max_chat_id' => $chatId];
        if (blank($setting->max_channel_url) && str_contains($original, 'max.ru/')) {
            $payload['max_channel_url'] = str_starts_with($original, 'http')
                ? $original
                : 'https://max.ru/'.$this->channelSlug($original);
        }

        if ((string) $setting->max_chat_id !== $chatId || isset($payload['max_channel_url'])) {
            $setting->update($payload);
        }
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
