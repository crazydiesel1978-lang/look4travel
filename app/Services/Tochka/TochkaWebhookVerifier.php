<?php

namespace App\Services\Tochka;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use stdClass;
use Throwable;

class TochkaWebhookVerifier
{
    /**
     * @return array<string, mixed>
     */
    public function decode(string $jwt): array
    {
        $jwt = trim($jwt);
        if ($jwt === '') {
            throw new TochkaException('Пустое тело вебхука Точки.');
        }

        try {
            $decoded = JWT::decode($jwt, JWK::parseKey($this->publicKey(), 'RS256'));
        } catch (Throwable $exception) {
            throw new TochkaException('Неверная подпись вебхука Точки.', 0, $exception);
        }

        return $this->toArray($decoded);
    }

    /**
     * @return array<string, mixed>
     */
    private function publicKey(): array
    {
        $url = (string) config('services.tochka.public_key_url');

        /** @var array<string, mixed> $key */
        $key = Cache::remember('tochka.webhook.public_key', now()->addDay(), function () use ($url): array {
            $request = Http::acceptJson()->timeout(15);

            if (! config('services.tochka.verify_ssl', true)) {
                $request = $request->withoutVerifying();
            } else {
                $caBundle = config('services.tochka.ca_bundle');
                if (filled($caBundle) && is_file((string) $caBundle)) {
                    $request = $request->withOptions(['verify' => $caBundle]);
                }
            }

            $response = $request->get($url);
            if ($response->failed()) {
                throw new TochkaException('Не удалось загрузить публичный ключ Точки.');
            }

            $json = $response->json();
            if (! is_array($json) || blank($json['n'] ?? null)) {
                throw new TochkaException('Публичный ключ Точки имеет неверный формат.');
            }

            return $json;
        });

        return $key;
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(stdClass|array $value): array
    {
        return json_decode(json_encode($value, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    }
}
