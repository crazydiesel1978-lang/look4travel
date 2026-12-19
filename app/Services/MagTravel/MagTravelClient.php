<?php

namespace App\Services\MagTravel;

use App\Models\SiteSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

class MagTravelClient
{
    public function oauthName(): ?string
    {
        $stored = SiteSetting::current()->mag_oauth_name;

        return filled($stored) ? $stored : config('services.mag_travel.oauth_name');
    }

    public function clientSecret(): ?string
    {
        $stored = SiteSetting::current()->mag_client_secret;

        return filled($stored) ? $stored : config('services.mag_travel.client_secret');
    }

    public function configured(): bool
    {
        return filled($this->oauthName()) && filled($this->clientSecret());
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function get(string $path, array $query = []): array
    {
        return $this->send('get', $path, $query);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function post(string $path, array $body = []): array
    {
        return $this->send('post', $path, $body);
    }

    /**
     * @return array{valid: bool, expires_at: ?string}
     */
    public function checkToken(): array
    {
        $payload = $this->get('/api/OAuth/CheckToken');
        $valid = (bool) ($payload['Result'] ?? $payload['result'] ?? false);

        return [
            'valid' => $valid,
            'expires_at' => SiteSetting::current()->mag_token_expires_at?->toDateTimeString(),
        ];
    }

    /**
     * @return array{access_token: string, expires_in: int, token_type: string}
     */
    public function requestToken(bool $force = false): array
    {
        $setting = SiteSetting::current();

        if (! $force && filled($setting->mag_access_token) && $setting->mag_token_expires_at?->isFuture()) {
            return [
                'access_token' => (string) $setting->mag_access_token,
                'expires_in' => max(0, now()->diffInSeconds($setting->mag_token_expires_at, false)),
                'token_type' => 'bearer',
            ];
        }

        $name = $this->oauthName();
        $secret = $this->clientSecret();

        if (blank($name) || blank($secret)) {
            throw new MagTravelException('Не заданы OAuth name и clientSecret Mag.Travel.');
        }

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->withHeaders(['Referer' => (string) config('services.mag_travel.referer', 'localhost')])
                ->timeout(25)
                ->post(rtrim((string) config('services.mag_travel.url'), '/').'/token', [
                    'grant_type' => 'mag_oauth_grant',
                    'name' => $name,
                    'clientSecret' => $secret,
                ]);
        } catch (ConnectionException $exception) {
            throw new MagTravelException('Нет связи с Mag.Travel: '.$exception->getMessage(), 0, $exception);
        }

        $payload = $this->decode($response, 'не удалось получить OAuth-токен');
        $accessToken = $payload['access_token'] ?? null;
        $expiresIn = (int) ($payload['expires_in'] ?? 3600);

        if (blank($accessToken)) {
            throw new MagTravelException('Mag.Travel не вернул access_token.');
        }

        $setting->update([
            'mag_access_token' => $accessToken,
            'mag_token_expires_at' => Carbon::now()->addSeconds(max(60, $expiresIn - 60)),
        ]);

        return [
            'access_token' => (string) $accessToken,
            'expires_in' => $expiresIn,
            'token_type' => (string) ($payload['token_type'] ?? 'bearer'),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function send(string $method, string $path, array $payload = []): array
    {
        try {
            $request = $this->request();
            $response = $method === 'post'
                ? $request->post($path, $payload)
                : $request->get($path, $payload);

            if ($response->status() === 401) {
                $this->requestToken(force: true);
                $request = $this->request();
                $response = $method === 'post'
                    ? $request->post($path, $payload)
                    : $request->get($path, $payload);
            }

            return $this->decode($response);
        } catch (ConnectionException $exception) {
            throw new MagTravelException('Нет связи с Mag.Travel: '.$exception->getMessage(), 0, $exception);
        }
    }

    private function request(): PendingRequest
    {
        $token = $this->requestToken()['access_token'];

        return Http::baseUrl(rtrim((string) config('services.mag_travel.url'), '/'))
            ->withToken($token)
            ->acceptJson()
            ->asJson()
            ->timeout(60);
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(Response $response, string $fallback = 'ошибка API'): array
    {
        if ($response->failed()) {
            $message = data_get($response->json(), 'error_description')
                ?? data_get($response->json(), 'error')
                ?? data_get($response->json(), 'Message')
                ?? data_get($response->json(), 'message')
                ?? ('HTTP '.$response->status());

            throw new MagTravelException('Mag.Travel: '.$message.' ('.$fallback.')');
        }

        $json = $response->json();
        if (! is_array($json)) {
            return [];
        }

        return $json;
    }
}
