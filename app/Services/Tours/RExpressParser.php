<?php

namespace App\Services\Tours;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

class RExpressParser
{
    /**
     * @var array<string, int>
     */
    private const MONTHS = [
        'январь' => 1,
        'февраль' => 2,
        'март' => 3,
        'апрель' => 4,
        'май' => 5,
        'июнь' => 6,
        'июль' => 7,
        'август' => 8,
        'сентябрь' => 9,
        'октябрь' => 10,
        'ноябрь' => 11,
        'декабрь' => 12,
    ];

    /**
     * Carbon dayOfWeek: 0=Sunday … 6=Saturday.
     *
     * @var array<string, int>
     */
    private const WEEKDAYS = [
        'воскресень' => 0,
        'понедельник' => 1,
        'вторник' => 2,
        'сред' => 3,
        'четверг' => 4,
        'пятниц' => 5,
        'суббот' => 6,
    ];

    /**
     * @return array{
     *     title: string,
     *     country: ?string,
     *     route: ?string,
     *     flight: ?string,
     *     visa: ?string,
     *     included: ?string,
     *     excluded: ?string,
     *     hotels: ?string,
     *     notes: ?string,
     *     nights: ?int,
     *     photos: list<string>,
     *     days: list<array{day_label: string, cities: ?string, body: ?string, sights: list<array{name: string, url: string, type: string, city: ?string, country: ?string}>, links: list<array{label: string, url: string}>}>,
     *     variants: list<array{title: string, days_count: ?int, nights: ?int, weekday: ?int, weekday_label: ?string, days: list<array{day_label: string, cities: ?string, body: ?string, sights: list<array{name: string, url: string, type: string, city: ?string, country: ?string}>, links: list<array{label: string, url: string}>}>}>,
     *     prices: list<array{hotel_name: ?string, stars: ?int, depart_on: ?string, room: ?string, nights: ?int, weekday: ?int, price_dbl_usd: ?float, price_dbl_rub: ?int, price_sngl_usd: ?float, price_sngl_rub: ?int, price_trpl_usd: ?float, price_trpl_rub: ?int}>
     * }
     */
    public function parse(string $html, string $pageUrl): array
    {
        $xpath = $this->xpath($html);
        $title = $this->title($xpath);

        if ($title === '') {
            throw new TourParseException('На странице R-Express не найден заголовок тура.');
        }

        $details = $this->details($xpath);
        $variants = $this->variants($xpath);
        $days = $variants === [] ? $this->flatDays($xpath) : $this->flattenVariantDays($variants);
        $prices = $this->prices($xpath);
        $fromPrice = $this->fromPriceRub($xpath);

        if ($days === [] && $variants === [] && $prices === []) {
            throw new TourParseException('Это не страница тура R-Express: нет программы и дат заездов.');
        }

        $nights = $this->nightsFromDuration($details['Продолжительность'] ?? null);
        foreach ($variants as $variant) {
            if ($variant['nights']) {
                $nights = max($nights ?? 0, (int) $variant['nights']);
            }
        }
        if ($nights === null) {
            foreach ($prices as $price) {
                if ($price['nights']) {
                    $nights = max($nights ?? 0, (int) $price['nights']);
                }
            }
        }

        $prices = $this->enrichPrices($prices, $fromPrice, $variants, $nights);

        $description = $this->cleanUiText($this->sectionListOrText($xpath, 'Описание'));
        $extra = $this->sectionListOrText($xpath, 'Дополнительно');
        $notes = trim(implode("\n\n", array_filter([$description, $extra], fn ($value) => filled($value))));

        return [
            'title' => $title,
            'country' => $this->country($xpath),
            'route' => $details['Маршрут'] ?? $this->place($xpath),
            'flight' => $this->guessFlight($days, $this->sectionListOrText($xpath, 'В стоимость тура включено')),
            'visa' => null,
            'included' => $this->sectionListOrText($xpath, 'В стоимость тура включено'),
            'excluded' => $this->sectionListOrText($xpath, 'В стоимость тура не включено'),
            'hotels' => $this->hotels($xpath),
            'notes' => $notes !== '' ? $notes : null,
            'nights' => $nights,
            'photos' => $this->gallery($xpath, $pageUrl),
            'days' => $days,
            'variants' => $variants,
            'prices' => $prices,
        ];
    }

