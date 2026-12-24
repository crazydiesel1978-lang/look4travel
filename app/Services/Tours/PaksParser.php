<?php

namespace App\Services\Tours;

use DOMDocument;
use DOMElement;
use DOMXPath;

class PaksParser
{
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
     *     days: list<array{day_label: string, cities: ?string, summary: ?string, body: ?string, photos: list<string>, sights: list<array{name: string, url: string, type: string, city: ?string, country: ?string}>, links: list<array{label: string, url: string}>}>,
     *     prices: list<array{hotel_name: ?string, stars: ?int, depart_on: ?string, room: ?string, nights: ?int, price_dbl_usd: ?float, price_dbl_rub: ?int, price_sngl_usd: ?float, price_sngl_rub: ?int, price_trpl_usd: ?float, price_trpl_rub: ?int}>
     * }
     */
    public function parse(string $html, string $pageUrl): array
    {
        $xpath = $this->xpath($html);
        $title = $this->title($xpath);
        if ($title === '') {
            throw new TourParseException('На странице PAKS не найден заголовок тура.');
        }

        $days = $this->days($xpath);
        $priceRub = $this->fromPriceRub($xpath);
        $dates = $this->departureDates($xpath);
        if ($days === [] && $priceRub === null) {
            throw new TourParseException('Это не страница тура PAKS: нет программы и цены.');
        }

        return [
            'title' => $title,
            'country' => $this->country($pageUrl, $title),
            'route' => $this->route($title),
            'flight' => $this->flight($days),
            'visa' => null,
            'included' => $this->includeBlock($xpath, 'В стоимость тура входит'),
            'excluded' => $this->includeBlock($xpath, 'В стоимость тура НЕ входит'),
            'hotels' => $this->hotels($days),
            'notes' => $this->meals($days),
            'nights' => $this->nights($title),
            'photos' => $this->photos($xpath, $pageUrl),
            'days' => $days,
            'prices' => $this->prices($dates, $priceRub, $this->nights($title)),
        ];
    }

    /**
     * @return array{name: string, city: ?string, country: ?string, description: ?string, photos: list<string>}
     */
    public function parsePlace(string $html, string $pageUrl): array
    {
        return [
            'name' => 'Место',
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
        return $this->plain($xpath->evaluate('string(//h1[contains(@class,"inner-page__title")]|//h1)'));
    }

    private function country(string $pageUrl, string $title): ?string
    {
        $path = strtolower((string) parse_url($pageUrl, PHP_URL_PATH));
        if (str_contains($path, '/china/') || str_contains(mb_strtolower($title), 'китай')) {
            return 'Китай';
        }

        return null;
    }

    private function route(string $title): ?string
    {
        if (preg_match('/\.\s*([^.()]+?)\s*\(\s*\d+\s*дн/ui', $title, $match)) {
            $route = trim(preg_replace('/\s*-\s*/u', ' - ', $match[1]) ?? $match[1]);

            return $route !== '' ? $route : null;
        }

        return null;
    }

    private function nights(string $title): ?int
    {
        if (preg_match('/(\d+)\s*дн\p{L}*\s*\/\s*(\d+)\s*ноч/ui', $title, $match)) {
            return (int) $match[2];
        }

        return null;
    }

    /**
     * @return list<array{day_label: string, cities: ?string, summary: ?string, body: ?string, photos: list<string>, sights: list<array{name: string, url: string, type: string, city: ?string, country: ?string}>, links: list<array{label: string, url: string}>}>
     */
    private function days(DOMXPath $xpath): array
    {
        $days = [];
        foreach ($xpath->query('//ul[contains(@class,"tour__program")]/li[contains(@class,"accordion__item")]') as $item) {
            if (! $item instanceof DOMElement) {
                continue;
            }

            $heading = $this->plain($xpath->evaluate('string(.//*[contains(@class,"accordion__title")])', $item));
            if (! preg_match('/^(\d+)\s*день\.?\s*(.*)$/ui', $heading, $match)) {
                continue;
            }

            $content = $xpath->query('.//*[contains(@class,"accordion__content")]', $item)->item(0);
            $paragraphs = [];
            if ($content instanceof DOMElement) {
                foreach ($xpath->query('.//p', $content) as $paragraph) {
                    $text = $this->plain($paragraph->textContent ?? '');
                    if ($text !== '') {
                        $paragraphs[] = $text;
                    }
                }
            }

            $body = trim(implode("\n", $paragraphs));
            $cities = $this->plain($match[2]);
            $days[] = [
                'day_label' => ((int) $match[1]).' день',
                'cities' => $cities !== '' ? $cities : null,
                'summary' => $paragraphs[0] ?? null,
                'body' => $body !== '' ? $body : null,
                'photos' => [],
                'sights' => [],
                'links' => [],
            ];
        }

        return $days;
    }

    private function fromPriceRub(DOMXPath $xpath): ?int
    {
        $text = $this->plain($xpath->evaluate('string(//*[contains(@class,"tour-info__price")])'));
        if (preg_match('/от\s*(\d[\d\s]*)\s*₽/ui', $text, $match)) {
            return (int) preg_replace('/\D+/', '', $match[1]);
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function departureDates(DOMXPath $xpath): array
    {
        $dates = [];
        foreach ($xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " tour-calendar__month ")]') as $month) {
            if (! $month instanceof DOMElement) {
                continue;
            }
            $label = $this->plain($xpath->evaluate('string(.//*[contains(@class,"tour-calendar__month-name")])', $month));
            if (! preg_match('/^([а-яё]+)\s+(20\d{2})$/ui', $label, $match)) {
                continue;
            }
            $monthNumber = $this->monthNumber($match[1]);
            $year = (int) $match[2];
            if ($monthNumber === null) {
                continue;
            }
            foreach ($xpath->query('.//*[contains(@class,"tour-calendar__day_selected")]', $month) as $day) {
                $dom = (int) $this->plain($day->textContent ?? '');
                if ($dom > 0 && checkdate($monthNumber, $dom, $year)) {
                    $dates[] = sprintf('%04d-%02d-%02d', $year, $monthNumber, $dom);
                }
            }
        }

        $dates = array_values(array_unique($dates));
        sort($dates);

        return $dates;
    }

    private function monthNumber(string $name): ?int
    {
        $name = mb_strtolower($name);
        foreach ([
            'январ' => 1,
            'феврал' => 2,
            'март' => 3,
            'апрел' => 4,
            'май' => 5,
            'мая' => 5,
            'июн' => 6,
            'июл' => 7,
            'август' => 8,
            'сентябр' => 9,
            'октябр' => 10,
            'ноябр' => 11,
            'декабр' => 12,
        ] as $needle => $number) {
            if (str_starts_with($name, $needle)) {
                return $number;
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $dates
     * @return list<array{hotel_name: ?string, stars: ?int, depart_on: ?string, room: ?string, nights: ?int, price_dbl_usd: ?float, price_dbl_rub: ?int, price_sngl_usd: ?float, price_sngl_rub: ?int, price_trpl_usd: ?float, price_trpl_rub: ?int}>
     */
    private function prices(array $dates, ?int $rub, ?int $nights): array
    {
        if ($dates === []) {
            if ($rub === null) {
                return [];
            }

            return [$this->priceRow(null, $nights, $rub)];
        }

        $prices = [];
        foreach ($dates as $departOn) {
            $prices[] = $this->priceRow($departOn, $nights, $rub);
        }

        return $prices;
    }

    /**
     * @return array{hotel_name: ?string, stars: ?int, depart_on: ?string, room: ?string, nights: ?int, price_dbl_usd: ?float, price_dbl_rub: ?int, price_sngl_usd: ?float, price_sngl_rub: ?int, price_trpl_usd: ?float, price_trpl_rub: ?int}
     */
    private function priceRow(?string $departOn, ?int $nights, ?int $rub): array
    {
        return [
            'hotel_name' => null,
            'stars' => null,
            'depart_on' => $departOn,
            'room' => null,
            'nights' => $nights,
            'price_dbl_usd' => null,
            'price_dbl_rub' => $rub,
            'price_sngl_usd' => null,
            'price_sngl_rub' => null,
            'price_trpl_usd' => null,
            'price_trpl_rub' => null,
        ];
    }

    private function includeBlock(DOMXPath $xpath, string $heading): ?string
    {
        foreach ($xpath->query('//*[contains(@class,"tour-includes__title")]') as $title) {
            if (! $title instanceof DOMElement) {
                continue;
            }
            if (! str_contains($this->plain($title->textContent ?? ''), $heading)) {
                continue;
            }
            $column = $title->parentNode;
            if (! $column instanceof DOMElement) {
                continue;
            }
            $lines = [];
            foreach ($xpath->query('.//li', $column) as $item) {
                $text = $this->plain($item->textContent ?? '');
                $text = preg_replace('/^\d+\.\s*/u', '', $text) ?? $text;
                if ($text !== '') {
                    $lines[] = '• '.$text;
                }
            }
            if ($lines !== []) {
                return implode("\n", $lines);
            }
        }

        return null;
    }

    /**
     * @param  list<array{body: ?string}>  $days
     */
    private function hotels(array $days): ?string
    {
        $lines = [];
        foreach ($days as $day) {
            $body = (string) ($day['body'] ?? '');
            if (! preg_match_all('/отел[ьяею]\s+([A-ZА-ЯЁ][^.;\n]*?)(?:\s*или аналогичн\p{L}*|[.;]|$)/u', $body, $matches)) {
                continue;
            }
            foreach ($matches[1] as $hotel) {
                $hotel = trim($hotel, " \t,.;");
                if ($hotel === '' || mb_strlen($hotel) < 4) {
                    continue;
                }
                $lines['• '.$hotel] = '• '.$hotel;
            }
        }

        if ($lines === []) {
            return null;
        }

        $lines[] = '*Отели могут быть заменены на аналогичные';

        return implode("\n", array_values($lines));
    }

    /**
     * @param  list<array{day_label: string, body: ?string}>  $days
     */
    private function meals(array $days): ?string
    {
        $lines = [];
        foreach ($days as $day) {
            if (preg_match('/Питание:\s*(.+)$/umi', (string) ($day['body'] ?? ''), $match)) {
                $lines[] = $day['day_label'].': '.$this->plain($match[1]);
            }
        }

        return $lines !== [] ? "Питание по программе:\n".implode("\n", $lines) : null;
    }

    /**
     * @param  list<array{body: ?string}>  $days
     */
    private function flight(array $days): ?string
    {
        $parts = [];
        foreach ($days as $day) {
            $body = (string) ($day['body'] ?? '');
            if (preg_match('/(?:рейс|вылет)[^\n]*/ui', $body, $match)) {
                $parts[] = $this->plain($match[0]);
            }
        }

        return $parts !== [] ? implode('. ', array_values(array_unique($parts))) : null;
    }

    /**
     * @return list<string>
     */
    private function photos(DOMXPath $xpath, string $pageUrl): array
    {
        $photos = [];
        foreach ($xpath->query('//*[contains(@class,"tour__gallery-slider")]//a[contains(@class,"gallery-slider__link")]/@href') as $href) {
            $absolute = $this->absoluteUrl($pageUrl, (string) $href->nodeValue);
            if ($absolute !== null) {
                $photos[$absolute] = $absolute;
            }
        }

        return array_values($photos);
    }

    private function absoluteUrl(string $base, string $href): ?string
    {
        $href = trim(html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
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

        return $origin.'/'.$href;
    }

    private function plain(?string $value): string
    {
        $value = html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = str_replace("\u{00a0}", ' ', $value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return trim($value);
    }
}
