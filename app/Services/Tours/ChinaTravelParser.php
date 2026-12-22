<?php

namespace App\Services\Tours;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

class ChinaTravelParser
{
    /**
     * @var array<string, string>
     */
    private const CITIES = [
        'pekin' => 'Пекин',
        'shanhaj' => 'Шанхай',
        'suchzhou' => 'Сучжоу',
        'suzhou' => 'Сучжоу',
        'guanchzhou' => 'Гуанчжоу',
        'shenchzhen' => 'Шэньчжэнь',
        'sian' => 'Сиань',
        'xian' => 'Сиань',
        'hongkong' => 'Гонконг',
        'gonkong' => 'Гонконг',
        'makao' => 'Макао',
        'guilin' => 'Гуйлинь',
        'hangzhou' => 'Ханчжоу',
        'hanchzhou' => 'Ханчжоу',
        'chendu' => 'Чэнду',
        'chengdu' => 'Чэнду',
        'dalian' => 'Далянь',
        'hainan' => 'Хайнань',
        'sanya' => 'Санья',
        'zhangjiajie' => 'Чжанцзяцзе',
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
     *     days: list<array{day_label: string, cities: ?string, body: ?string, sights: list<array{name: string, url: string, city: ?string, country: ?string}>}>,
     *     prices: list<array{hotel_name: ?string, stars: ?int, depart_on: ?string, room: ?string, nights: ?int, price_dbl_usd: ?float, price_dbl_rub: ?int, price_sngl_usd: ?float, price_sngl_rub: ?int, price_trpl_usd: ?float, price_trpl_rub: ?int}>
     * }
     */
    public function parse(string $html, string $pageUrl): array
    {
        $xpath = $this->xpath($html);
        $title = $this->title($xpath);

        if ($title === '') {
            throw new TourParseException('На странице не найден заголовок тура.');
        }

        $facts = $this->facts($xpath);
        $days = $this->days($xpath, $pageUrl);
        $prices = $this->prices($xpath);

        if ($days === [] && $prices === []) {
            throw new TourParseException('Это не страница тура China Travel: нет программы и таблицы цен.');
        }

        $nights = null;
        foreach ($prices as $price) {
            if ($price['nights']) {
                $nights = max($nights ?? 0, $price['nights']);
            }
        }

        return [
            'title' => $title,
            'country' => $this->country($xpath),
            'route' => $facts['Маршрут'] ?? null,
            'flight' => $facts['Вид перелета'] ?? null,
            'visa' => $facts['Виза'] ?? null,
            'included' => $this->blockText($xpath, 'included'),
            'excluded' => $this->blockText($xpath, 'not-included'),
            'hotels' => $this->blockText($xpath, 'tab_1'),
            'notes' => $this->blockText($xpath, 'tab_2'),
            'nights' => $nights,
            'days' => $days,
            'prices' => $prices,
        ];
    }

    /**
     * @return array{name: string, city: ?string, country: ?string, description: ?string}
     */
    public function parseSight(string $html, string $pageUrl): array
    {
        $xpath = $this->xpath($html);
        $name = $this->plain($xpath->evaluate('string(//h1[contains(@class,"headline")])'));
        [$country, $city] = $this->placeFromUrl($pageUrl);

        if ($city === null) {
            $crumbs = $this->crumbs($xpath);
            if (count($crumbs) >= 2) {
                $city = $crumbs[count($crumbs) - 2];
                if (in_array(mb_strtolower($city), ['путеводители', 'достопримечательности'], true)) {
                    $city = null;
                }
            }
        }

        $node = $xpath->query('//*[contains(@class,"ct-ckeditor-content")]')->item(0);
        $paragraphs = [];
        if ($node instanceof DOMElement) {
            foreach ($xpath->query('.//p', $node) as $paragraph) {
                $text = $this->plain($paragraph->textContent ?? '');
                if (mb_strlen($text) < 80) {
                    continue;
                }
                $paragraphs[] = $text;
                if (count($paragraphs) >= 3) {
                    break;
                }
            }
        }

        $description = $paragraphs === [] ? null : $this->clip(implode("\n\n", $paragraphs), 1800);

        return [
            'name' => $name,
            'city' => $city,
            'country' => $country,
            'description' => $description,
        ];
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    public function placeFromUrl(string $url): array
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        $parts = array_values(array_filter(explode('/', $path), fn ($part) => $part !== ''));
        $country = null;
        $city = null;
        $countryIndex = array_search('countries', $parts, true);
        if ($countryIndex !== false && isset($parts[$countryIndex + 1]) && $parts[$countryIndex + 1] === 'china') {
            $country = 'Китай';
        }
        if ($countryIndex !== false && isset($parts[$countryIndex + 1]) && $parts[$countryIndex + 1] === 'russia') {
            $country = 'Россия';
        }

        $sightIndex = array_search('sights', $parts, true);
        if ($sightIndex !== false && isset($parts[$sightIndex + 1], $parts[$sightIndex + 2])) {
            $city = self::CITIES[$parts[$sightIndex + 1]] ?? null;
        }

        return [$country, $city];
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
        $title = $this->plain($xpath->evaluate('string(//h1[contains(@class,"headline")])'));
        $title = preg_replace('/^Тур:\s*/u', '', $title) ?? $title;
        $title = trim($title);

        if (preg_match('/^["«](.+)["»]$/u', $title, $match) === 1) {
            return trim($match[1]);
        }

        return $title;
    }