    /**
     * @param  list<array{hotel_name: ?string, stars: ?int, depart_on: ?string, room: ?string, nights: ?int, weekday: ?int, price_dbl_usd: ?float, price_dbl_rub: ?int, price_sngl_usd: ?float, price_sngl_rub: ?int, price_trpl_usd: ?float, price_trpl_rub: ?int}>  $prices
     * @param  list<array{title: string, days_count: ?int, nights: ?int, weekday: ?int, weekday_label: ?string, days: list<mixed>}>  $variants
     * @return list<array{hotel_name: ?string, stars: ?int, depart_on: ?string, room: ?string, nights: ?int, weekday: ?int, price_dbl_usd: ?float, price_dbl_rub: ?int, price_sngl_usd: ?float, price_sngl_rub: ?int, price_trpl_usd: ?float, price_trpl_rub: ?int}>
     */
    private function enrichPrices(array $prices, ?int $fromPrice, array $variants, ?int $fallbackNights): array
    {
        if ($prices === [] && $fromPrice === null) {
            return [];
        }

        if ($prices === []) {
            return [[
                'hotel_name' => null,
                'stars' => null,
                'depart_on' => null,
                'room' => null,
                'nights' => $fallbackNights,
                'weekday' => null,
                'price_dbl_usd' => null,
                'price_dbl_rub' => $fromPrice,
                'price_sngl_usd' => null,
                'price_sngl_rub' => null,
                'price_trpl_usd' => null,
                'price_trpl_rub' => null,
            ]];
        }

        $byWeekday = [];
        foreach ($variants as $variant) {
            if ($variant['weekday'] === null) {
                continue;
            }
            $byWeekday[(int) $variant['weekday']] = $variant;
        }

        foreach ($prices as &$price) {
            $weekday = $price['weekday'] ?? null;
            if ($weekday === null && filled($price['depart_on'] ?? null)) {
                $weekday = (int) \Illuminate\Support\Carbon::parse((string) $price['depart_on'])->dayOfWeek;
                $price['weekday'] = $weekday;
            }

            $matched = $weekday !== null ? ($byWeekday[$weekday] ?? null) : null;
            if ($matched !== null) {
                $price['nights'] = $matched['nights'] ?? $price['nights'] ?? $fallbackNights;
            } elseif ($price['nights'] === null) {
                $price['nights'] = $fallbackNights;
            }

            if ($fromPrice !== null) {
                $price['price_dbl_rub'] = $fromPrice;
            }
        }
        unset($price);

        return $prices;
    }

    /**
     * @return array{name: string, city: ?string, country: ?string, description: ?string, photos: list<string>}
     */
    public function parsePlace(string $html, string $pageUrl): array
    {
        $xpath = $this->xpath($html);
        $name = $this->plain($xpath->evaluate('string(//h1)')) ?: 'Место';

        return [
            'name' => $name,
            'city' => null,
            'country' => null,
            'description' => null,
            'photos' => [],
        ];
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }

    private function title(DOMXPath $xpath): string
    {
        $title = $this->plain($xpath->evaluate('string(//h1)'));

        return trim($title, " \t\n\r\0\x0B\"«»");
    }

