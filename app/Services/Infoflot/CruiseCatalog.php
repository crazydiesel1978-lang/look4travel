<?php

namespace App\Services\Infoflot;

use App\Services\Tours\PhotoStore;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class CruiseCatalog
{
    public const HOME_CACHE_KEY = 'infoflot.home.nearest.v5';

    public const PAGE_CACHE_PREFIX = 'infoflot.page.v12.';

    public const CATALOG_CACHE_KEY = 'infoflot.catalog.v1';

    public const BUTTONS_CACHE_KEY = 'infoflot.buttons.v4';

    /**
     * @var list<string>
     */
    public const HOME_BUCKETS = ['china', 'nile', 'visaFree', 'russianGroup'];

    /**
     * @var list<array{title: string, bucket: string, link: array<string, int|string>, query: array<string, int|string>}>
     */
    public const BUTTONS = [
        ['title' => 'Круизы из Китая', 'bucket' => 'china', 'link' => ['type' => 'sea', 'country' => 90], 'query' => ['type' => 'sea', 'startCountry' => 90]],
        ['title' => 'Круизы по Нилу', 'bucket' => 'nile', 'link' => ['type' => 'river', 'river' => 96], 'query' => ['type' => 'river', 'rivers' => 96]],
        ['title' => 'Круизы без визы', 'bucket' => 'visaFree', 'link' => ['visa' => 1], 'query' => ['noVisa' => 1]],
        ['title' => 'Русские группы', 'bucket' => 'russianGroup', 'link' => ['group' => 1], 'query' => ['isRussianGroup' => 1]],
    ];

    private bool $forceRefresh = false;

    /** @var list<array<string, mixed>>|null */
    private ?array $shipsCatalog = null;

    public function __construct(
        private InfoflotClient $client,
        private InfoflotStore $store,
        private PhotoStore $photos,
    ) {}

    /**
     * Warm home + default catalog caches from CLI/scheduler (not from HTTP).
     * Never wipes existing cache before a successful replace.
     *
     * @return array{home: bool, page: bool, buttons: int, ships: int, cruises: int, details: int, seconds: float}
     */
    public function warm(): array
    {
        $started = microtime(true);
        $this->forceRefresh = true;
        $this->shipsCatalog = null;

        $home = ['china' => [], 'nile' => [], 'visaFree' => [], 'russianGroup' => []];
        $page = ['collections' => [], 'banners' => [], 'buttons' => []];
        $ships = 0;
        $cruiseIds = [];
        $details = 0;
        $promos = 0;

        try {
            $home = $this->localizeHome($this->homeNearest());
            $this->store->put(self::HOME_CACHE_KEY, $home, $this->ttl('home'));
            $page = $this->localizePage($this->page([]));
            $this->store->put($this->cacheKey([]), $page, $this->ttl('page'));
            $ships = count($page['ships'] ?? []);
            $promos = $this->refreshPromos();

            $catalog = $this->warmCatalog();
            $cruiseIds = $this->normalizeCruiseIds(array_merge(
                $this->collectSitemapCruiseIds($home, $page),
                array_column($catalog, 'id'),
            ));
            if ($cruiseIds !== []) {
                $this->store->put('infoflot.sitemap.cruise_ids.v1', $cruiseIds, $this->ttl('page'));
            }

            foreach ($cruiseIds as $cruiseId) {
                try {
                    $detail = $this->cruise($cruiseId);
                    $this->store->put('infoflot.cruise.v1.'.$cruiseId, $this->localizeDetail($detail), $this->ttl('cruise'));
                    $details++;
                } catch (InfoflotException) {
                    // Keep previous detail cache if present; skip this id.
                }
                gc_collect_cycles();
            }
        } finally {
            $this->forceRefresh = false;
            $this->shipsCatalog = null;
        }

        return [
            'home' => ($home['china'] ?? []) !== [] && ($home['nile'] ?? []) !== [] && ($home['visaFree'] ?? []) !== [] && ($home['russianGroup'] ?? []) !== [],
            'page' => ($page['collections'] ?? []) !== [] || ($page['banners'] ?? []) !== [],
            'buttons' => count($page['buttons'] ?? []),
            'ships' => $ships,
            'cruises' => count($cruiseIds),
            'details' => $details,
            'promos' => $promos,
            'seconds' => round(microtime(true) - $started, 1),
        ];
    }

    /**
     * Promo cards for the cruises page. Filled by infoflot:refresh, never from HTTP.
     *
     * @return list<array{ids: string, title: string, text: string, count: int}>
     */
    public function promos(): array
    {
        $cached = $this->store->get('infoflot.promos.v1');

        return is_array($cached) ? array_values(array_filter($cached, 'is_array')) : [];
    }

    /**
     * Public cruise detail IDs for /sitemap.xml (cache only, no live Infoflot).
     *
     * @return list<int>
     */
    public function sitemapCruiseIds(): array
    {
        $cached = $this->store->get('infoflot.sitemap.cruise_ids.v1');
        if (is_array($cached)) {
            return $this->normalizeCruiseIds($cached);
        }

        $home = $this->store->get(self::HOME_CACHE_KEY);
        $page = $this->store->get($this->cacheKey([]));
        $ids = $this->collectSitemapCruiseIds(
            is_array($home) ? $home : [],
            is_array($page) ? $page : [],
        );

        if ($ids !== []) {
            $this->store->put('infoflot.sitemap.cruise_ids.v1', $ids, $this->ttl('page'));
        }

        return $ids;
    }

    /**
     * @param  array<string, mixed>  $home
     * @param  array<string, mixed>  $page
     * @return list<int>
     */
    private function collectSitemapCruiseIds(array $home, array $page): array
    {
        $raw = [];

        foreach (self::HOME_BUCKETS as $bucket) {
            foreach ($home[$bucket] ?? [] as $card) {
                if (is_array($card)) {
                    $raw[] = $card['id'] ?? null;
                }
            }
        }

        foreach ($page['banners'] ?? [] as $card) {
            if (is_array($card)) {
                $raw[] = $card['id'] ?? null;
            }
        }

        foreach ($page['collections'] ?? [] as $collection) {
            if (! is_array($collection)) {
                continue;
            }
            foreach ($collection['items'] ?? [] as $card) {
                if (is_array($card)) {
                    $raw[] = $card['id'] ?? null;
                }
            }
        }

        return $this->normalizeCruiseIds($raw);
    }

    /**
     * @param  list<mixed>  $ids
     * @return list<int>
     */
    private function normalizeCruiseIds(array $ids): array
    {
        $normalized = [];
        foreach ($ids as $id) {
            $value = (int) $id;
            if ($value > 0) {
                $normalized[$value] = $value;
            }
        }

        $list = array_values($normalized);
        sort($list);

        return $list;
    }

    /**
     * @return array{china: list<array<string, mixed>>, nile: list<array<string, mixed>>, visaFree: list<array<string, mixed>>, russianGroup: list<array<string, mixed>>}
     */
    public function homeNearest(): array
    {
        $empty = ['china' => [], 'nile' => [], 'visaFree' => [], 'russianGroup' => []];
        $cached = $this->store->get(self::HOME_CACHE_KEY);
        $cachedOk = is_array($cached)
            && ($cached['china'] ?? []) !== []
            && ($cached['nile'] ?? []) !== []
            && ($cached['visaFree'] ?? []) !== []
            && ($cached['russianGroup'] ?? []) !== [];

        if (! $this->forceRefresh && $cachedOk) {
            return $cached;
        }

        if (! $this->canFetchLive()) {
            return $cachedOk
                ? $cached
                : $empty;
        }

        $queries = [];
        $calls = [];
        foreach (self::BUTTONS as $button) {
            $bucket = (string) $button['bucket'];
            $queries[$bucket] = ['limit' => 12, 'sort' => 'date'] + $button['query'];
            $calls[$bucket] = ['path' => '/cruises', 'query' => $queries[$bucket]];
        }

        try {
            $payload = $this->client->pool($calls);
        } catch (InfoflotException) {
            return $cachedOk ? $cached : $empty;
        }

        $page = [];
        foreach (self::HOME_BUCKETS as $bucket) {
            $page[$bucket] = $this->nearestCards(
                $this->cruiseList($payload[$bucket] ?? null, $queries[$bucket]),
                4,
                $bucket,
            );
        }

        if (collect(self::HOME_BUCKETS)->every(fn (string $bucket): bool => ($page[$bucket] ?? []) !== [])) {
            $this->store->put(self::HOME_CACHE_KEY, $page, $this->ttl('home'));

            return $page;
        }

        return $cachedOk ? $cached : ($page ?? $empty);
    }

    /**
     * Infoflot иногда отвечает 500 на отдельные морские выдачи.
     * Если общий запрос не удался, собираем страницу по одному круизу и пропускаем битые записи.
     *
     * @param  array<string, mixed>|null  $payload
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>|null
     */
    private function cruiseList(?array $payload, array $query): ?array
    {
        if (is_array($payload)) {
            return $payload;
        }

        $limit = max(1, (int) ($query['limit'] ?? 12));
        $page = max(1, (int) ($query['page'] ?? 1));
        $items = [];
        $total = null;
        $cursor = (($page - 1) * $limit) + 1;
        $scanned = 0;
        $maxScan = $limit + 8;

        while (count($items) < $limit && $scanned < $maxScan) {
            $scanned++;
            try {
                $chunk = $this->client->get('/cruises', array_merge($query, [
                    'limit' => 1,
                    'page' => $cursor,
                ]));
            } catch (InfoflotException) {
                $cursor++;

                continue;
            }

            $total = (int) ($chunk['pagination']['records']['total'] ?? $total ?? 0);
            $row = $chunk['data'][0] ?? null;
            if (! is_array($row)) {
                break;
            }

            $items[] = $row;
            $cursor++;
            if ($total > 0 && $cursor > $total) {
                break;
            }
        }

        if ($items === []) {
            return null;
        }

        $records = $total ?? count($items);

        return [
            'data' => $items,
            'pagination' => [
                'records' => ['total' => $records],
                'pages' => ['total' => max(1, (int) ceil($records / $limit))],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>|null  $payload
     * @return list<array<string, mixed>>
     */
    private function nearestCards(?array $payload, int $limit, ?string $direction = null): array
    {
        $cards = [];
        foreach ($payload['data'] ?? [] as $cruise) {
            if (! is_array($cruise)) {
                continue;
            }
            $card = $this->card($cruise);
            if ($card['price'] === null) {
                continue;
            }
            if ($direction !== null) {
                $card['direction'] = $direction;
            }
            $cards[] = $card;
            if (count($cards) === $limit) {
                break;
            }
        }

        return $cards;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function page(array $filters): array
    {
        $filters = $this->clean($filters);
        if ($filters !== [] && ! $this->inScope($filters)) {
            $filters = [];
        }
        $searching = $filters !== [];
        $cacheKey = $this->cacheKey($filters);

        // Daytime search uses the nightly local snapshot, not a previously cached live API page.
        if ($searching && ! $this->forceRefresh && ! $this->canFetchLive() && ! $this->canFetchSearchLive()) {
            return $this->withDepartureCities($this->localSearchPage($filters), $filters);
        }

        $cached = $this->store->get($cacheKey);
        if (! $this->forceRefresh && is_array($cached)) {
            $cached['buttons'] = $this->buttons();
            $cached['ships'] = $this->showcaseShips($cached);

            return $this->withDepartureCities($cached, $filters);
        }

        $empty = [
            'searching' => $searching,
            'filters' => $filters,
            'cities' => is_array($cached) ? ($cached['cities'] ?? []) : [],
            'banners' => [],
            'destinations' => [],
            'collections' => [],
            'results' => $searching ? ['loaded' => false, 'total' => 0, 'items' => [], 'page' => 1, 'pages' => 1] : null,
            'buttons' => $this->buttons(),
            'ships' => $this->showcaseShips(is_array($cached) ? $cached : []),
        ];

        // Default catalog: HTTP serves cache only.
        if (! $searching && ! $this->canFetchLive()) {
            if (is_array($cached)) {
                $cached['buttons'] = $empty['buttons'];
                $cached['ships'] = $this->showcaseShips($cached);

                return $this->withDepartureCities($cached, $filters);
            }

            return $this->withDepartureCities([
                'searching' => false,
                'filters' => $filters,
                'cities' => [],
                'banners' => [],
                'destinations' => [],
                'collections' => [],
                'results' => null,
                'buttons' => $empty['buttons'],
                'ships' => $empty['ships'],
            ], $filters);
        }

        try {
            $page = $this->load($filters, $searching);
        } catch (InfoflotException) {
            if (is_array($cached)) {
                $cached['buttons'] = $this->buttons();
                $cached['ships'] = $this->showcaseShips($cached);

                return $this->withDepartureCities($cached, $filters);
            }

            return $this->withDepartureCities($empty, $filters);
        }

        $complete = $searching
            ? ($page['results']['loaded'] ?? false) === true
            : ($page['catalogLoaded'] ?? false) === true;
        if ($complete) {
            $this->store->put(
                $cacheKey,
                $page,
                $searching ? $this->ttl('search') : $this->ttl('page'),
            );
        } elseif (is_array($cached) && ! $searching) {
            $cached['buttons'] = $this->buttons();
            $cached['ships'] = $this->showcaseShips($cached);

            return $this->withDepartureCities($cached, $filters);
        }

        $page['buttons'] = $this->buttons();
        $page['ships'] = $this->showcaseShips($page);

        return $this->withDepartureCities($page, $filters);
    }

    /**
     * @param  array<string, mixed>  $page
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function withDepartureCities(array $page, array $filters): array
    {
        $cards = $this->cardsFromPage($page);
        if ($cards === []) {
            $showcase = $this->store->get($this->cacheKey([]));
            $cards = $this->cardsFromPage(is_array($showcase) ? $showcase : []);
        }

        $page['cities'] = $this->citiesFromCards($cards, $filters);
        if (($page['ships'] ?? []) === []) {
            $page['ships'] = $this->showcaseShips(['collections' => [['items' => $cards]]]);
        }

        return $page;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function load(array $filters, bool $searching): array
    {
        $calls = [];

        if ($searching) {
            $calls['results'] = ['path' => '/cruises', 'query' => $this->searchQuery($filters)];
        } else {
            foreach (self::BUTTONS as $index => $button) {
                $calls['c'.$index] = [
                    'path' => '/cruises',
                    'query' => ['limit' => 12, 'sort' => 'date'] + $button['query'],
                ];
            }
        }

        $payload = $this->client->pool($calls);
        foreach ($calls as $name => $call) {
            if (($call['path'] ?? '') === '/cruises') {
                $payload[$name] = $this->cruiseList($payload[$name] ?? null, $call['query'] ?? []);
            }
        }
        $catalogLoaded = false;
        if (! $searching) {
            foreach (self::BUTTONS as $index => $button) {
                if (is_array($payload['c'.$index] ?? null)) {
                    $catalogLoaded = true;
                    break;
                }
            }
        }

        $collections = $searching ? [] : $this->collections($payload);

        return [
            'searching' => $searching,
            'filters' => $filters,
            'cities' => [],
            'banners' => $searching ? [] : $this->bannersFromCollections($collections),
            'destinations' => [],
            'collections' => $collections,
            'results' => $searching ? $this->results($payload['results'] ?? null, $filters) : null,
            'catalogLoaded' => $catalogLoaded,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function cruise(int $id): array
    {
        $cacheKey = 'infoflot.cruise.v1.'.$id;
        $cached = $this->store->get($cacheKey);
        if (! $this->forceRefresh && is_array($cached)) {
            return $cached;
        }

        if (! $this->canFetchLive()) {
            if (is_array($cached)) {
                return $cached;
            }

            throw new InfoflotException('Круиз не найден.');
        }

        try {
            $payload = $this->client->get('/cruises/'.$id);
        } catch (InfoflotException $exception) {
            if (is_array($cached)) {
                return $cached;
            }

            throw $exception;
        }

        if (! isset($payload['id'])) {
            if (is_array($cached)) {
                return $cached;
            }

            throw new InfoflotException('Круиз не найден.');
        }

        $card = $this->card($payload);
        $ship = is_array($payload['ship'] ?? null) ? $payload['ship'] : [];
        $extra = $this->cruiseExtra((int) $payload['id'], $ship['id'] ?? null);
        $shipFull = is_array($extra['ship'] ?? null) ? $extra['ship'] : [];
        $photos = [];
        foreach ($shipFull['cabinTypes'] ?? [] as $type) {
            if (! is_array($type) || ! isset($type['id'])) {
                continue;
            }
            $list = [];
            foreach (is_array($type['photos'] ?? null) ? $type['photos'] : [] as $photo) {
                $url = $this->url($photo);
                if ($url !== null) {
                    $list[] = $url;
                }
            }
            if ($list !== []) {
                $photos[(int) $type['id']] = $list;
            }
        }

        $item = $card + [
            'description' => $this->plain($payload['description'] ?? '', 700),
            'include' => $this->plain($payload['include'] ?? '', 500),
            'routeFull' => (string) ($payload['route'] ?: $card['route']),
            'daysCount' => filled($payload['days'] ?? null) ? (int) $payload['days'] : null,
            'freeCabins' => filled($payload['freeCabins'] ?? null) ? (int) $payload['freeCabins'] : null,
            'shipBrand' => $this->plain($ship['operatorBrandName'] ?? ($shipFull['operatorBrandName'] ?? ''), 80) ?: null,
            'shipOperator' => $this->plain($shipFull['operatorName'] ?? ($ship['operatorName'] ?? ''), 100) ?: null,
            'shipType' => $this->plain($shipFull['typeName'] ?? ($ship['typeName'] ?? ''), 60) ?: null,
            'shipText' => $this->shipText($shipFull),
            'shipPhotos' => $this->shipPhotos($shipFull),
            'shipSpecs' => $this->shipSpecs($shipFull),
            'decks' => collect($shipFull['decks'] ?? $ship['decks'] ?? [])->pluck('name')->filter()->take(18)->values()->all(),
            'stops' => $this->fillCities($this->stops($payload['timetable'] ?? [])),
            'included' => $this->priceItems($payload['includedInPrice']['items'] ?? []),
            'excluded' => $this->priceItems($payload['notIncludedInPrice']['items'] ?? []),
            'cabins' => $this->cabins(is_array($extra['cabins'] ?? null) ? $extra['cabins'] : [], $photos),
            'schemes' => $this->schemes(is_array($extra['cabins'] ?? null) ? $extra['cabins'] : [], $shipFull),
        ];

        if ($this->forceRefresh) {
            $item = $this->localizeDetail($item);
        }

        $this->store->put($cacheKey, $item, $this->ttl('cruise'));

        return $item;
    }

    /**
     * @return array{lead: list<string>, sections: list<array{title: string, paragraphs: list<string>}>}|null
     */
    private function shipText(array $ship): ?array
    {
        $html = trim((string) ($ship['descriptionBig'] ?? ''));
        if (trim(strip_tags($html)) === '') {
            $html = trim((string) ($ship['description'] ?? ''));
        }

        $parsed = $this->parseShipDescription($html, 8000);
        if ($parsed['lead'] === [] && $parsed['sections'] === []) {
            return null;
        }

        return $parsed;
    }

    /**
     * @return array{lead: list<string>, sections: list<array{title: string, paragraphs: list<string>}>}
     */
    private function parseShipDescription(string $html, int $limit): array
    {
        if (trim(strip_tags($html)) === '') {
            return ['lead' => [], 'sections' => []];
        }

        $text = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('#<\s*br\s*/?\s*>#iu', "\n", $text) ?? $text;
        $text = preg_replace('#</\s*(p|div|h[1-6]|li|tr|section|article)\s*>#iu', "\n\n", $text) ?? $text;
        $text = preg_replace('#<\s*h[1-6][^>]*>#iu', "\n\n", $text) ?? $text;
        $text = strip_tags($text);
        $text = str_replace("\u{00A0}", ' ', $text);
        $text = preg_replace("/[ \t]+/u", ' ', $text) ?? $text;
        $text = preg_replace("/\n{3,}/u", "\n\n", $text) ?? $text;
        $text = trim($text);

        // ".РАЗМЕЩЕНИЕДля" / ". ДЛЯ ДЕТЕЙНа" / ") РАЗВЛЕЧЕНИЯ И УСЛУГИ На"
        $text = preg_replace(
            '/([.!?…»)])(\s*)(([А-ЯЁ]{3,}(?:\s+[А-ЯЁ]+){0,6}))(?=(?:[А-ЯЁ][а-яё])|(?:\s+[А-ЯЁ][а-яё])|(?:\s+[а-яё]))/u',
            "$1\n\n$3\n\n",
            $text
        ) ?? $text;

        if (mb_strlen($text) > $limit) {
            $text = Str::limit($text, $limit, '');
        }

        $blocks = preg_split("/\n{2,}/u", $text) ?: [];
        $blocks = array_values(array_filter(array_map(
            static fn (string $block): string => trim($block),
            $blocks
        ), static fn (string $block): bool => $block !== ''));

        $lead = [];
        $sections = [];
        $current = null;

        foreach ($blocks as $block) {
            if ($this->isShipHeading($block)) {
                if ($current !== null) {
                    $sections[] = $current;
                }
                $current = [
                    'title' => $this->normalizeShipHeading($block),
                    'paragraphs' => [],
                ];

                continue;
            }

            if (preg_match('/^([А-ЯЁ]{3,}(?:\s+[А-ЯЁ]+){0,6})(?=(?:[А-ЯЁ][а-яё])|(?:\s+[А-ЯЁ][а-яё])|(?:\s+[а-яё]))/u', $block, $match) === 1) {
                if ($current !== null) {
                    $sections[] = $current;
                }

                $title = $match[1];
                $rest = trim(mb_substr($block, mb_strlen($title)));
                $current = [
                    'title' => $this->normalizeShipHeading($title),
                    'paragraphs' => $rest !== '' ? [$rest] : [],
                ];

                continue;
            }

            if ($current === null) {
                $lead[] = $block;
            } else {
                $current['paragraphs'][] = $block;
            }
        }

        if ($current !== null) {
            $sections[] = $current;
        }

        $sections = array_values(array_filter(
            $sections,
            static fn (array $section): bool => $section['title'] !== '' && $section['paragraphs'] !== []
        ));

        return [
            'lead' => array_values($lead),
            'sections' => $sections,
        ];
    }

    private function isShipHeading(string $block): bool
    {
        $block = trim($block);
        $length = mb_strlen($block);
        if ($length < 3 || $length > 48) {
            return false;
        }

        if (preg_match('/[а-яёa-z]/u', $block) === 1) {
            return false;
        }

        $letters = preg_replace('/[^А-ЯЁа-яёA-Za-z]/u', '', $block) ?? '';
        if ($letters === '' || mb_strlen($letters) < 3) {
            return false;
        }

        return preg_match('/[А-ЯЁ]{3,}/u', $block) === 1;
    }

    private function normalizeShipHeading(string $title): string
    {
        $title = trim(preg_replace('/\s+/u', ' ', $title) ?? $title);

        return mb_strtoupper($title, 'UTF-8');
    }

    /**
     * @return list<array{url: string, text: string}>
     */
    private function shipPhotos(array $ship): array
    {
        $photos = [];
        foreach (is_array($ship['photos'] ?? null) ? $ship['photos'] : [] as $photo) {
            $url = $this->url(is_array($photo) ? ($photo['filename'] ?? $photo) : $photo);
            if ($url === null) {
                continue;
            }
            $photos[] = [
                'url' => $url,
                'text' => $this->plain(is_array($photo) ? ($photo['description'] ?? '') : '', 80),
            ];
        }

        return $photos;
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    private function shipSpecs(array $ship): array
    {
        $raw = is_array($ship['techSpecifications'] ?? null) ? $ship['techSpecifications'] : [];
        $specs = [];
        foreach ([
            'length' => 'Длина',
            'width' => 'Ширина',
            'passengers' => 'Пассажиров',
            'decks' => 'Палуб',
        ] as $key => $label) {
            $value = $raw[$key] ?? null;
            if (! is_numeric($value) || (float) $value <= 0) {
                continue;
            }
            $number = (float) $value;
            $formatted = fmod($number, 1.0) === 0.0
                ? number_format($number, 0, ',', ' ')
                : rtrim(rtrim(number_format($number, 1, ',', ' '), '0'), ',');
            if (in_array($key, ['length', 'width'], true)) {
                $formatted .= ' м';
            }
            $specs[] = ['label' => $label, 'value' => $formatted];
        }

        return $specs;
    }

    /**
     * @return array<string, array<string, mixed>|null>
     */
    private function cruiseExtra(int $id, mixed $shipId): array
    {
        $calls = [
            'cabins' => ['path' => '/cruises/'.$id.'/cabins', 'query' => []],
        ];
        if (filled($shipId)) {
            $calls['ship'] = ['path' => '/ships/'.$shipId, 'query' => []];
        }

        try {
            return $this->client->pool($calls);
        } catch (InfoflotException) {
            return [];
        }
    }

    /**
     * @param  array<int, mixed>  $timetable
     * @return list<array{day: int, date: ?string, place: string, arrival: ?string, departure: ?string, cityId: ?int, text: string, photos: list<string>, excursions: list<array{name: string, text: string}>}>
     */
    private function stops(array $timetable): array
    {
        $stops = [];
        foreach (array_values($timetable) as $index => $stop) {
            if (! is_array($stop)) {
                continue;
            }
            $arrival = filled($stop['dateArrival'] ?? null) ? Carbon::parse($stop['dateArrival']) : null;
            $departure = filled($stop['dateDeparture'] ?? null) ? Carbon::parse($stop['dateDeparture']) : null;
            $hideTime = (bool) ($stop['hideTime'] ?? false);
            $arrivalTime = $hideTime ? null : $arrival?->format('H:i');
            $departureTime = $hideTime ? null : $departure?->format('H:i');
            if ($arrivalTime === '00:00' && $departureTime === '23:59') {
                $arrivalTime = null;
                $departureTime = null;
            }
            $cityId = $stop['city']['id'] ?? $stop['cityId'] ?? null;
            $stops[] = [
                'day' => $index + 1,
                'date' => ($stop['hideDate'] ?? false) ? null : $this->whenLabel($arrival ?? $departure),
                'place' => (string) ($stop['place'] ?: ($stop['city']['name'] ?? 'День на борту')),
                'arrival' => $arrivalTime,
                'departure' => $departureTime,
                'cityId' => filled($cityId) ? (int) $cityId : null,
                'text' => $this->plain($stop['description'] ?? '', 900),
                'photos' => $this->photoList($stop['cityImages'] ?? []),
                'excursions' => $this->excursions($stop['excursions'] ?? []),
            ];
        }

        return $stops;
    }

    /**
     * @param  list<array<string, mixed>>  $stops
     * @return list<array<string, mixed>>
     */
    private function fillCities(array $stops): array
    {
        $calls = [];
        foreach ($stops as $stop) {
            if ($stop['text'] !== '' || $stop['cityId'] === null) {
                continue;
            }
            $calls['c'.$stop['cityId']] = ['path' => '/cities/'.$stop['cityId'], 'query' => []];
        }
        if ($calls === []) {
            return $stops;
        }

        try {
            $payload = $this->client->pool($calls);
        } catch (InfoflotException) {
            return $stops;
        }

        foreach ($stops as $index => $stop) {
            $city = $payload['c'.($stop['cityId'] ?? '')] ?? null;
            if (! is_array($city)) {
                continue;
            }
            if ($stop['text'] === '') {
                $stops[$index]['text'] = $this->plain($city['description'] ?? '', 700);
            }
            if ($stop['photos'] === []) {
                $photos = $this->photoList($city['photos'] ?? []);
                $photo = $this->url($city['photo'] ?? null);
                $stops[$index]['photos'] = $photos !== [] ? $photos : ($photo !== null ? [$photo] : []);
            }
        }

        return $stops;
    }

    /**
     * @return list<array{name: string, text: string}>
     */
    private function excursions(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        $lines = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $name = $this->plain($item['name'] ?? '', 90);
            if ($name === '') {
                continue;
            }
            $lines[] = ['name' => $name, 'text' => $this->plain($item['description'] ?? '', 180)];
            if (count($lines) === 4) {
                break;
            }
        }

        return $lines;
    }

    /**
     * @return list<string>
     */
    private function photoList(mixed $photos): array
    {
        if (! is_array($photos)) {
            return [];
        }

        $urls = [];
        foreach ($photos as $photo) {
            $url = $this->url($photo);
            if ($url !== null) {
                $urls[] = $url;
            }
            if (count($urls) === 3) {
                break;
            }
        }

        return $urls;
    }

    /**
     * @param  array<int, mixed>  $items
     * @return list<string>
     */
    private function priceItems(array $items): array
    {
        $lines = [];
        foreach ($items as $item) {
            $text = $this->plain(is_array($item) ? ($item['title'] ?? '') : $item, 180);
            if ($text !== '') {
                $lines[] = $text;
            }
            if (count($lines) === 10) {
                break;
            }
        }

        return $lines;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<int, list<string>>  $photos
     * @return list<array{name: string, text: string, price: ?int, photo: ?string, photos: list<string>, services: list<string>}>
     */
    private function cabins(array $payload, array $photos): array
    {
        $cabins = [];
        foreach ($payload['prices'] ?? [] as $typeId => $row) {
            if (! is_array($row) || blank($row['type_name'] ?? null)) {
                continue;
            }
            $rub = $row['prices']['main_bottom_currencies']['rub'] ?? null;
            $gallery = $photos[(int) $typeId] ?? [];
            $cabins[] = [
                'name' => $this->plain($row['type_name'], 80),
                'text' => $this->plain($row['type_description'] ?? '', 500),
                'price' => is_numeric($rub) && (float) $rub > 0 ? (int) round((float) $rub) : null,
                'photo' => $gallery[0] ?? null,
                'photos' => $gallery,
                'services' => $this->cabinServices($row['services'] ?? []),
            ];
        }

        usort($cabins, fn (array $left, array $right): int => ($left['price'] ?? PHP_INT_MAX) <=> ($right['price'] ?? PHP_INT_MAX));

        return $cabins;
    }

    /**
     * @return list<string>
     */
    private function cabinServices(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        $lines = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $name = $this->plain($item['name'] ?? '', 80);
            if ($name === '') {
                continue;
            }
            $lines[] = $name;
            if (count($lines) === 12) {
                break;
            }
        }

        return $lines;
    }

    /**
     * @param  array<string, mixed>  $cabins
     * @param  array<string, mixed>  $ship
     * @return list<string>
     */
    private function schemes(array $cabins, array $ship): array
    {
        $urls = [];
        foreach ([$cabins['svgScheme'] ?? null, $ship['svgScheme'] ?? null] as $scheme) {
            $url = $this->url($scheme);
            if ($url !== null) {
                $urls[] = $url;
            }
        }
        foreach ($ship['schemes'] ?? [] as $scheme) {
            $url = $this->url($scheme);
            if ($url !== null) {
                $urls[] = $url;
            }
        }
        if ($urls === []) {
            foreach ($ship['files'] ?? [] as $file) {
                if (! is_array($file)) {
                    continue;
                }
                $name = mb_strtolower((string) ($file['name'] ?? ''));
                $url = $this->url($file['path'] ?? null);
                if ($url !== null && preg_match('/deck|plan|scheme|схем|палуб|船图/u', $name) === 1) {
                    $urls[] = $url;
                }
            }
        }

        return array_values(array_unique($urls));
    }

    private function url(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = $value['url'] ?? $value['filename'] ?? $value['path'] ?? null;
        }
        if (! is_string($value) || preg_match('#^https?://#i', $value) !== 1) {
            return null;
        }

        return $value;
    }

    private function plain(mixed $value, int $limit): string
    {
        $text = html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', $text)) ?? '');

        return $text === '' ? '' : Str::limit($text, $limit);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function searchQuery(array $filters): array
    {
        [$nightsMin, $nightsMax] = match ($filters['nights'] ?? '') {
            '1-4' => [1, 4],
            '5-8' => [5, 8],
            '9-14' => [9, 14],
            '15+' => [15, 40],
            default => [null, null],
        };

        return array_filter([
            'limit' => 12,
            'page' => $filters['page'] ?? null,
            'sort' => 'date',
            'type' => $this->infoflotType($filters),
            'startCity' => $filters['city'] ?? null,
            'startCountry' => $filters['country'] ?? null,
            'operator' => $filters['operator'] ?? null,
            'ship' => $filters['ship'] ?? null,
            'isRussianGroup' => $filters['group'] ?? null,
            'noVisa' => $filters['visa'] ?? null,
            'dateStartFrom' => $filters['from'] ?? null,
            'dateStartTo' => $filters['to'] ?? null,
            'nightsMin' => $nightsMin,
            'nightsMax' => $nightsMax,
            'popularRoutes' => $filters['route'] ?? null,
            'rivers' => $filters['river'] ?? null,
            'regions' => $filters['region'] ?? null,
            'suggestions' => $filters['promo'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function cacheKey(array $filters): string
    {
        return self::PAGE_CACHE_PREFIX.md5(json_encode($filters) ?: '');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function inScope(array $filters): bool
    {
        foreach (['operator', 'route', 'region', 'promo'] as $blocked) {
            if (! empty($filters[$blocked])) {
                return false;
            }
        }

        $country = (string) ($filters['country'] ?? '');
        $river = (string) ($filters['river'] ?? '');
        $type = (string) ($filters['type'] ?? '');
        $allowed = ['sea', 'seaAsOnMainSite', 'river', 'riverAsOnMainSite', 'riverForeign', 'riverForeignAsOnMainSite'];

        if ($type !== '' && ! in_array($type, $allowed, true)) {
            return false;
        }

        if ($type === '' && $country === '' && $river === '') {
            return array_diff_key($filters, array_flip(['page'])) !== [];
        }

        $sea = in_array($type, ['sea', 'seaAsOnMainSite'], true) || ($type === '' && $country !== '');
        if ($sea && $river !== '') {
            return false;
        }

        if ($country !== '' && ! $sea && $type !== '') {
            return false;
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $page
     * @return list<array<string, mixed>>
     */
    private function cardsFromPage(array $page): array
    {
        $cards = [];
        foreach ($page['banners'] ?? [] as $card) {
            if (is_array($card)) {
                $cards[] = $card;
            }
        }
        foreach ($page['collections'] ?? [] as $collection) {
            foreach (($collection['items'] ?? []) as $card) {
                if (is_array($card)) {
                    $cards[] = $card;
                }
            }
        }
        foreach (($page['results']['items'] ?? []) as $card) {
            if (is_array($card)) {
                $cards[] = $card;
            }
        }

        return $cards;
    }

    /**
     * @param  list<array<string, mixed>>  $cards
     * @param  array<string, mixed>  $filters
     * @return list<array{id: int, name: string}>
     */
    private function citiesFromCards(array $cards, array $filters): array
    {
        $hasTab = ($filters['type'] ?? '') !== '' || ($filters['river'] ?? '') !== '' || ($filters['country'] ?? '') !== '';
        $tab = $hasTab ? $this->showcaseTab($filters) : '';
        $cities = [];

        foreach ($cards as $card) {
            $id = (int) ($card['cityId'] ?? 0);
            $name = trim((string) ($card['city'] ?? ''));
            if ($id < 1 || $name === '') {
                continue;
            }
            $direction = (string) ($card['direction'] ?? '');
            if ($tab !== '' && $direction !== '' && $direction !== $tab) {
                continue;
            }
            $cities[$id] = ['id' => $id, 'name' => $name];
        }

        return collect($cities)->sortBy('name', SORT_NATURAL)->values()->all();
    }

    /**
     * @param  array<string, mixed>  $page
     * @return list<array{id: string, name: string, count: int, ships: list<array{id: int, name: string}>}>
     */
    private function showcaseShips(array $page): array
    {
        $ships = [];
        foreach ($this->cardsFromPage($page) as $card) {
            $id = (int) ($card['shipId'] ?? 0);
            $name = trim((string) ($card['ship'] ?? ''));
            if ($id < 1 || $name === '') {
                continue;
            }
            $ships[$id] = ['id' => $id, 'name' => $name];
        }

        if ($ships === []) {
            $showcase = $this->store->get($this->cacheKey([]));
            if (is_array($showcase) && $showcase !== $page) {
                return $this->showcaseShips($showcase);
            }

            return [];
        }

        $list = collect($ships)->sortBy(fn (array $ship) => mb_strtolower($ship['name']), SORT_NATURAL)->values()->all();

        return [[
            'id' => 'showcase',
            'name' => 'Лайнеры',
            'count' => count($list),
            'ships' => $list,
        ]];
    }

    /**
     * @param  list<array{title: string, link: array<string, int|string>, count: int, items: list<array<string, mixed>>}>  $collections
     * @return list<array<string, mixed>>
     */
    private function bannersFromCollections(array $collections): array
    {
        $cards = [];
        $seen = [];
        foreach ($collections as $collection) {
            foreach ($collection['items'] ?? [] as $card) {
                if (! is_array($card) || empty($card['photo']) || empty($card['price'])) {
                    continue;
                }
                $id = (int) ($card['id'] ?? 0);
                if ($id < 1 || isset($seen[$id])) {
                    continue;
                }
                $seen[$id] = true;
                if (mb_strlen((string) ($card['title'] ?? '')) > 48) {
                    $card['title'] = $card['ship'] ?: Str::limit((string) $card['title'], 48);
                }
                $cards[] = $card;
                if (count($cards) === 7) {
                    return $cards;
                }
            }
        }

        return $cards;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function clean(array $filters): array
    {
        $clean = [];
        foreach (['type', 'city', 'country', 'operator', 'group', 'visa', 'from', 'to', 'nights', 'route', 'river', 'region', 'promo', 'adults', 'month', 'destination', 'page'] as $key) {
            $value = $filters[$key] ?? null;
            if (is_string($value)) {
                $value = trim($value);
            }
            if ($value !== null && $value !== '' && $value !== '0') {
                $clean[$key] = $value;
            }
        }

        if (isset($clean['promo']) && preg_match('/^\d+(,\d+)*$/', (string) $clean['promo']) !== 1) {
            unset($clean['promo']);
        }

        $shipIds = $this->shipIds($filters['ship'] ?? null);
        if ($shipIds !== []) {
            $clean['ship'] = implode(',', $shipIds);
        }

        $destination = (string) ($clean['destination'] ?? '');
        unset($clean['destination']);
        if (preg_match('/^(route|river|country|region)-(\d+)$/', $destination, $match) === 1) {
            unset($clean['route'], $clean['river'], $clean['country'], $clean['region']);
            $clean[$match[1]] = $match[2];
            if ($match[1] === 'country' || $match[1] === 'region') {
                $clean['type'] = $clean['type'] ?? 'sea';
            }
        }

        $month = (string) ($clean['month'] ?? '');
        unset($clean['month']);
        if (preg_match('/^\d{4}-\d{2}$/', $month) === 1 && blank($clean['from'] ?? null)) {
            $clean['from'] = $month.'-01';
            $clean['to'] = date('Y-m-t', strtotime($month.'-01'));
        }

        if (($clean['page'] ?? null) === '1') {
            unset($clean['page']);
        }

        // Adults are kept for the form UI; Infoflot search ignores them for now.
        unset($clean['adults']);

        return $clean;
    }

    /**
     * @return list<array{title: string, link: array<string, int|string>, count: int}>
     */
    private function buttons(): array
    {
        $cached = $this->store->get(self::BUTTONS_CACHE_KEY);
        $cachedOk = is_array($cached) && count($cached) === count(self::BUTTONS);

        if (! $this->forceRefresh && $cachedOk) {
            return $cached;
        }

        if (! $this->canFetchLive()) {
            return $cachedOk ? $cached : array_map(
                static fn (array $button): array => [
                    'title' => $button['title'],
                    'link' => $button['link'],
                    'count' => 0,
                ],
                self::BUTTONS,
            );
        }

        $calls = [];
        foreach (self::BUTTONS as $index => $button) {
            $calls['b'.$index] = ['path' => '/cruises', 'query' => ['limit' => 1, 'sort' => 'date'] + $button['query']];
        }

        try {
            $payload = $this->client->pool($calls);
        } catch (InfoflotException) {
            return $cachedOk ? $cached : array_map(
                static fn (array $button): array => [
                    'title' => $button['title'],
                    'link' => $button['link'],
                    'count' => 0,
                ],
                self::BUTTONS,
            );
        }

        $buttons = [];
        foreach (self::BUTTONS as $index => $button) {
            $query = ['limit' => 1, 'sort' => 'date'] + $button['query'];
            $chunk = $this->cruiseList($payload['b'.$index] ?? null, $query);
            $buttons[] = [
                'title' => $button['title'],
                'link' => $button['link'],
                'count' => (int) ($chunk['pagination']['records']['total'] ?? 0),
            ];
        }

        if (collect($buttons)->contains(fn (array $button): bool => $button['count'] > 0)) {
            $this->store->put(self::BUTTONS_CACHE_KEY, $buttons, $this->ttl('buttons'));

            return $buttons;
        }

        return $cachedOk ? $cached : $buttons;
    }

    /**
     * @param  array<string, mixed>|null  $payload
     * @return list<array{id: int, name: string}>
     */
    private function cities(?array $payload): array
    {
        $cities = collect($payload['data'] ?? [])
            ->map(fn ($city) => ['id' => (int) $city['id'], 'name' => (string) $city['name']])
            ->filter(fn ($city) => $city['name'] !== '')
            ->sortBy('name')
            ->values();

        $first = $cities->filter(fn ($city) => in_array($city['name'], ['Москва', 'Санкт-Петербург'], true))->values();

        return $first->concat($cities->reject(fn ($city) => $first->contains('id', $city['id'])))->values()->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{id: string, name: string, count: int, ships: list<array{id: int, name: string}>}>
     */
    private function shipCompanies(array $filters = []): array
    {
        $tab = $this->shipsTab($filters);
        $cacheKey = 'infoflot.ships.groups.v3.'.$tab;
        $cached = $this->store->get($cacheKey);
        if (! $this->forceRefresh && is_array($cached)) {
            return $cached;
        }

        if (! $this->canFetchLive()) {
            return is_array($cached) ? $cached : [];
        }

        try {
            $ships = $this->fetchShips();
        } catch (\Throwable) {
            return is_array($cached) ? $cached : [];
        }

        $allowedTypes = match ($tab) {
            'river-ru' => [0, 1, 2],
            'river-world' => [12, 33],
            default => [22, 34, 50],
        };

        $ships = array_values(array_filter(
            $ships,
            fn (array $ship): bool => in_array((int) ($ship['type'] ?? -1), $allowedTypes, true)
        ));

        $groups = $this->groupShips($ships);
        if ($groups !== []) {
            $this->store->put($cacheKey, $groups, $this->ttl('ships'));

            return $groups;
        }

        return is_array($cached) ? $cached : [];
    }

    private function canFetchLive(): bool
    {
        if ((bool) config('services.infoflot.live_http', false)) {
            return true;
        }

        // Artisan/scheduler only. PHPUnit is console too, so exclude tests.
        return app()->runningInConsole() && ! app()->runningUnitTests();
    }

    private function canFetchSearchLive(): bool
    {
        return (bool) config('services.infoflot.search_live', false);
    }

    /**
     * @return int
     */
    private function refreshPromos(): int
    {
        try {
            $payload = $this->client->get('/suggestions', ['limit' => 1000]);
        } catch (InfoflotException) {
            return count($this->promos());
        }

        $groups = [];
        foreach ($payload['data'] ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $title = trim((string) ($row['title'] ?? ''));
            $id = (int) ($row['id'] ?? 0);
            if ($id < 1 || ! $this->isPromoTitle($title)) {
                continue;
            }
            $key = mb_strtolower($title);
            if (! isset($groups[$key])) {
                $groups[$key] = ['title' => $title, 'ids' => [], 'body' => ''];
            }
            $groups[$key]['ids'][$id] = $id;
            $body = $this->promoText((string) ($row['descr'] ?? ''));
            if (mb_strlen($body) > mb_strlen($groups[$key]['body'] ?? '')) {
                $groups[$key]['body'] = $body;
            }
        }

        $evergreen = [];
        $campaigns = [];
        foreach ($groups as $group) {
            if (preg_match('/^(Спецпредложение|Круизы в рассрочку|Дети бесплатно|Скидка раннего бронирования)$/u', $group['title']) === 1) {
                $evergreen[] = $group;
            } else {
                $campaigns[] = $group;
            }
        }
        usort($campaigns, function (array $a, array $b): int {
            return $this->promoScore($b) <=> $this->promoScore($a);
        });
        $ranked = array_merge($evergreen, array_slice($campaigns, 0, 12));

        $cards = [];
        foreach (array_chunk($ranked, 4) as $chunk) {
            $calls = [];
            foreach ($chunk as $index => $group) {
                $ids = $group['ids'];
                sort($ids);
                $calls['p'.$index] = [
                    'path' => '/cruises',
                    'query' => ['limit' => 1, 'sort' => 'date', 'suggestions' => implode(',', $ids)],
                ];
            }
            try {
                $counted = $this->client->pool($calls);
            } catch (InfoflotException) {
                continue;
            }
            foreach ($chunk as $index => $group) {
                $part = $counted['p'.$index] ?? null;
                $count = (int) (is_array($part) ? ($part['pagination']['records']['total'] ?? 0) : 0);
                if ($count < 1) {
                    continue;
                }
                $ids = array_values($group['ids']);
                sort($ids);
                $body = trim((string) ($group['body'] ?? ''));
                $cards[] = [
                    'ids' => implode(',', $ids),
                    'title' => $group['title'],
                    'text' => Str::limit(preg_replace('/\s+/u', ' ', $body) ?? '', 180),
                    'body' => $body,
                    'count' => $count,
                ];
            }
        }

        usort($cards, fn (array $a, array $b): int => $b['count'] <=> $a['count']);
        $pinned = [];
        $rest = [];
        foreach ($cards as $card) {
            if (preg_match('/^(Спецпредложение|Круизы в рассрочку|Дети бесплатно|Скидка раннего бронирования)$/u', $card['title']) === 1) {
                $pinned[] = $card;
            } else {
                $rest[] = $card;
            }
        }
        $cards = array_slice(array_merge($pinned, $rest), 0, 12);
        if ($cards !== []) {
            $this->store->put('infoflot.promos.v1', $cards, $this->ttl('page'));
        }

        return count($cards);
    }

    private function promoText(string $html): string
    {
        $html = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $html) ?? $html;
        $html = preg_replace_callback('#<li\b[^>]*>(.*?)</li>#is', function (array $m): string {
            $inner = preg_replace('#<\s*br\s*/?\s*>#i', "\n", $m[1]) ?? $m[1];
            $inner = preg_replace('#</\s*(p|div|h[1-6])\s*>#i', "\n", $inner) ?? $inner;
            $inner = html_entity_decode(strip_tags($inner), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $inner = str_replace("\u{00A0}", ' ', $inner);
            $inner = preg_replace("/[ \t]+/u", ' ', $inner) ?? $inner;
            $inner = preg_replace("/ *\n */u", "\n", $inner) ?? $inner;
            $lines = array_values(array_filter(
                array_map('trim', explode("\n", $inner)),
                fn (string $line): bool => $line !== ''
            ));
            if ($lines === []) {
                return '';
            }
            $first = array_shift($lines);
            $rest = array_map(
                fn (string $line): string => preg_match('/^•/u', $line) === 1 ? '   '.$line : $line,
                $lines
            );

            return '• '.$first.($rest === [] ? '' : "\n".implode("\n", $rest))."\n";
        }, $html) ?? $html;
        $html = preg_replace('#<\s*br\s*/?\s*>#i', "\n", $html) ?? $html;
        $html = preg_replace('#</\s*(p|div|h[1-6]|tr|ul|ol)\s*>#i', "\n\n", $html) ?? $html;
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(["\u{00A0}", "\r"], [' ', ''], $text);
        $text = preg_replace("/(?<=\S)[ \t]{2,}/u", ' ', $text) ?? $text;
        $text = preg_replace("/[ \t]+(?=\n)/u", '', $text) ?? $text;
        $text = preg_replace("/\n{3,}/u", "\n\n", $text) ?? $text;
        $text = $this->tightenPromoLines($text);
        $text = trim($text);
        if (mb_strlen($text) > 4000) {
            $text = rtrim(mb_substr($text, 0, 4000)).'…';
        }

        return $text;
    }

    private function tightenPromoLines(string $text): string
    {
        $lines = explode("\n", $text);
        $out = [];
        $count = count($lines);
        for ($i = 0; $i < $count; $i++) {
            if (trim($lines[$i]) !== '') {
                $out[] = rtrim($lines[$i]);
                continue;
            }
            $prev = $this->promoNeighborLine($lines, $i, -1);
            $next = $this->promoNeighborLine($lines, $i, 1);
            $prevIndent = $prev === null ? null : $this->bulletIndent($prev);
            $nextIndent = $next === null ? null : $this->bulletIndent($next);
            if ($prevIndent !== null && $nextIndent !== null && $nextIndent >= $prevIndent) {
                continue;
            }
            if ($out !== [] && end($out) !== '') {
                $out[] = '';
            }
        }

        return implode("\n", $out);
    }

    /**
     * @param  list<string>  $lines
     */
    private function promoNeighborLine(array $lines, int $from, int $step): ?string
    {
        for ($j = $from + $step; isset($lines[$j]); $j += $step) {
            if (trim($lines[$j]) !== '') {
                return rtrim($lines[$j]);
            }
        }

        return null;
    }

    private function bulletIndent(string $line): ?int
    {
        if (preg_match('/^( *)•/u', $line, $m) !== 1) {
            return null;
        }

        return strlen($m[1]);
    }

    private function promoScore(array $group): int
    {
        $title = (string) $group['title'];
        $score = count($group['ids']);
        if (preg_match('/^Акция\b/u', $title) === 1) {
            $score += 100;
        }
        if (preg_match('/черн\p{L}*\s+пятниц|новогод|распродаж/ui', $title) === 1) {
            $score += 40;
        }

        return $score;
    }

    private function isPromoTitle(string $title): bool
    {
        if ($title === '' || $title === 'Акция' || mb_strlen($title) < 4) {
            return false;
        }
        if (preg_match('/\b20(1\d|2[0-4])\b/u', $title) === 1) {
            return false;
        }
        if (preg_match('/^(Спецпредложение|Круизы в рассрочку|Дети бесплатно|Скидка раннего бронирования)$/u', $title) === 1) {
            return true;
        }
        if (preg_match('/^Круизы в рассрочку\b/u', $title) === 1) {
            return true;
        }

        return preg_match('/^Акция\b/u', $title) === 1;
    }

    private function ttl(string $key): int
    {
        $ttl = (int) config('services.infoflot.cache_ttl.'.$key, 1800);

        return max(60, $ttl);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function shipsTab(array $filters): string
    {
        return match ($this->showcaseTab($filters)) {
            'riverWorld' => 'river-world',
            'riverRu' => 'river-ru',
            default => 'sea',
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function showcaseTab(array $filters): string
    {
        $type = (string) ($filters['type'] ?? '');
        $river = (string) ($filters['river'] ?? '');

        if (in_array($type, ['riverForeign', 'riverForeignAsOnMainSite'], true) || $river === '96') {
            return 'riverWorld';
        }

        if (in_array($type, ['river', 'riverAsOnMainSite'], true)) {
            return 'riverRu';
        }

        return 'sea';
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function infoflotType(array $filters): ?string
    {
        $type = (string) ($filters['type'] ?? '');
        $river = (string) ($filters['river'] ?? '');

        if ($type === '' && $river === '' && empty($filters['country'])) {
            return null;
        }

        if (in_array($type, ['sea', 'seaAsOnMainSite'], true) || ($type === '' && ! empty($filters['country']))) {
            return 'sea';
        }

        if (in_array($type, ['riverForeign', 'riverForeignAsOnMainSite'], true) || $river === '96') {
            return $river === '96' && $type === 'river' ? 'river' : 'riverForeignAsOnMainSite';
        }

        if (in_array($type, ['river', 'riverAsOnMainSite'], true) || $river !== '') {
            return 'riverAsOnMainSite';
        }

        return $type !== '' ? $type : 'sea';
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchShips(): array
    {
        if ($this->shipsCatalog !== null) {
            return $this->shipsCatalog;
        }

        $rawKey = 'infoflot.ships.raw.v1';
        if (! $this->forceRefresh) {
            $cached = $this->store->get($rawKey);
            if (is_array($cached) && $cached !== []) {
                return $this->shipsCatalog = $cached;
            }
        }

        // /ships?limit=100 is ~18MB and exceeds the HTTP timeout; page in smaller chunks.
        if (app()->runningInConsole()) {
            ini_set('memory_limit', '384M');
        }
        $limit = 20;
        $first = null;
        foreach ([1, 2] as $attempt) {
            try {
                $first = $this->client->get('/ships', ['limit' => $limit, 'page' => 1]);
                break;
            } catch (InfoflotException $exception) {
                if ($attempt === 2) {
                    $stale = $this->store->get($rawKey);
                    if (is_array($stale) && $stale !== []) {
                        return $this->shipsCatalog = $stale;
                    }

                    throw $exception;
                }
                usleep(250_000);
            }
        }

        $ships = collect($first['data'] ?? [])->filter(fn ($ship) => is_array($ship))->values()->all();
        $totalPages = max(1, (int) ($first['pagination']['pages']['total'] ?? 1));

        if ($totalPages > 1) {
            for ($page = 2; $page <= $totalPages; $page++) {
                try {
                    $payload = $this->client->get('/ships', ['limit' => $limit, 'page' => $page]);
                } catch (\Throwable) {
                    continue;
                }

                foreach ($payload['data'] ?? [] as $ship) {
                    if (is_array($ship)) {
                        $ships[] = $ship;
                    }
                }
            }
        }

        if ($ships !== []) {
            $this->store->put($rawKey, $ships, $this->ttl('ships'));
            $this->shipsCatalog = $ships;

            return $ships;
        }

        $stale = $this->store->get($rawKey);
        if (is_array($stale) && $stale !== []) {
            return $this->shipsCatalog = $stale;
        }

        return $this->shipsCatalog = [];
    }

    /**
     * @param  list<array<string, mixed>>  $ships
     * @return list<array{id: string, name: string, count: int, ships: list<array{id: int, name: string}>}>
     */
    private function groupShips(array $ships): array
    {
        $groups = [];

        foreach ($ships as $ship) {
            $id = (int) ($ship['id'] ?? 0);
            $name = trim((string) ($ship['name'] ?? ''));
            if ($id < 1 || $name === '') {
                continue;
            }

            $brand = trim((string) ($ship['operatorBrandName'] ?? ''));
            $operator = trim((string) ($ship['operatorName'] ?? ''));
            $operatorId = (string) ($ship['operatorId'] ?? '');
            $label = $brand !== '' ? $brand : ($operator !== '' ? $operator : 'Другие');
            $key = $brand !== ''
                ? 'brand:'.mb_strtolower($brand)
                : 'op:'.($operatorId !== '' ? $operatorId : mb_strtolower($label));

            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'id' => $key,
                    'name' => $label,
                    'ships' => [],
                ];
            }

            $groups[$key]['ships'][$id] = ['id' => $id, 'name' => $name];
        }

        return collect($groups)
            ->map(function (array $group): array {
                $ships = collect($group['ships'])
                    ->sortBy(fn (array $ship) => mb_strtolower($ship['name']), SORT_NATURAL)
                    ->values()
                    ->all();

                return [
                    'id' => $group['id'],
                    'name' => $group['name'],
                    'count' => count($ships),
                    'ships' => $ships,
                ];
            })
            ->filter(fn (array $group) => $group['ships'] !== [])
            ->sortBy(fn (array $group) => mb_strtolower($group['name']), SORT_NATURAL)
            ->values()
            ->all();
    }

    /**
     * @return list<int>
     */
    private function shipIds(mixed $value): array
    {
        if (is_array($value)) {
            $parts = $value;
        } elseif (is_string($value) || is_numeric($value)) {
            $parts = preg_split('/[,\s]+/', trim((string) $value)) ?: [];
        } else {
            return [];
        }

        return collect($parts)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Nearest departures that have a Russian group and a real price drop. At most 7.
     *
     * @return list<array<string, mixed>>
     */
    private function banners(): array
    {
        $cards = [];
        $seen = [];
        $page = 1;
        $maxPages = 6;

        while (count($cards) < 7 && $page <= $maxPages) {
            try {
                $payload = $this->client->get('/cruises', [
                    'limit' => 20,
                    'page' => $page,
                    'sort' => 'date',
                    'isRussianGroup' => 1,
                ]);
            } catch (InfoflotException $exception) {
                if ($page === 1) {
                    throw $exception;
                }
                break;
            }

            $rows = $payload['data'] ?? null;
            if (! is_array($rows)) {
                if ($page === 1) {
                    throw new InfoflotException('Не удалось загрузить круизы для баннера.');
                }
                break;
            }

            foreach ($rows as $cruise) {
                if (! is_array($cruise)) {
                    continue;
                }
                $startRaw = $cruise['dateStart'] ?? null;
                if (! filled($startRaw) || Carbon::parse((string) $startRaw)->endOfDay()->lt(now())) {
                    continue;
                }
                $card = $this->card($cruise);
                if ($card['photo'] === null || $card['price'] === null || ! $card['russianGroup'] || $card['discount'] === null) {
                    continue;
                }
                if (isset($seen[$card['id']])) {
                    continue;
                }
                $seen[$card['id']] = true;
                if (mb_strlen((string) $card['title']) > 48) {
                    $card['title'] = $card['ship'] ?: Str::limit((string) $card['title'], 48);
                }
                $cards[] = $card;
                if (count($cards) === 7) {
                    break;
                }
            }

            $pages = (int) ($payload['pagination']['pages']['total'] ?? $page);
            if ($page >= max(1, $pages)) {
                break;
            }
            $page++;
        }

        return $cards;
    }

    /**
     * @param  array<string, array<string, mixed>|null>  $payload
     * @return list<array{title: string, link: array<string, int|string>, count: int, items: list<array<string, mixed>>}>
     */
    private function collections(array $payload): array
    {
        $collections = [];
        foreach (self::BUTTONS as $index => $button) {
            $direction = (string) ($button['bucket'] ?? 'sea');
            $items = $this->nearestCards($payload['c'.$index] ?? null, 4, $direction);
            $collections[] = [
                'title' => $button['title'],
                'link' => $button['link'],
                'count' => (int) ($payload['c'.$index]['pagination']['records']['total'] ?? 0),
                'items' => $items,
            ];
        }

        return $collections;
    }

    /**
     * @param  array<string, mixed>|null  $payload
     * @param  array<string, mixed>  $filters
     * @return array{items: list<array<string, mixed>>, total: int, page: int, pages: int}
     */
    private function results(?array $payload, array $filters): array
    {
        $items = [];
        foreach ($payload['data'] ?? [] as $cruise) {
            $items[] = $this->card($cruise);
        }

        return [
            'items' => $items,
            'total' => (int) ($payload['pagination']['records']['total'] ?? count($items)),
            'page' => (int) ($filters['page'] ?? 1),
            'pages' => (int) ($payload['pagination']['pages']['total'] ?? 1),
            'loaded' => $payload !== null,
        ];
    }

    /**
     * @param  array<string, mixed>  $cruise
     * @return array<string, mixed>
     */
    private function card(array $cruise): array
    {
        $photo = $cruise['photos'][0]['filename'] ?? null;
        if (! is_string($photo) || $photo === '') {
            $photo = is_string($cruise['photo'] ?? null) ? $cruise['photo'] : null;
        }

        $start = filled($cruise['dateStart'] ?? null) ? Carbon::parse($cruise['dateStart']) : null;
        $end = filled($cruise['dateEnd'] ?? null) ? Carbon::parse($cruise['dateEnd']) : null;
        $price = filled($cruise['minPriceRub'] ?? null)
            ? (int) round((float) $cruise['minPriceRub'])
            : ($cruise['min_price_rur'] ?? null);
        $route = (string) ($cruise['routeShort'] ?: ($cruise['route'] ?? ''));
        $lines = $this->routeLines($route);
        $old = is_numeric($cruise['prices']['old'] ?? null) ? (int) round((float) $cruise['prices']['old']) : null;
        $price = $price ? (int) $price : null;
        if ($old !== null && ($price === null || $old <= $price)) {
            $old = null;
        }

        $id = (int) $cruise['id'];

        return [
            'id' => $id,
            'title' => Str::limit((string) ($cruise['beautifulName'] ?: ($lines['title'] ?: ($cruise['name'] ?? 'Круиз'))), 90),
            'route' => $route,
            'routeTitle' => $lines['title'] ?: $route,
            'routeNote' => $lines['note'],
            'ship' => $cruise['ship']['name'] ?? null,
            'shipId' => isset($cruise['ship']['id']) ? (int) $cruise['ship']['id'] : null,
            'city' => $cruise['startCityName'] ?? null,
            'cityId' => isset($cruise['startCity']) && is_numeric($cruise['startCity'])
                ? (int) $cruise['startCity']
                : (isset($cruise['startCityId']) && is_numeric($cruise['startCityId']) ? (int) $cruise['startCityId'] : null),
            'nights' => $cruise['nights'] ?? null,
            'nightsLabel' => $this->nightsLabel($cruise['nights'] ?? null),
            'when' => $this->whenLabel($start),
            'start' => $start?->format('d.m.Y'),
            'end' => $end?->format('d.m.Y'),
            'soon' => $start !== null && $start->copy()->endOfDay()->gte(now()) && $start->lte(now()->addDays(21)),
            'visaFree' => (bool) ($cruise['noVisa'] ?? false) || (bool) ($cruise['without_visa'] ?? false),
            'russianGroup' => (bool) ($cruise['isRussianGroup'] ?? false) || filled($cruise['russian_squad'] ?? null),
            'price' => $price,
            'oldPrice' => $old,
            'discount' => $old && $price ? (int) round((1 - $price / $old) * 100) : null,
            'priceUsd' => filled($cruise['minPriceUsd'] ?? null) ? (int) $cruise['minPriceUsd'] : null,
            'photo' => $photo,
            'type' => $cruise['type']['name'] ?? null,
            'infoflotUrl' => 'https://www.infoflot.com/cruise/'.$id,
        ];
    }

    /**
     * @return array{title: string, note: string}
     */
    private function routeLines(string $route): array
    {
        $names = [];
        $countries = [];
        foreach (preg_split('/\s*[–—]\s*/u', $route) ?: [] as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            if (preg_match('/^(.*?)\s*\(([^)]+)\)\s*$/u', $part, $match) === 1) {
                $names[] = trim($match[1]);
                $country = trim((string) preg_replace('/^.*\d[^\p{L}]*дн(я|ей|ь),\s*/u', '', $match[2]));
                if (preg_match('/,\s*([^,]+)$/u', $country, $countryMatch) === 1) {
                    $country = trim($countryMatch[1]);
                }
                if ($country !== '' && ! in_array($country, $countries, true)) {
                    $countries[] = $country;
                }
            } else {
                $names[] = $part;
            }
        }

        return [
            'title' => implode(' — ', $names),
            'note' => $countries === [] ? '' : implode(' · ', $countries).': '.implode(' → ', $names),
        ];
    }

    private function whenLabel(?Carbon $start): ?string
    {
        if ($start === null) {
            return null;
        }

        $months = [1 => 'января', 2 => 'февраля', 3 => 'марта', 4 => 'апреля', 5 => 'мая', 6 => 'июня', 7 => 'июля', 8 => 'августа', 9 => 'сентября', 10 => 'октября', 11 => 'ноября', 12 => 'декабря'];

        return $start->day.' '.$months[(int) $start->month];
    }

    private function nightsLabel(mixed $nights): ?string
    {
        $count = (int) $nights;
        if ($count < 1) {
            return null;
        }

        $mod10 = $count % 10;
        $mod100 = $count % 100;
        $word = ($mod10 === 1 && $mod100 !== 11)
            ? 'ночь'
            : (($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) ? 'ночи' : 'ночей');

        return $count.' '.$word;
    }

    /**
     * Modest nightly catalog: a few sequential pages per showcase query.
     *
     * @return list<array<string, mixed>>
     */
    private function warmCatalog(): array
    {
        $cards = [];

        foreach (self::BUTTONS as $button) {
            $direction = (string) ($button['bucket'] ?? '');
            for ($page = 1; $page <= 3; $page++) {
                try {
                    $payload = $this->client->get('/cruises', [
                        'limit' => 12,
                        'page' => $page,
                        'sort' => 'date',
                    ] + $button['query']);
                } catch (InfoflotException) {
                    break;
                }

                foreach ($payload['data'] ?? [] as $cruise) {
                    if (! is_array($cruise)) {
                        continue;
                    }
                    $card = $this->localizeCard($this->card($cruise));
                    if ($direction !== '' && empty($card['direction'])) {
                        $card['direction'] = $direction;
                    }
                    $id = (int) ($card['id'] ?? 0);
                    if ($id > 0) {
                        $cards[$id] = $card;
                    }
                }

                $pages = (int) ($payload['pagination']['pages']['total'] ?? $page);
                unset($payload);
                if ($page >= max(1, $pages)) {
                    break;
                }
                gc_collect_cycles();
            }
        }

        $list = array_values($cards);
        if ($list !== []) {
            $this->store->put(self::CATALOG_CACHE_KEY, $list, $this->ttl('page'));
        }

        return $list !== [] ? $list : $this->catalogCards();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function catalogCards(): array
    {
        $cached = $this->store->get(self::CATALOG_CACHE_KEY);
        if (is_array($cached) && $cached !== []) {
            return array_values(array_filter($cached, 'is_array'));
        }

        $cards = [];
        $home = $this->store->get(self::HOME_CACHE_KEY);
        foreach (self::HOME_BUCKETS as $bucket) {
            foreach ((is_array($home) ? ($home[$bucket] ?? []) : []) as $card) {
                if (is_array($card) && isset($card['id'])) {
                    $cards[(int) $card['id']] = $card;
                }
            }
        }

        $page = $this->store->get($this->cacheKey([]));
        foreach ($this->cardsFromPage(is_array($page) ? $page : []) as $card) {
            if (isset($card['id'])) {
                $cards[(int) $card['id']] = $card;
            }
        }

        return array_values($cards);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function localSearchPage(array $filters): array
    {
        $matched = [];
        foreach ($this->catalogCards() as $card) {
            if ($this->cardMatches($card, $filters)) {
                $matched[] = $card;
            }
        }

        usort($matched, function (array $a, array $b): int {
            $left = $this->cardStart($a)?->timestamp ?? PHP_INT_MAX;
            $right = $this->cardStart($b)?->timestamp ?? PHP_INT_MAX;

            return $left <=> $right;
        });

        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = 12;
        $total = count($matched);
        $pages = max(1, (int) ceil($total / $perPage));
        $items = array_slice($matched, ($page - 1) * $perPage, $perPage);

        return [
            'searching' => true,
            'filters' => $filters,
            'cities' => [],
            'banners' => [],
            'destinations' => [],
            'collections' => [],
            'results' => [
                'loaded' => true,
                'total' => $total,
                'items' => $items,
                'page' => $page,
                'pages' => $pages,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $card
     * @param  array<string, mixed>  $filters
     */
    private function cardMatches(array $card, array $filters): bool
    {
        $type = $this->infoflotType($filters);
        $cardType = mb_strtolower((string) ($card['type'] ?? ''));
        $direction = (string) ($card['direction'] ?? '');
        $haystack = mb_strtolower(trim(($card['title'] ?? '').' '.($card['route'] ?? '').' '.($card['routeNote'] ?? '').' '.($card['city'] ?? '')));

        if ($type === 'sea' && ! str_contains($cardType, 'море') && ! in_array($direction, ['sea', 'china', 'visaFree', 'russianGroup'], true)) {
            if ($cardType !== '') {
                return false;
            }
        }
        if ($type === 'riverAsOnMainSite' && ! str_contains($cardType, 'река') && $direction !== 'riverRu') {
            if ($cardType !== '' || $direction !== '') {
                return false;
            }
        }
        if (in_array($type, ['riverForeignAsOnMainSite', 'riverForeign'], true)
            && ! str_contains($cardType, 'европ')
            && $direction !== 'riverWorld'
            && $direction !== 'nile') {
            if ($cardType !== '' || $direction !== '') {
                return false;
            }
        }

        if ((string) ($filters['country'] ?? '') === '90' && $direction !== 'china' && ! str_contains($haystack, 'кита') && ! str_contains($haystack, 'шанха')) {
            return false;
        }
        if ((string) ($filters['river'] ?? '') === '96' && $direction !== 'nile' && ! str_contains($haystack, 'нил')) {
            return false;
        }
        if (! empty($filters['visa']) && empty($card['visaFree'])) {
            return false;
        }
        if (! empty($filters['group']) && empty($card['russianGroup'])) {
            return false;
        }
        if (! empty($filters['city']) && (int) ($card['cityId'] ?? 0) !== (int) $filters['city']) {
            return false;
        }

        $ships = $this->shipIds($filters['ship'] ?? null);
        if ($ships !== [] && ! in_array((int) ($card['shipId'] ?? 0), $ships, true)) {
            return false;
        }

        $start = $this->cardStart($card);
        if (! empty($filters['from']) && $start !== null && $start->lt(Carbon::parse((string) $filters['from'])->startOfDay())) {
            return false;
        }
        if (! empty($filters['to']) && $start !== null && $start->gt(Carbon::parse((string) $filters['to'])->endOfDay())) {
            return false;
        }

        [$nightsMin, $nightsMax] = match ($filters['nights'] ?? '') {
            '1-4' => [1, 4],
            '5-8' => [5, 8],
            '9-14' => [9, 14],
            '15+' => [15, 40],
            default => [null, null],
        };
        $nights = (int) ($card['nights'] ?? 0);
        if ($nightsMin !== null && ($nights < $nightsMin || $nights > $nightsMax)) {
            return false;
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $card
     */
    private function cardStart(array $card): ?Carbon
    {
        $start = (string) ($card['start'] ?? '');
        if (preg_match('/^\d{2}\.\d{2}\.\d{4}$/', $start) === 1) {
            return Carbon::createFromFormat('d.m.Y', $start)?->startOfDay();
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $home
     * @return array<string, mixed>
     */
    private function localizeHome(array $home): array
    {
        foreach (self::HOME_BUCKETS as $bucket) {
            foreach ($home[$bucket] ?? [] as $index => $card) {
                if (is_array($card)) {
                    $home[$bucket][$index] = $this->localizeCard($card);
                }
            }
        }

        return $home;
    }

    /**
     * @param  array<string, mixed>  $page
     * @return array<string, mixed>
     */
    private function localizePage(array $page): array
    {
        foreach ($page['banners'] ?? [] as $index => $card) {
            if (is_array($card)) {
                $page['banners'][$index] = $this->localizeCard($card);
            }
        }
        foreach ($page['collections'] ?? [] as $cIndex => $collection) {
            foreach ($collection['items'] ?? [] as $iIndex => $card) {
                if (is_array($card)) {
                    $page['collections'][$cIndex]['items'][$iIndex] = $this->localizeCard($card);
                }
            }
        }

        return $page;
    }

    /**
     * @param  array<string, mixed>  $detail
     * @return array<string, mixed>
     */
    private function localizeDetail(array $detail): array
    {
        return $this->localizeCard($detail);
    }

    /**
     * @param  array<string, mixed>  $card
     * @return array<string, mixed>
     */
    private function localizeCard(array $card): array
    {
        $photo = $card['photo'] ?? null;
        if (! is_string($photo) || $photo === '' || str_starts_with($photo, '/')) {
            return $card;
        }

        $path = $this->photos->storeRemote($photo, 'cruises', 160, 100);
        if ($path !== null) {
            $card['photo'] = $this->photos->publicUrl($path);
        }

        return $card;
    }
}