    /**
     * @return array<string, string>
     */
    private function facts(DOMXPath $xpath): array
    {
        $facts = [];
        foreach ($xpath->query('//li[contains(@class,"list-group-item")]') as $item) {
            if (! $item instanceof DOMElement) {
                continue;
            }
            $label = $this->plain($xpath->evaluate('string(.//b[1])', $item));
            $label = trim($label, " :\t");
            if ($label === '' || $label === 'Категории тура') {
                continue;
            }
            $value = $this->plain($item->textContent ?? '');
            $value = preg_replace('/^'.preg_quote($label, '/').'\s*/u', '', $value) ?? $value;
            $value = trim($value, ' :');
            if ($value !== '') {
                $facts[$label] = $value;
            }
        }

        return $facts;
    }

    private function country(DOMXPath $xpath): ?string
    {
        $crumbs = $this->crumbs($xpath);
        foreach ($crumbs as $crumb) {
            if (in_array($crumb, ['Китай', 'Россия'], true)) {
                return $crumb;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function crumbs(DOMXPath $xpath): array
    {
        $crumbs = [];
        foreach ($xpath->query('//ul[contains(@class,"breadcrumb")]/li') as $item) {
            $text = $this->plain($item->textContent ?? '');
            if ($text !== '') {
                $crumbs[] = $text;
            }
        }

        return $crumbs;
    }

    private function blockText(DOMXPath $xpath, string $id): ?string
    {
        $node = $xpath->query('//*[@id="'.$id.'"]//*[contains(@class,"ct-ckeditor-content")]')->item(0);
        if (! $node instanceof DOMNode) {
            return null;
        }

        $text = $this->nodeToText($node);
        $text = preg_replace("/\n{3,}/u", "\n\n", $text) ?? $text;
        $text = trim($text);

        return $text === '' ? null : $text;
    }

    public function linkType(string $href): ?string
    {
        $path = (string) parse_url($href, PHP_URL_PATH);
        if (str_contains($path, '/hotels/')) {
            $parts = array_values(array_filter(explode('/', $path), fn ($part) => $part !== ''));
            $index = array_search('hotels', $parts, true);

            return $index !== false && isset($parts[$index + 2]) ? 'hotel' : null;
        }

        if (! str_contains($path, '/sights/')) {
            return null;
        }

        $parts = array_values(array_filter(explode('/', $path), fn ($part) => $part !== ''));
        $index = array_search('sights', $parts, true);
        if ($index === false || ! isset($parts[$index + 2])) {
            return null;
        }

        return $parts[$index + 1] === $parts[$index + 2] ? 'city' : 'sight';
    }

    /**
     * @return array{name: string, city: ?string, country: ?string, description: ?string}
     */
    public function parseHotel(string $html, string $pageUrl): array
    {
        $xpath = $this->xpath($html);
        $heading = $this->plain($xpath->evaluate('string(//h1)'));
        $name = trim((string) preg_replace('/^Отель\s+/u', '', explode(' — ', $heading)[0]));
        $place = explode(',', explode(' — ', $heading)[1] ?? '');
        $city = trim($place[0] ?? '') ?: null;
        $country = trim($place[1] ?? '') ?: null;

        $byClass = fn (string $class) => $this->plain($xpath->evaluate(
            'string(//*[contains(concat(" ", normalize-space(@class), " "), " '.$class.' ")])'
        ));

        $stars = mb_substr_count($byClass('ott-hotel-stars'), '★');
        $rating = $this->plain($xpath->evaluate(
            'string(//*[contains(@class,"ott-commercial-summary__item--rating")]//*[contains(@class,"ott-commercial-summary__value")])'
        ));
        $rating = $rating !== '' ? $rating.' из 10' : '';

        $lines = [];
        $summary = array_filter([
            $stars > 0 ? $stars.'★' : null,
            $rating !== '' ? 'рейтинг гостей '.$rating : null,
        ]);
        if ($summary !== []) {
            $lines[] = 'Отель '.implode(', ', $summary).'.';
        }

        $facts = [];
        foreach ($xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " ott-hotel-fact ")]') as $fact) {
            $text = $this->plain($fact->textContent ?? '');
            if ($text !== '') {
                $facts[] = $text;
            }
        }
        if ($facts !== []) {
            $lines[] = implode(' · ', $facts).'.';
        }

        $location = $byClass('ott-location-card');
        $location = trim((string) preg_replace('/\s*(Координаты:.*|Открыть на карте)$/u', '', $location));
        if ($location !== '') {
            $lines[] = 'Адрес: '.$location.'.';
        }

        $amenities = [];
        foreach ($xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " ott-amenity-group ")]') as $group) {
            $title = $this->plain($xpath->evaluate('string(.//h3)', $group));
            $items = [];
            foreach ($xpath->query('.//li', $group) as $item) {
                $text = $this->plain($item->textContent ?? '');
                if ($text !== '') {
                    $items[] = $text;
                }
            }
            if ($items !== []) {
                $amenities[] = ($title !== '' ? $title.': ' : '').implode(', ', array_slice($items, 0, 8));
            }
            if (count($amenities) >= 3) {
                break;
            }
        }
        if ($amenities !== []) {
            $lines[] = implode(".\n\n", $amenities).'.';
        }