    private function country(DOMXPath $xpath): ?string
    {
        foreach ($this->crumbs($xpath) as $crumb) {
            if ($crumb === 'Китай' || $crumb === 'Россия' || $crumb === 'Таиланд' || $crumb === 'Вьетнам') {
                return $crumb;
            }
        }

        $place = $this->place($xpath);
        if ($place !== null) {
            $first = trim(explode(',', $place)[0] ?? '');

            return $first !== '' ? $first : null;
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function crumbs(DOMXPath $xpath): array
    {
        $crumbs = [];
        foreach ($xpath->query('//ul[contains(@class,"breadcrumb")]//li') as $item) {
            $text = $this->plain($item->textContent ?? '');
            if ($text !== '') {
                $crumbs[] = $text;
            }
        }

        return $crumbs;
    }

    private function place(DOMXPath $xpath): ?string
    {
        $place = $this->plain($xpath->evaluate('string(//*[contains(@class,"card-tour3__place")])'));

        return $place !== '' ? $place : null;
    }

    private function fromPriceRub(DOMXPath $xpath): ?int
    {
        $candidates = [
            $this->plain($xpath->evaluate('string(//*[contains(@class,"card-tour3__price-box")])')),
            $this->plain($xpath->evaluate('string(//*[contains(@class,"card-tour3__price-part")])')),
            $this->plain($xpath->evaluate('string(//*[contains(@class,"card-tour2__btn") and contains(normalize-space(.),"от")])')),
            $this->plain($xpath->evaluate('string(//*[contains(@class,"card-tour3") and contains(@class,"price")]//*[contains(normalize-space(.),"от")])')),
        ];

        foreach ($candidates as $text) {
            $amount = $this->extractFromPriceAmount($text);
            if ($amount !== null) {
                return $amount;
            }
        }

        return null;
    }

    /**
     * Parse «от 123 456 ₽» from the same listing card that links to this tour.
     */
    public function fromPriceRubInListing(string $listingHtml, string $tourUrl): ?int
    {
        $path = parse_url($tourUrl, PHP_URL_PATH) ?: $tourUrl;
        $path = rtrim($path, '/');
        if ($path === '') {
            return null;
        }

        $quoted = preg_quote($path, '/');
        if (! preg_match_all('/<article\b[\s\S]*?<\/article>/ui', $listingHtml, $articles)) {
            return null;
        }

        foreach ($articles[0] as $article) {
            if (! preg_match('/href="[^"]*'.$quoted.'\/?"/ui', $article)) {
                continue;
            }

            // Only the booking CTA usually carries «от … ₽»; ignore neighboring cards.
            if (preg_match(
                '/class="[^"]*card-tour2__btn(?![^"]*btn2_sec)[^"]*"[^>]*>\s*от\s*([\d\s\x{00a0}&nbsp;]+)\s*(?:₽|руб)/ui',
                $article,
                $match,
            )) {
                return $this->extractFromPriceAmount('от '.$match[1].' ₽');
            }

            return null;
        }

        return null;
    }

    public function listingUrlForTour(string $tourUrl): ?string
    {
        $parts = parse_url($tourUrl);
        if (! isset($parts['scheme'], $parts['host'], $parts['path'])) {
            return null;
        }

        $path = rtrim((string) $parts['path'], '/');
        $dir = preg_replace('#/[^/]+$#', '', $path) ?: '';
        if ($dir === '' || $dir === $path) {
            return null;
        }

        return $parts['scheme'].'://'.$parts['host'].$dir.'/';
    }

    private function extractFromPriceAmount(string $text): ?int
    {
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\xc2\xa0", ' ', $text);

        if (! preg_match('/от\s*(\d[\d\s]*)/ui', $text, $match) && ! preg_match('/(\d[\d\s]*)\s*(?:₽|руб)/ui', $text, $match)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $match[1]) ?? '';

        return $digits !== '' ? (int) $digits : null;
    }

    /**
     * @return array<string, string>
     */
    private function details(DOMXPath $xpath): array
    {
        $details = [];
        $section = $this->sectionByHeading($xpath, 'Детали тура');
        if (! $section instanceof DOMElement) {
            return $details;
        }

        foreach ($xpath->query('.//*[contains(@class,"details__part")]', $section) as $part) {
            if (! $part instanceof DOMElement) {
                continue;
            }
            $label = $this->plain($xpath->evaluate('string(.//dt)', $part));
            $value = $this->plain($xpath->evaluate('string(.//dd)', $part));
            if ($label !== '' && $value !== '') {
                $details[$label] = $value;
            }
        }

        return $details;
    }

    /**
     * @return list<array{title: string, days_count: ?int, nights: ?int, weekday: ?int, weekday_label: ?string, days: list<array{day_label: string, cities: ?string, body: ?string, sights: list<array{name: string, url: string, type: string, city: ?string, country: ?string}>, links: list<array{label: string, url: string}>}>}>
     */
    private function variants(DOMXPath $xpath): array
    {
        $section = $this->sectionByHeading($xpath, 'Программа тура');
        if (! $section instanceof DOMElement) {
            return [];
        }

        $items = [];
        foreach ($xpath->query('.//ul[contains(@class,"accordion")]/li', $section) as $item) {
            if (! $item instanceof DOMElement) {
                continue;
            }
            $heading = $this->plain($xpath->evaluate('string(.//h3[1])', $item));
            if ($heading === '' || ! $this->looksLikeVariantHeading($heading)) {
                continue;
            }
            $items[] = $item;
        }

        if ($items === []) {
            return [];
        }

        $variants = [];
        foreach ($items as $item) {
            $heading = $this->plain($xpath->evaluate('string(.//h3[1])', $item));
            $meta = $this->parseVariantHeading($heading);
            $bodyNode = $xpath->query('./div', $item)->item(0);
            $days = $bodyNode instanceof DOMElement
                ? $this->daysFromVariantBody($xpath, $bodyNode)
                : [];

            if ($days === []) {
                continue;
            }

            $variants[] = [
                'title' => $heading,
                'days_count' => $meta['days_count'] ?? count($days),
                'nights' => $meta['nights'],
                'weekday' => $meta['weekday'],
                'weekday_label' => $meta['weekday_label'],
                'days' => $days,
            ];
        }

        return $variants;
    }

    /**
     * @return list<array{day_label: string, cities: ?string, body: ?string, sights: list<array{name: string, url: string, type: string, city: ?string, country: ?string}>, links: list<array{label: string, url: string}>}>
     */
    private function flatDays(DOMXPath $xpath): array
    {
        $section = $this->sectionByHeading($xpath, 'Программа тура');
        if (! $section instanceof DOMElement) {
            return [];
        }

        $days = [];
        foreach ($xpath->query('.//ul[contains(@class,"accordion")]/li', $section) as $item) {
            if (! $item instanceof DOMElement) {
                continue;
            }

            $heading = $this->plain($xpath->evaluate('string(.//h3)', $item));
            if ($heading === '' || $this->looksLikeVariantHeading($heading)) {
                continue;
            }

            [$dayLabel, $cities] = $this->splitDayHeading($heading);
            $bodyNode = $xpath->query('./div', $item)->item(0);
            $body = $bodyNode instanceof DOMNode ? $this->nodeToText($bodyNode) : null;
            $body = $body !== null ? trim((string) preg_replace("/\n{3,}/u", "\n\n", $body)) : null;

            $days[] = [
                'day_label' => $dayLabel,
                'cities' => $cities,
                'body' => $body !== '' ? $body : null,
                'sights' => [],
                'links' => [],
            ];
        }

        return $days;
    }

    /**
     * @param  list<array{days: list<array{day_label: string, cities: ?string, body: ?string, sights: list<mixed>, links: list<mixed>}>}>  $variants
     * @return list<array{day_label: string, cities: ?string, body: ?string, sights: list<mixed>, links: list<mixed>}>
     */
    private function flattenVariantDays(array $variants): array
    {
        $days = [];
        foreach ($variants as $variant) {
            foreach ($variant['days'] as $day) {
                $days[] = $day;
            }
        }

        return $days;
    }

    private function looksLikeVariantHeading(string $heading): bool
    {
        if (preg_match('/^\d+\s*день\b/ui', $heading)) {
            return false;
        }

        return (bool) preg_match('/\d+\s*дн|\d+\s*\+\s*\d+\s*ноч|вылет/ui', $heading);
    }

    /**
     * @return array{days_count: ?int, nights: ?int, weekday: ?int, weekday_label: ?string}
     */
    private function parseVariantHeading(string $heading): array
    {
        $daysCount = null;
        if (preg_match('/(\d+)\s*дн/ui', $heading, $match)) {
            $daysCount = (int) $match[1];
        }

        $nights = $this->nightsFromDuration($heading);
        [$weekday, $weekdayLabel] = $this->weekdayFromText($heading);

        return [
            'days_count' => $daysCount,
            'nights' => $nights,
            'weekday' => $weekday,
            'weekday_label' => $weekdayLabel,
        ];
    }

    /**
     * @return array{0: ?int, 1: ?string}
     */
    private function weekdayFromText(string $text): array
    {
        $lower = mb_strtolower($text);
        foreach (self::WEEKDAYS as $needle => $dayOfWeek) {
            if (str_contains($lower, $needle)) {
                if (preg_match('/по\s+([а-яё]+)/ui', $text, $match)) {
                    return [$dayOfWeek, mb_strtolower($match[1])];
                }

                return [$dayOfWeek, $needle];
            }
        }

        return [null, null];
    }

    /**
     * @return list<array{day_label: string, cities: ?string, body: ?string, sights: list<array{name: string, url: string, type: string, city: ?string, country: ?string}>, links: list<array{label: string, url: string}>}>
     */
    private function daysFromVariantBody(DOMXPath $xpath, DOMElement $body): array
    {
        $days = [];
        foreach ($xpath->query('.//table//tr', $body) as $row) {
            if (! $row instanceof DOMElement) {
                continue;
            }
            $cells = [];
            foreach ($xpath->query('./td', $row) as $cell) {
                if ($cell instanceof DOMElement) {
                    $cells[] = $cell;
                }
            }
            if (count($cells) < 2) {
                continue;
            }

            $heading = $this->plain($cells[0]->textContent ?? '');
            if ($heading === '' || ! preg_match('/^\d+\s*день/ui', $heading)) {
                continue;
            }

            [$dayLabel, $cities] = $this->splitDayHeading($heading);
            $dayBody = trim((string) preg_replace("/\n{3,}/u", "\n\n", $this->nodeToText($cells[1])));

            $days[] = [
                'day_label' => $dayLabel,
                'cities' => $cities,
                'body' => $dayBody !== '' ? $dayBody : null,
                'sights' => [],
                'links' => [],
            ];
        }

        if ($days !== []) {
            return $days;
        }

        // Fallback: nested accordion day items inside the variant.
        foreach ($xpath->query('.//ul[contains(@class,"accordion")]/li', $body) as $item) {
            if (! $item instanceof DOMElement) {
                continue;
            }
            $heading = $this->plain($xpath->evaluate('string(.//h3)', $item));
            if ($heading === '' || $this->looksLikeVariantHeading($heading)) {
                continue;
            }
            [$dayLabel, $cities] = $this->splitDayHeading($heading);
            $inner = $xpath->query('./div', $item)->item(0);
            $dayBody = $inner instanceof DOMNode
                ? trim((string) preg_replace("/\n{3,}/u", "\n\n", $this->nodeToText($inner)))
                : null;
            $days[] = [
                'day_label' => $dayLabel,
                'cities' => $cities,
                'body' => $dayBody !== '' ? $dayBody : null,
                'sights' => [],
                'links' => [],
            ];
        }

        return $days;
    }

    /**
     * @return array{0: string, 1: ?string}
     */
    private function splitDayHeading(string $heading): array
    {
        if (preg_match('/^(\d+\s*день)\s*[,.·–—-]?\s*(.*)$/ui', $heading, $match)) {
            $cities = trim($match[2], " \t\n\r\0\x0B,.·–—-");

            return [trim($match[1]), $cities !== '' ? $cities : null];
        }

        return [$heading, null];
    }

    /**
     * @return list<string>
     */
    private function gallery(DOMXPath $xpath, string $pageUrl): array
    {
        $photos = [];
        foreach ($xpath->query('//*[contains(@class,"tour-gallery")]//a[@data-fancybox="tour" and @href]') as $link) {
            if (! $link instanceof DOMElement) {
                continue;
            }
            $href = html_entity_decode($link->getAttribute('href'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $absolute = $this->absoluteUrl($pageUrl, $href);
            if ($absolute === null) {
                continue;
            }
            $absolute = $this->preferRasterUrl($absolute);
            $photos[$absolute] = $absolute;
            if (count($photos) >= 12) {
                break;
            }
        }

        return array_values($photos);
    }

    private function hotels(DOMXPath $xpath): ?string
    {
        $section = $this->sectionByHeading($xpath, 'Размещение по программе');
        if (! $section instanceof DOMElement) {
            return null;
        }

        $lines = [];
        foreach ($xpath->query('./ul[not(contains(@class,"accordion"))]/li', $section) as $item) {
            $text = $this->plain($item->textContent ?? '');
            if ($text !== '') {
                $lines[] = '• '.$text;
            }
        }

        foreach ($xpath->query('./p', $section) as $paragraph) {
            $text = $this->plain($paragraph->textContent ?? '');
            if ($text !== '') {
                $lines[] = $text;
            }
        }

        return $lines !== [] ? implode("\n", $lines) : null;
    }

    private function cleanUiText(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }

        $text = preg_replace('/^\s*Развернуть\/Свернуть\s*$/umi', '', $text) ?? $text;
        $text = preg_replace('/\s*Развернуть\/Свернуть\s*/ui', "\n", $text) ?? $text;
        $text = trim((string) preg_replace("/\n{3,}/u", "\n\n", $text));

        return $text !== '' ? $text : null;
    }

    private function absoluteUrl(string $base, string $href): ?string
    {
        $href = trim($href);
        if ($href === '' || str_starts_with($href, 'javascript:') || str_starts_with($href, '#')) {
            return null;
        }
        if (preg_match('#^https?://#i', $href)) {
            return $href;
        }

        $parts = parse_url($base);
        if (! isset($parts['scheme'], $parts['host'])) {
            return null;
        }
        $origin = $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
        if (str_starts_with($href, '//')) {
            return $parts['scheme'].':'.$href;
        }
        if (str_starts_with($href, '/')) {
            return $origin.$href;
        }

        $dir = rtrim(str_replace('\\', '/', dirname($parts['path'] ?? '/')), '/');

        return $origin.$dir.'/'.$href;
    }

    private function preferRasterUrl(string $url): string
    {
        $url = preg_replace('#/(webp)/(imagecache/)#i', '/$2', $url) ?? $url;

        return preg_replace('#\.webp$#i', '', $url) ?? $url;
    }

    /**
     * @return list<array{hotel_name: ?string, stars: ?int, depart_on: ?string, room: ?string, nights: ?int, price_dbl_usd: ?float, price_dbl_rub: ?int, price_sngl_usd: ?float, price_sngl_rub: ?int, price_trpl_usd: ?float, price_trpl_rub: ?int}>
     */
    private function prices(DOMXPath $xpath): array
    {
        $prices = [];
        $seen = [];

        foreach ($xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " tour-calendar__month ")]') as $month) {
            if (! $month instanceof DOMElement) {
                continue;
            }

            $monthName = $this->plain($xpath->evaluate('string(.//*[contains(@class,"tour-calendar__month-name")])', $month));
            if ($monthName === '') {
                continue;
            }

            foreach ($xpath->query('.//a[contains(@class,"tour-calendar__day_selected")]', $month) as $dayNode) {
                if (! $dayNode instanceof DOMElement) {
                    continue;
                }

                $dayNumber = $this->plain($dayNode->textContent ?? '');
                if ($dayNumber === '' || ! ctype_digit($dayNumber)) {
                    continue;
                }

                $href = html_entity_decode($dayNode->getAttribute('href'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $query = [];
                parse_str((string) parse_url($href, PHP_URL_QUERY), $query);

                $departOn = $this->departOnFromMonthAndDay($monthName, $dayNumber)
                    ?? $this->normalizeCheckinDate(isset($query['CHECKIN_BEG']) ? (string) $query['CHECKIN_BEG'] : null);

                if ($departOn === null || isset($seen[$departOn])) {
                    continue;
                }
                $seen[$departOn] = true;

                $nights = isset($query['NIGHTS_FROM']) && is_numeric($query['NIGHTS_FROM'])
                    ? (int) $query['NIGHTS_FROM']
                    : null;

                $weekday = null;
                try {
                    $weekday = (int) \Illuminate\Support\Carbon::parse($departOn)->dayOfWeek;
                } catch (\Throwable) {
                    $weekday = null;
                }

                $prices[] = [
                    'hotel_name' => null,
                    'stars' => null,
                    'depart_on' => $departOn,
                    'room' => null,
                    'nights' => $nights,
                    'weekday' => $weekday,
                    'price_dbl_usd' => null,
                    'price_dbl_rub' => null,
                    'price_sngl_usd' => null,
                    'price_sngl_rub' => null,
                    'price_trpl_usd' => null,
                    'price_trpl_rub' => null,
                ];
            }
        }

        usort($prices, fn (array $a, array $b): int => strcmp((string) $a['depart_on'], (string) $b['depart_on']));

        return $prices;
    }

    private function departOnFromMonthAndDay(string $monthName, string $dayNumber): ?string
    {
        if (! preg_match('/([А-Яа-яЁё]+)\s+(\d{4})/u', $monthName, $match)) {
            return null;
        }

        $month = self::MONTHS[mb_strtolower($match[1])] ?? null;
        if ($month === null) {
            return null;
        }

        $year = (int) $match[2];
        $day = (int) $dayNumber;
        if (! checkdate($month, $day, $year)) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

    private function normalizeCheckinDate(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $raw = trim($raw);
        if (preg_match('/^(\d{4})(\d{2})(\d{2})$/', $raw, $match)) {
            $year = (int) $match[1];
            $month = (int) $match[2];
            $day = (int) $match[3];
            if (checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }

        return null;
    }

    private function nightsFromDuration(?string $duration): ?int
    {
        if ($duration === null) {
            return null;
        }

        if (preg_match('/(\d+)\s*\+\s*(\d+)\s*ноч/ui', $duration, $match)) {
            return (int) $match[1] + (int) $match[2];
        }

        if (preg_match('/(\d+)\s*ноч/ui', $duration, $match)) {
            return (int) $match[1];
        }

        return null;
    }

    /**
     * @param  list<array{day_label: string, cities: ?string, body: ?string}>  $days
     */
    private function guessFlight(array $days, ?string $included): ?string
    {
        if (filled($included) && preg_match('/международн\w*\s+перел[её]т[^\n]*/ui', $included, $match)) {
            return $this->plain($match[0]);
        }

        foreach ($days as $day) {
            $body = $day['body'] ?? '';
            if (preg_match('/рейс\s+[A-Z0-9]+[^\n.]*/u', $body, $match)) {
                return $this->plain($match[0]);
            }
        }

        return null;
    }

    private function sectionListOrText(DOMXPath $xpath, string $heading): ?string
    {
        $section = $this->sectionByHeading($xpath, $heading);
        if (! $section instanceof DOMElement) {
            return null;
        }

        $lines = [];
        foreach ($xpath->query('./ul[not(contains(@class,"accordion"))]/li|./ol/li', $section) as $item) {
            $text = $this->plain($item->textContent ?? '');
            if ($text !== '') {
                $lines[] = '• '.$text;
            }
        }

        if ($lines !== []) {
            return implode("\n", $lines);
        }

        $clone = $section->cloneNode(true);
        if ($clone instanceof DOMElement) {
            foreach ($xpath->query('.//h2', $clone) as $titleNode) {
                $titleNode->parentNode?->removeChild($titleNode);
            }
            $text = $this->nodeToText($clone);
            $text = trim((string) preg_replace("/\n{3,}/u", "\n\n", $text));

            return $text !== '' ? $text : null;
        }

        return null;
    }

    private function sectionByHeading(DOMXPath $xpath, string $heading): ?DOMElement
    {
        foreach ($xpath->query('//h2') as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }
            if (! str_contains($this->plain($node->textContent ?? ''), $heading)) {
                continue;
            }

            $section = $node;
            for ($i = 0; $i < 6; $i++) {
                if (! $section instanceof DOMElement) {
                    break;
                }
                $class = $section->getAttribute('class');
                if (str_contains($class, 'content-block') || str_contains($class, 'main-content2__section') || $section->nodeName === 'section') {
                    return $section;
                }
                $section = $section->parentNode;
            }
        }

        return null;
    }

    private function nodeToText(DOMNode $node): string
    {
        $text = '';
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement) {
                $name = strtolower($child->nodeName);
                if (in_array($name, ['script', 'style', 'svg'], true)) {
                    continue;
                }
                if (in_array($name, ['p', 'div', 'li', 'h3', 'h4', 'br'], true)) {
                    $chunk = $this->plain($child->textContent ?? '');
                    if ($chunk !== '') {
                        $text .= ($text !== '' ? "\n" : '').$chunk;
                    }
                    if ($name === 'li' || $name === 'p' || $name === 'div') {
                        $text .= "\n";
                    }

                    continue;
                }
                $text .= $this->nodeToText($child);

                continue;
            }

            $chunk = $this->plain($child->textContent ?? '');
            if ($chunk !== '') {
                $text .= ($text !== '' && ! str_ends_with($text, "\n") ? ' ' : '').$chunk;
            }
        }

        return trim($text);
    }

    private function plain(?string $value): string
    {
        $value = html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return trim($value);
    }
}
