<?php

namespace App\Services\Tourvisor;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TourvisorShortSearchPrice
{
    public function __construct(
        private readonly string $referrer = 'https://look4travel.ru/',
    ) {}

    /**
     * Resolve the first "price from" for a Tourvisor short search code (tvsearch=...).
     *
     * @return array{amount: int, currency: string, label: string, search_url: string}|null
     */
    public function resolve(string $code, bool $useCache = true): ?array
    {
        $code = strtolower(trim($code));
        if ($code === '' || ! preg_match('/^[a-z0-9_-]{3,32}$/', $code)) {
            return null;
        }

        $cacheKey = 'tourvisor.short-price.'.$code;
        if ($useCache) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && isset($cached['amount'], $cached['label'])) {
                return $cached;
            }
        }

        try {
            $resolved = $this->fetchFirstPrice($code);
        } catch (\Throwable $exception) {
            Log::warning('tourvisor.short_price_failed', [
                'code' => $code,
                'message' => $exception->getMessage(),
            ]);

            return null;
        }

        if ($resolved !== null) {
            Cache::put($cacheKey, $resolved, now()->addHours(6));
        }

        return $resolved;
    }

    /**
     * @return array{amount: int, currency: string, label: string, search_url: string}|null
     */
    private function fetchFirstPrice(string $code): ?array
    {
        $headers = [
            'User-Agent' => 'Mozilla/5.0 (compatible; Look4travelBot/1.0)',
            'Referer' => $this->referrer,
            'Origin' => 'https://look4travel.ru',
            'Accept' => 'application/json,text/plain,*/*',
        ];

        $short = Http::withHeaders($headers)
            ->timeout(20)
            ->get('https://tourvisor.ru/api/v1.2/short-urls/'.$code, [
                'referrer' => $this->referrer,
            ]);

        if (! $short->successful()) {
            return null;
        }

        $query = ltrim((string) $short->body(), "?\n\r\t ");
        if ($query === '' || str_starts_with($query, '{') || str_contains(strtolower($query), 'forbidden')) {
            return null;
        }

        parse_str($query, $params);
        if ($params === []) {
            return null;
        }

        $searchQuery = array_filter([
            'datefrom' => $params['s_j_date_from'] ?? null,
            'dateto' => $params['s_j_date_to'] ?? null,
            'nightsfrom' => $params['s_nights_from'] ?? null,
            'nightsto' => $params['s_nights_to'] ?? null,
            'adults' => $params['s_adults'] ?? 2,
            'child' => $params['s_child'] ?? 0,
            'country' => $params['s_country'] ?? null,
            'hotels' => $params['x_hotel_codes'] ?? ($params['s_hotel'] ?? null),
            'departure' => $params['s_flyfrom'] ?? 1,
            'directflight' => $params['s_directflight'] ?? 0,
            'regular' => $params['s_regular'] ?? 0,
            'currency' => $params['s_currency'] ?? 0,
            'meal' => $params['s_meal'] ?? 0,
            'rating' => $params['s_rating'] ?? 0,
            'pricefrom' => 0,
            'priceto' => 0,
            'formmode' => $params['s_form_mode'] ?? 0,
            'pricetype' => 0,
            'referrer' => $this->referrer,
        ], fn ($value) => $value !== null && $value !== '');

        $search = Http::withHeaders($headers)
            ->timeout(30)
            ->get('https://tourvisor.ru/xml/modsearch.php', $searchQuery);

        if (! $search->successful()) {
            return null;
        }

        $requestId = (string) data_get($search->json(), 'result.requestid', '');
        if ($requestId === '' && preg_match('/requestid["\']?\s*[:=]\s*["\']?(\d+)/', $search->body(), $match) === 1) {
            $requestId = $match[1];
        }
        if ($requestId === '') {
            return null;
        }

        $amount = null;
        for ($attempt = 0; $attempt < 6; $attempt++) {
            if ($attempt > 0) {
                usleep(300_000);
            }

            $result = Http::withHeaders($headers)
                ->timeout(30)
                ->get('https://search3.tourvisor.ru/modresult.php', [
                    'requestid' => $requestId,
                    'referrer' => $this->referrer,
                ]);

            if (! $result->successful()) {
                continue;
            }

            $amount = $this->extractMinPrice($result->json() ?? [], $result->body());
            if ($amount !== null) {
                break;
            }
        }

        if ($amount === null || $amount < 1) {
            return null;
        }

        $currencyCode = (string) ($params['s_currency'] ?? '0');
        $currency = $currencyCode === '1' ? '$' : '₽';
        $formatted = number_format($amount, 0, ',', ' ');

        return [
            'amount' => $amount,
            'currency' => $currency,
            'label' => 'от '.$formatted.' '.$currency,
            'search_url' => $this->referrer.'?tvsearch='.$code,
        ];
    }

    /**
     * @param  array<string, mixed>  $json
     */
    private function extractMinPrice(array $json, string $rawBody): ?int
    {
        $min = null;
        $hotels = data_get($json, 'data.block.0.hotel');
        if (is_array($hotels)) {
            foreach ($hotels as $hotel) {
                $price = (int) ($hotel['price'] ?? 0);
                if ($price > 0 && ($min === null || $price < $min)) {
                    $min = $price;
                }
            }
        }

        if ($min !== null) {
            return $min;
        }

        if (preg_match('/"price"\s*:\s*(\d+)/', $rawBody, $match) === 1) {
            return (int) $match[1];
        }

        return null;
    }
}
