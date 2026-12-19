<?php

namespace App\Services\Infoflot;

use App\Models\SiteSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class InfoflotClient
{
    public function key(): ?string
    {
        $stored = SiteSetting::current()->infoflot_key;

        return filled($stored) ? $stored : config('services.infoflot.key');
    }

    public function configured(): bool
    {
        return filled($this->key());
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function get(string $path, array $query = []): array
    {
        try {
            $response = $this->request()->get($path, $query);
        } catch (ConnectionException $exception) {
            throw new InfoflotException('Infoflot недоступен: '.$exception->getMessage(), 0, $exception);
        }

        return $this->decode($response);
    }

    /**
     * @param  array<string, array<string, mixed>>  $calls
     * @return array<string, array<string, mixed>|null>
     */
    public function pool(array $calls): array
    {
        $key = $this->key();
        if (blank($key)) {
            throw new InfoflotException('Ключ Infoflot не задан.');
        }

        $url = rtrim((string) config('services.infoflot.url'), '/');

        try {
            $responses = Http::pool(function (Pool $pool) use ($calls, $key, $url) {
                foreach ($calls as $name => $call) {
                    $pool->as($name)
                        ->withHeaders(['x-api-key' => $key, 'Accept' => 'application/json'])
                        ->timeout(25)
                        ->acceptJson()
                        ->get($url.$call['path'], $call['query'] ?? []);
                }
            });
        } catch (ConnectionException $exception) {
            throw new InfoflotException('Infoflot недоступен: '.$exception->getMessage(), 0, $exception);
        }

        $decoded = [];
        foreach ($calls as $name => $call) {
            $response = $responses[$name] ?? null;
            if ($response instanceof Throwable) {
                $decoded[$name] = null;

                continue;
            }
            $decoded[$name] = $response instanceof Response && $response->successful()
                ? $response->json()
                : null;
        }

        return $decoded;
    }

    private function request(): PendingRequest
    {
        $key = $this->key();
        if (blank($key)) {
            throw new InfoflotException('Ключ Infoflot не задан.');
        }

        return Http::baseUrl(rtrim((string) config('services.infoflot.url'), '/'))
            ->withHeaders(['x-api-key' => $key, 'Accept' => 'application/json'])
            ->timeout(25)
            ->acceptJson();
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(Response $response): array
    {
        if ($response->failed()) {
            throw new InfoflotException('Infoflot ответил ошибкой '.$response->status().'.');
        }

        $json = $response->json();
        if (! is_array($json)) {
            throw new InfoflotException('Infoflot вернул пустой ответ.');
        }

        return $json;
    }
}