        if ($city === null) {
            [, $city] = $this->placeFromUrl($pageUrl);
        }

        return [
            'name' => $name !== '' ? $name : $heading,
            'city' => $city,
            'country' => $country,
            'description' => $lines === [] ? null : implode("\n\n", $lines),
        ];
    }

    /**
     * @return array{name: string, city: ?string, country: ?string, description: ?string, photos: list<string>}
     */
    public function parsePlace(string $html, string $pageUrl): array
    {
        $hotel = $this->linkType($pageUrl) === 'hotel';
        $place = $hotel ? $this->parseHotel($html, $pageUrl) : $this->parseSight($html, $pageUrl);
        $place['photos'] = $this->photos($html, $pageUrl, $hotel);

        return $place;
    }

    /**
     * @return list<string>
     */
    public function photos(string $html, string $pageUrl, bool $hotel = false): array
    {
        $xpath = $this->xpath($html);
        $scope = $hotel
            ? '//*[contains(concat(" ", normalize-space(@class), " "), " ott-hotel-gallery ")]'
            : '//*[contains(concat(" ", normalize-space(@class), " "), " ct-ckeditor-content ")]';
        $host = strtolower((string) parse_url($pageUrl, PHP_URL_HOST));

        $candidates = [];
        foreach ($xpath->query($scope.'//img') as $img) {
            if ($img instanceof DOMElement) {
                $candidates[] = $img->getAttribute('data-src') ?: $img->getAttribute('src');
            }
        }
        foreach ($xpath->query($scope.'//a[@href]') as $link) {
            if ($link instanceof DOMElement) {
                $candidates[] = $link->getAttribute('href');
            }
        }

        $photos = [];
        foreach ($candidates as $candidate) {
            $candidate = trim(html_entity_decode($candidate, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($candidate === '' || str_starts_with($candidate, 'data:')) {
                continue;
            }
            $absolute = $this->absolute($pageUrl, $candidate);
            $path = strtolower((string) parse_url($absolute, PHP_URL_PATH));
            if (! preg_match('/\.(jpe?g|png|webp)$/', $path) || ! str_contains($path, '/media/')) {
                continue;
            }
            if (strtolower((string) parse_url($absolute, PHP_URL_HOST)) !== $host) {
                continue;
            }
            $photos[$absolute] = $absolute;
            if (count($photos) >= 12) {
                break;
            }
        }

        return array_values($photos);
    }

    /**
     * @return list<array{day_label: string, cities: ?string, body: ?string, sights: list<array{name: string, url: string, type: string, city: ?string, country: ?string}>, links: list<array{label: string, url: string}>}>
     */
    private function days(DOMXPath $xpath, string $pageUrl): array
    {
        $days = [];
        foreach ($xpath->query('//*[@id="tour-program-table"]//tbody/tr') as $row) {
            if (! $row instanceof DOMElement) {
                continue;
            }
            $cells = [];
            foreach ($row->getElementsByTagName('td') as $cell) {
                $cells[] = $cell;
            }
            if (count($cells) < 3) {
                continue;
            }

            $cities = [];
            foreach ($xpath->query('.//a[contains(@class,"ct-tour-region-badge")]', $cells[1]) as $badge) {
                $city = $this->plain($badge->textContent ?? '');
                if ($city !== '') {
                    $cities[] = $city;
                }
            }

            $sights = [];
            $links = [];
            $pageHost = strtolower((string) parse_url($pageUrl, PHP_URL_HOST));
            foreach ($xpath->query('.//a[@href]', $cells[2]) as $link) {
                if (! $link instanceof DOMElement) {
                    continue;
                }
                $href = html_entity_decode($link->getAttribute('href'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $type = $this->linkType($href);
                if ($type === null) {
                    continue;
                }
                $absolute = $this->absolute($pageUrl, $href);
                if (strtolower((string) parse_url($absolute, PHP_URL_HOST)) !== $pageHost) {
                    continue;
                }
                $label = $this->plain($link->textContent ?? '');
                if ($label === '') {
                    continue;
                }
                $links[] = ['label' => $label, 'url' => $absolute];
                if (isset($sights[$absolute])) {
                    continue;
                }
                [$country, $city] = $this->placeFromUrl($absolute);
                $sights[$absolute] = [
                    'name' => $label,
                    'url' => $absolute,
                    'type' => $type,
                    'city' => $city ?? ($cities[0] ?? null),
                    'country' => $country,
                ];
            }

            $bodyText = '';
            foreach ($cells[2]->childNodes as $child) {
                $bodyText .= $this->nodeToText($child);
            }
            $body = trim(preg_replace("/\n{3,}/u", "\n\n", $bodyText) ?? '');
            $days[] = [
                'day_label' => $this->plain($cells[0]->textContent ?? '') ?: 'День',
                'cities' => $cities === [] ? null : implode(', ', array_unique($cities)),
                'body' => $body === '' ? null : $body,
                'sights' => array_values($sights),
                'links' => $links,
            ];
        }

        return $days;
    }

    /**
     * @return list<array{hotel_name: ?string, stars: ?int, depart_on: ?string, room: ?string, nights: ?int, price_dbl_usd: ?float, price_dbl_rub: ?int, price_sngl_usd: ?float, price_sngl_rub: ?int, price_trpl_usd: ?float, price_trpl_rub: ?int}>
     */
    private function prices(DOMXPath $xpath): array
    {
        $prices = [];
        $tables = $xpath->query('//*[@id="tour-price-section"]//table[contains(@class,"table")]');
        foreach ($tables as $table) {
            if (! $table instanceof DOMElement) {
                continue;
            }
            $headers = [];
            foreach ($xpath->query('.//thead//th', $table) as $header) {
                $headers[] = $this->plain($header->textContent ?? '');
            }
            if (! isset($headers[0]) || ! str_contains(mb_strtolower($headers[0]), 'дата')) {
                continue;
            }

            $hotelName = null;
            $stars = null;
            $hotel = $xpath->query('preceding::div[contains(concat(" ", normalize-space(@class), " "), " tour-hotel ")][1]', $table)->item(0);
            if ($hotel instanceof DOMElement) {
                $hotelName = $this->plain($xpath->evaluate('string(.//b)', $hotel)) ?: null;
                $filled = $xpath->query('.//i[contains(@class,"fa-star") and not(contains(@class,"fa-star-o"))]', $hotel);
                $stars = $filled->length > 0 ? $filled->length : null;
            }

            $columns = [];
            foreach (array_slice($headers, 2) as $index => $header) {
                $key = $this->occupancyKey($header);
                if ($key) {
                    $columns[$index] = $key;
                }
            }

            foreach ($xpath->query('./tbody/tr', $table) as $row) {
                if (! $row instanceof DOMElement) {
                    continue;
                }
                $cells = [];
                foreach ($row->childNodes as $child) {
                    if ($child instanceof DOMElement && strtolower($child->tagName) === 'td') {
                        $cells[] = $child;
                    }
                }
                if (count($cells) < 2) {
                    continue;
                }

                $dateText = $this->plain($cells[0]->textContent ?? '');
                $departOn = null;
                if (preg_match('/(\d{2})\.(\d{2})\.(\d{4})/u', $dateText, $match)) {
                    $departOn = $match[3].'-'.$match[2].'-'.$match[1];
                }

                $roomText = $this->plain($cells[1]->textContent ?? '');
                $nights = null;
                if (preg_match('/(\d+)\s*ноч/u', $roomText, $match)) {
                    $nights = (int) $match[1];
                    $roomText = trim(preg_replace('/\d+\s*ноч\S*/u', '', $roomText) ?? $roomText);
                }
                $roomText = trim($roomText, ' ,');

                $rowPrices = [
                    'hotel_name' => $hotelName,
                    'stars' => $stars,
                    'depart_on' => $departOn,
                    'room' => $roomText === '' ? null : $roomText,
                    'nights' => $nights,
                    'price_dbl_usd' => null,
                    'price_dbl_rub' => null,
                    'price_sngl_usd' => null,
                    'price_sngl_rub' => null,
                    'price_trpl_usd' => null,
                    'price_trpl_rub' => null,
                ];

                foreach ($columns as $index => $key) {
                    $cell = $cells[$index + 2] ?? null;
                    if (! $cell instanceof DOMElement) {
                        continue;
                    }
                    $usd = $this->plain($xpath->evaluate('string(.//*[contains(@class,"price-usd")])', $cell));
                    $rub = $this->plain($xpath->evaluate('string(.//*[contains(@class,"price-rub")])', $cell));
                    $rowPrices['price_'.$key.'_usd'] = $this->money($usd, false);
                    $rowPrices['price_'.$key.'_rub'] = $this->money($rub, true);
                }

                if ($departOn || $rowPrices['price_dbl_usd'] || $rowPrices['price_sngl_usd'] || $rowPrices['price_trpl_usd']) {
                    $prices[] = $rowPrices;
                }
            }
        }

        return $prices;
    }

    private function occupancyKey(string $header): ?string
    {
        $header = mb_strtoupper($header);
        if (str_contains($header, 'DBL') || str_contains($header, '1/2')) {
            return 'dbl';
        }
        if (str_contains($header, 'SNGL') || str_contains($header, 'SGL')) {
            return 'sngl';
        }
        if (str_contains($header, 'TRPL') || str_contains($header, 'TPL')) {
            return 'trpl';
        }

        return null;
    }

    private function money(string $value, bool $integer): float|int|null
    {
        if (! preg_match('/([\d\s]+(?:[.,]\d+)?)/u', $value, $match)) {
            return null;
        }
        $number = (float) str_replace([' ', ','], ['', '.'], $match[1]);
        if ($number <= 0) {
            return null;
        }

        return $integer ? (int) round($number) : $number;
    }

    private function nodeToText(DOMNode $node): string
    {
        if ($node instanceof \DOMText) {
            return preg_replace('/[ \t]+/u', ' ', $node->textContent) ?? '';
        }

        if (! $node instanceof DOMElement) {
            $text = '';
            foreach ($node->childNodes as $child) {
                $text .= $this->nodeToText($child);
            }

            return $text;
        }

        $name = strtolower($node->tagName);
        if (in_array($name, ['script', 'style'], true)) {
            return '';
        }

        if ($name === 'br') {
            return "\n";
        }

        $inner = '';
        foreach ($node->childNodes as $child) {
            $inner .= $this->nodeToText($child);
        }
        $inner = trim($inner);

        if ($name === 'li') {
            return ($inner === '' ? '' : '• '.$inner)."\n";
        }

        if (in_array($name, ['p', 'div', 'h2', 'h3', 'h4', 'tr', 'table'], true)) {
            return ($inner === '' ? '' : $inner)."\n";
        }

        if (in_array($name, ['td', 'th'], true)) {
            return $inner === '' ? '' : $inner.' | ';
        }

        return $inner;
    }

    private function absolute(string $pageUrl, string $href): string
    {
        $href = trim($href);
        if (preg_match('#^https?://#i', $href)) {
            return strtok($href, '#') ?: $href;
        }
        $parts = parse_url($pageUrl);
        $origin = ($parts['scheme'] ?? 'https').'://'.($parts['host'] ?? '');
        if (isset($parts['port'])) {
            $origin .= ':'.$parts['port'];
        }
        if (str_starts_with($href, '/')) {
            return $origin.strtok($href, '#');
        }

        return $origin.'/'.ltrim(strtok($href, '#') ?: $href, '/');
    }

    private function plain(string $value): string
    {
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = str_replace("\xc2\xa0", ' ', $value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return trim($value);
    }

    private function clip(string $text, int $limit): string
    {
        if (mb_strlen($text) <= $limit) {
            return $text;
        }

        $cut = mb_substr($text, 0, $limit);
        $sentence = mb_strrpos($cut, '.');
        if ($sentence !== false && $sentence > (int) ($limit * 0.6)) {
            return trim(mb_substr($cut, 0, $sentence + 1));
        }

        return trim($cut).'…';
    }
}
