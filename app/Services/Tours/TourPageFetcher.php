<?php

namespace App\Services\Tours;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class TourPageFetcher
{
    public function get(string $url): string
    {
        $current = $this->guard($url);

        for ($hop = 0; $hop < 4; $hop++) {
            $response = Http::withHeaders($this->headers())
                ->withOptions(['allow_redirects' => false])
                ->timeout(25)
                ->get($current);

            if (in_array($response->status(), [301, 302, 303, 307, 308], true)) {
                $location = $response->header('Location');
                if (! is_string($location) || $location === '') {
                    throw new TourParseException('Страница переадресовывает без адреса.');
                }
                $current = $this->guard($this->resolve($current, $location));

                continue;
            }

            if (! $response->successful()) {
                throw new TourParseException('Страница ответила кодом '.$response->status().'.');
            }

            return $this->body($response);
        }

        throw new TourParseException('Слишком много переадресаций.');
    }

    /**
     * @param  list<string>  $urls
     * @return array<string, string>
     */
    public function getMany(array $urls): array
    {
        $urls = array_values(array_unique(array_filter($urls)));
        $pages = [];

        foreach (array_chunk($urls, 8) as $chunk) {
            $guarded = [];
            foreach ($chunk as $url) {
                try {
                    $guarded[$url] = $this->guard($url);
                } catch (TourParseException) {
                    continue;
                }
            }

            if ($guarded === []) {
                continue;
            }

            $responses = Http::pool(function (Pool $pool) use ($guarded) {
                foreach ($guarded as $key => $url) {
                    $pool->as($key)
                        ->withHeaders($this->headers())
                        ->withOptions(['allow_redirects' => false])
                        ->timeout(20)
                        ->get($url);
                }
            });

            foreach ($guarded as $key => $url) {
                $response = $responses[$key] ?? null;
                if ($response instanceof Response && $response->successful()) {
                    $pages[$key] = $this->body($response);
                }
            }
        }

        return $pages;
    }

    /**
     * @param  list<string>  $urls
     * @return array<string, string>
     */
    public function getImages(array $urls): array
    {
        $urls = array_values(array_unique(array_filter($urls)));
        $images = [];

        foreach (array_chunk($urls, 6) as $chunk) {
            $guarded = [];
            foreach ($chunk as $url) {
                try {
                    $guarded[$url] = $this->guard($url);
                } catch (TourParseException) {
                    continue;
                }
            }

            if ($guarded === []) {
                continue;
            }

            $responses = Http::pool(function (Pool $pool) use ($guarded) {
                foreach ($guarded as $key => $url) {
                    $pool->as($key)
                        ->withHeaders(['User-Agent' => $this->headers()['User-Agent'], 'Accept' => 'image/*'])
                        ->withOptions(['allow_redirects' => false])
                        ->timeout(30)
                        ->get($url);
                }
            });

            foreach ($guarded as $key => $url) {
                $response = $responses[$key] ?? null;
                if (! $response instanceof Response || ! $response->successful()) {
                    continue;
                }
                if (! str_starts_with(strtolower((string) $response->header('Content-Type')), 'image/')) {
                    continue;
                }
                $body = $response->body();
                if ($body !== '' && strlen($body) <= 12_000_000) {
                    $images[$key] = $body;
                }
            }
        }

        return $images;
    }

    public function guard(string $url): string
    {
        $url = trim($url);
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new TourParseException('Нужна обычная ссылка, которая начинается с http:// или https://.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new TourParseException('Ссылка с логином и паролем не подходит.');
        }

        if (in_array($host, ['localhost', '127.0.0.1', '0.0.0.0', '::1'], true) || str_ends_with($host, '.local')) {
            throw new TourParseException('Внутренние адреса разбирать нельзя.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP)
            && ! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            throw new TourParseException('Внутренние адреса разбирать нельзя.');
        }

        return $url;
    }

    /**
     * @return array<string, string>
     */
    private function headers(): array
    {
        return [
            'User-Agent' => 'Look4travelTourBuilder/1.0',
            'Accept' => 'text/html,application/xhtml+xml',
        ];
    }

    private function body(Response $response): string
    {
        $body = $response->body();
        if (strlen($body) > 3_000_000) {
            throw new TourParseException('Страница слишком большая.');
        }

        return $body;
    }

    private function resolve(string $base, string $location): string
    {
        if (preg_match('#^https?://#i', $location)) {
            return $location;
        }

        $parts = parse_url($base);
        $origin = $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

        if (str_starts_with($location, '/')) {
            return $origin.$location;
        }

        $path = $parts['path'] ?? '/';
        $dir = rtrim(str_replace('\\', '/', dirname($path)), '/');

        return $origin.$dir.'/'.$location;
    }
}
