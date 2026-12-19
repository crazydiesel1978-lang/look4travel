<?php

namespace App\Services\Metrika;

use App\Models\SiteSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class MetrikaClient
{
    public function counterId(): string
    {
        $stored = SiteSetting::current()->metrika_counter_id;

        return filled($stored)
            ? (string) $stored
            : (string) config('services.metrika.counter_id', '61666258');
    }

    public function oauthToken(): ?string
    {
        $stored = SiteSetting::current()->metrika_oauth_token;

        return filled($stored) ? (string) $stored : config('services.metrika.oauth_token');
    }

    public function configured(): bool
    {
        return filled($this->oauthToken()) && filled($this->counterId());
    }

    /**
     * Users for the last N minute buckets via Reporting API bytime.
     *
     * @return array{users: int, buckets: list<float|int>, raw: array<string, mixed>}
     */
    public function recentUsers(int $windowMinutes = 10): array
    {
        $token = $this->oauthToken();
        if (blank($token)) {
            throw new MetrikaException('Не задан OAuth-токен Яндекс.Метрики.');
        }

        $windowMinutes = max(1, min(60, $windowMinutes));

        try {
            $response = Http::baseUrl(rtrim((string) config('services.metrika.url'), '/'))
                ->withToken($token)
                ->acceptJson()
                ->timeout(25)
                ->get('/stat/v1/data/bytime', [
                    'ids' => $this->counterId(),
                    'metrics' => 'ym:s:users',
                    'date1' => 'today',
                    'date2' => 'today',
                    'group' => 'minute',
                    'timezone' => '+03:00',
                    'accuracy' => 'full',
                ]);
        } catch (ConnectionException $exception) {
            throw new MetrikaException('Нет связи с Яндекс.Метрикой: '.$exception->getMessage(), 0, $exception);
        }

        $payload = $this->decode($response);
        $series = $this->metricSeries($payload);
        $slice = array_slice($series, -$windowMinutes);
        $users = (int) round(array_sum(array_map(fn ($value) => (float) $value, $slice)));

        return [
            'users' => max(0, $users),
            'buckets' => array_values($slice),
            'raw' => $payload,
        ];
    }

    /**
     * @return list<float|int>
     */
    private function metricSeries(array $payload): array
    {
        $totals = $payload['totals'][0] ?? null;
        if (is_array($totals) && $totals !== []) {
            return array_values($totals);
        }

        $metrics = $payload['data'][0]['metrics'][0] ?? null;
        if (is_array($metrics) && $metrics !== []) {
            return array_values($metrics);
        }

        return [];
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(Response $response): array
    {
        if ($response->failed()) {
            $message = data_get($response->json(), 'message')
                ?? data_get($response->json(), 'errors.0.message')
                ?? data_get($response->json(), 'error_description')
                ?? ('HTTP '.$response->status());

            throw new MetrikaException('Яндекс.Метрика: '.$message);
        }

        $json = $response->json();

        return is_array($json) ? $json : [];
    }
}
