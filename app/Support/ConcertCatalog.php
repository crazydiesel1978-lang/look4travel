<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class ConcertCatalog
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function all(): array
    {
        $path = self::storagePath();
        if (is_file($path)) {
            $decoded = json_decode((string) file_get_contents($path), true);
            if (is_array($decoded)) {
                /** @var list<array<string, mixed>> $decoded */
                return array_values($decoded);
            }
        }

        /** @var list<array<string, mixed>> $events */
        $events = config('concerts', []);

        return array_values($events);
    }

    /**
     * @param  list<array<string, mixed>>  $events
     */
    public static function store(array $events): void
    {
        $path = self::storagePath();
        $directory = dirname($path);
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        file_put_contents(
            $path,
            json_encode(array_values($events), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)."\n",
        );
    }

    public static function storagePath(): string
    {
        return storage_path('app/concerts/catalog.json');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function nearest(int $limit = 4): array
    {
        $today = Carbon::today('Europe/Moscow')->toDateString();

        $upcoming = [];
        $undated = [];

        foreach (self::all() as $event) {
            $start = self::resolveStartDate($event);
            if ($start === null) {
                $undated[] = $event;
                continue;
            }
            if ($start < $today) {
                continue;
            }
            $event['_sort_date'] = $start;
            $upcoming[] = $event;
        }

        usort($upcoming, static fn (array $a, array $b): int => ($a['_sort_date'] <=> $b['_sort_date'])
            ?: ((string) ($a['title'] ?? '') <=> (string) ($b['title'] ?? '')));

        $selected = array_slice($upcoming, 0, max(0, $limit));
        if (count($selected) < $limit) {
            $selected = array_merge($selected, array_slice($undated, 0, $limit - count($selected)));
        }

        return array_map(static function (array $event): array {
            unset($event['_sort_date']);

            return $event;
        }, $selected);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(string $slug): ?array
    {
        foreach (self::all() as $event) {
            if (($event['slug'] ?? null) === $slug) {
                return $event;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public static function slugs(): array
    {
        return array_values(array_filter(array_map(
            static fn (array $event): string => (string) ($event['slug'] ?? ''),
            self::all(),
        )));
    }

    /**
     * @return list<string>
     */
    public static function ticketOptions(array $event): array
    {
        $options = [];

        foreach ($event['tickets'] ?? [] as $ticket) {
            $name = trim((string) ($ticket['name'] ?? ''));
            $price = trim((string) ($ticket['price'] ?? ''));
            if ($name === '') {
                continue;
            }

            $options[] = $price !== '' ? $name.' — '.$price : $name;
        }

        return array_values(array_unique($options));
    }

    public static function description(array $event): string
    {
        $parts = [];
        $title = trim((string) ($event['title'] ?? ''));
        $summary = trim(strip_tags((string) ($event['summary'] ?: $event['about'] ?: '')));
        $venue = trim((string) ($event['venue'] ?? ''));
        $dates = trim((string) ($event['dates'] ?? ''));
        $price = trim((string) ($event['price_from'] ?? ''));

        if ($summary !== '') {
            $parts[] = $summary;
        } elseif ($title !== '') {
            $parts[] = $title.': билеты и цены с Look4travel';
        }

        $meta = array_filter([$dates, $venue, $price]);
        if ($meta !== []) {
            $parts[] = implode(' · ', $meta);
        }

        $parts[] = 'Заявка и сопровождение менеджера Look4travel.';

        return Seo::truncate(implode(' ', array_unique($parts)), 180);
    }

    public static function resolveStartDate(array $event): ?string
    {
        $candidates = [
            (string) ($event['dates'] ?? ''),
            (string) ($event['subtitle'] ?? ''),
            (string) ($event['summary'] ?? ''),
            (string) ($event['about'] ?? ''),
            (string) ($event['location'] ?? ''),
            (string) ($event['title'] ?? ''),
            str_replace('-', ' ', (string) ($event['slug'] ?? '')),
        ];

        foreach ($candidates as $candidate) {
            $iso = self::startDateIso($candidate);
            if ($iso !== null) {
                return $iso;
            }
        }

        return null;
    }

    public static function lowestPriceAmount(array $event): ?float
    {
        $candidates = [];

        if (filled($event['price_from'] ?? null)) {
            $candidates[] = self::parsePrice((string) $event['price_from']);
        }

        foreach ($event['tickets'] ?? [] as $ticket) {
            $candidates[] = self::parsePrice((string) ($ticket['price'] ?? ''));
        }

        $candidates = array_values(array_filter($candidates, fn ($value) => $value !== null && $value > 0));

        return $candidates === [] ? null : min($candidates);
    }

    public static function parsePrice(string $raw): ?float
    {
        if (! preg_match('/(\d[\d\s]*)/', $raw, $matches)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $matches[1]) ?? '';

        return $digits === '' ? null : (float) $digits;
    }

    /**
     * Convert Russian date phrases like "2 декабря 2026" / "3–6 декабря 2026" to ISO date (start).
     */
    public static function startDateIso(?string $dates): ?string
    {
        $dates = trim((string) $dates);
        if ($dates === '') {
            return null;
        }

        $months = [
            'января' => '01', 'февраля' => '02', 'марта' => '03', 'апреля' => '04',
            'мая' => '05', 'июня' => '06', 'июля' => '07', 'августа' => '08',
            'сентября' => '09', 'октября' => '10', 'ноября' => '11', 'декабря' => '12',
        ];

        if (preg_match('/(\d{1,2})\s*[–—\-]\s*(\d{1,2})\s+([а-яё]+)\s+(\d{4})/ui', $dates, $m)) {
            $month = $months[mb_strtolower($m[3])] ?? null;
            if ($month) {
                return sprintf('%s-%s-%02d', $m[4], $month, (int) $m[1]);
            }
        }

        if (preg_match('/(\d{1,2})\s+([а-яё]+)\s+(\d{4})/ui', $dates, $m)) {
            $month = $months[mb_strtolower($m[2])] ?? null;
            if ($month) {
                return sprintf('%s-%s-%02d', $m[3], $month, (int) $m[1]);
            }
        }

        if (preg_match('/(\d{1,2})[.\-\/](\d{1,2})[.\-\/](\d{4})/u', $dates, $m)) {
            return sprintf('%s-%02d-%02d', $m[3], (int) $m[2], (int) $m[1]);
        }

        if (preg_match('/(?:^|[^\d])(\d{2})[.\-](\d{2})[.\-](\d{4})(?:[^\d]|$)/u', $dates, $m)) {
            return sprintf('%s-%s-%s', $m[3], $m[2], $m[1]);
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public static function itemListSchema(array $events): array
    {
        $elements = [];
        $position = 1;

        foreach ($events as $event) {
            $slug = (string) ($event['slug'] ?? '');
            if ($slug === '') {
                continue;
            }

            $elements[] = [
                '@type' => 'ListItem',
                'position' => $position,
                'url' => Seo::absolute('/koncerty-i-shou/'.$slug),
                'name' => (string) ($event['title'] ?? $slug),
            ];
            $position++;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => 'Концерты и шоу Look4travel',
            'itemListOrder' => 'https://schema.org/ItemListUnordered',
            'numberOfItems' => count($elements),
            'itemListElement' => $elements,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function eventSchema(array $event): array
    {
        $url = Seo::absolute('/koncerty-i-shou/'.($event['slug'] ?? ''));
        $price = self::lowestPriceAmount($event);
        $startDate = self::resolveStartDate($event);
        $image = Seo::absolute((string) ($event['hero_image'] ?? '/images/logo.png'));

        $locationName = trim((string) ($event['venue'] ?: $event['location'] ?: 'Площадка события'));

        $offers = null;
        if ($price !== null) {
            $offers = [
                '@type' => 'AggregateOffer',
                'url' => $url,
                'priceCurrency' => 'RUB',
                'lowPrice' => number_format($price, 2, '.', ''),
                'availability' => 'https://schema.org/InStock',
                'seller' => [
                    '@type' => 'TravelAgency',
                    'name' => 'Look4travel',
                    'url' => Seo::baseUrl().'/',
                ],
            ];
        }

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => (string) ($event['title'] ?? ''),
            'description' => self::description($event),
            'url' => $url,
            'image' => [$image],
            'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
            'eventStatus' => 'https://schema.org/EventScheduled',
            'startDate' => $startDate,
            'location' => [
                '@type' => 'Place',
                'name' => $locationName,
                'address' => $locationName,
            ],
            'organizer' => [
                '@type' => 'TravelAgency',
                'name' => 'Look4travel',
                'url' => Seo::baseUrl().'/',
            ],
            'offers' => $offers,
            'inLanguage' => 'ru-RU',
        ], fn ($value) => $value !== null && $value !== '' && $value !== []);
    }

    /**
     * @return array<string, mixed>
     */
    public static function productSchema(array $event): array
    {
        $url = Seo::absolute('/koncerty-i-shou/'.($event['slug'] ?? ''));
        $price = self::lowestPriceAmount($event);
        $image = Seo::absolute((string) ($event['hero_image'] ?? '/images/logo.png'));

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => (string) ($event['title'] ?? ''),
            'description' => self::description($event),
            'url' => $url,
            'image' => $image,
            'brand' => [
                '@type' => 'Brand',
                'name' => 'Look4travel',
            ],
            'category' => (string) ($event['category'] ?? 'Концерт'),
            'offers' => $price !== null ? [
                '@type' => 'Offer',
                'url' => $url,
                'priceCurrency' => 'RUB',
                'price' => number_format($price, 2, '.', ''),
                'availability' => 'https://schema.org/InStock',
                'seller' => [
                    '@type' => 'TravelAgency',
                    'name' => 'Look4travel',
                    'url' => Seo::baseUrl().'/',
                ],
            ] : null,
        ], fn ($value) => $value !== null && $value !== '' && $value !== []);
    }
}
