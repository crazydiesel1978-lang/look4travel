<?php

namespace App\Services\Tours;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

class ItmGroupParser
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
     *     variants: list<array{title: string, days_count: ?int, nights: ?int, weekday: ?int, weekday_label: ?string, days: list<array{day_label: string, cities: ?string, summary: ?string, body: ?string, photos: list<string>, sights: list<array{name: string, url: string, type: string, city: ?string, country: ?string}>, links: list<array{label: string, url: string}>}>}>,
     *     prices: list<array{hotel_name: ?string, stars: ?int, depart_on: ?string, room: ?string, nights: ?int, weekday: ?int, price_dbl_usd: ?float, price_dbl_rub: ?int, price_sngl_usd: ?float, price_sngl_rub: ?int, price_trpl_usd: ?float, price_trpl_rub: ?int}>
     * }
     */
    public function parse(string $html, string $pageUrl): array
    {
        $xpath = $this->xpath($html);
        $title = $this->title($xpath);
        if ($title === '') {
            throw new TourParseException('На странице ITM Group не найден заголовок тура.');
        }

        $main = $this->mainInfo($xpath);
        $programs = $this->durationPrograms($xpath);
        $sourceDays = $this->days($xpath, $pageUrl);
        $variants = $this->programVariants($sourceDays, $programs);
        $days = $variants === [] ? $this->plainDays($sourceDays) : $variants[0]['days'];
        [$usd, $rub] = $this->fromPrice($xpath);
        $nights = $programs[0]['nights'] ?? $main['nights'] ?? $this->nightsFromDurationText($xpath);
        $dates = $main['dates'] ?? [];
        if ($dates === []) {
            $dates = $this->datesFromPrograms($programs);
        }
        if ($dates === []) {
            $dates = $this->datesFromOfferLinks($xpath);
        }

        if ($days === [] && $usd === null && $rub === null) {
            throw new TourParseException('Это не страница тура ITM Group: нет программы и цены.');
        }

        $photos = [];
        foreach ($sourceDays as $day) {
            foreach ($day['photos'] as $photo) {
                $photos[$photo] = $photo;
            }
        }

        $prices = $variants === []
            ? $this->pricesFromDates($dates, $usd, $rub, $nights)
            : $this->pricesFromPrograms($programs, $usd, $rub);

        return [
            'title' => $title,
            'country' => $main['country'] ?? $this->countryFallback($xpath, $title),
            'route' => $main['route'] ?? $this->routeFromPrograms($programs),
            'flight' => $main['flight'] ?? $this->guessFlight($sourceDays),
            'visa' => null,
            'included' => $this->bulletBlock($xpath, 'В стоимость тура входит'),
            'excluded' => $this->bulletBlock($xpath, 'Дополнительно оплачивается'),
            'hotels' => $main['hotels'] ?? null,
            'notes' => $main['notes'] ?? null,
            'nights' => $nights,
            'photos' => array_values($photos),
            'days' => $days,
            'variants' => $variants,
            'prices' => $prices,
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
        $h1 = $this->plain($xpath->evaluate('string(//h1)'));
        if ($h1 !== '') {
            $h1 = preg_replace('/\s*-\s*туры из Москвы.*$/ui', '', $h1) ?? $h1;

            return trim($h1, " \t\n\r\0\x0B\"«»");
        }

        return '';
    }

    /**
     * @return array{country: ?string, route: ?string, nights: ?int, flight: ?string, hotels: ?string, notes: ?string, dates: list<string>}
     */
    private function mainInfo(DOMXPath $xpath): array
    {
        $section = $this->collapsibleByHeading($xpath, 'Основная информация по туру');
        if (! $section instanceof DOMElement) {
            return [
                'country' => null,
                'route' => null,
                'nights' => null,
                'flight' => null,
                'hotels' => null,
                'notes' => null,
                'dates' => [],
            ];
        }

        $content = $xpath->query('.//*[contains(@class,"content")]', $section)->item(0);
        $root = $content instanceof DOMElement ? $content : $section;
        $text = $this->nodeToText($root);

        $route = null;
        if (preg_match('/по маршруту:\s*([^\n.]+)/ui', $text, $match)) {
            $route = $this->plain($match[1]);
            $route = preg_replace('/\s*Giraffe Manor Park в\s*/ui', ' ', (string) $route) ?: $route;
            $route = trim((string) preg_replace('/\s*-\s*/u', ' - ', (string) $route));
            $route = trim((string) preg_replace('/\s+/u', ' ', $route));
        }

        $nights = null;
        if (preg_match('/(\d+)\s*дней\s*\/\s*(\d+)\s*ноч/ui', $text, $match)) {
            $nights = (int) $match[2];
        } elseif (preg_match('/(\d+)\s*ноч/ui', $text, $match)) {
            $nights = (int) $match[1];
        }

        $flight = null;
        if (preg_match('/Перелет:\s*([^\n]+)/ui', $text, $match)) {
            $flight = $this->plain($match[1]);
        }

        $hotels = $this->hotelsFromMain($xpath, $root);
        $dates = $this->departureDates($text);
        $notes = $this->notesFromMain($xpath, $root);

        $country = null;
        if (preg_match('/туры в\s+([А-ЯЁA-Z][\p{L}\-]+)/u', $text, $match)) {
            $country = $this->plain($match[1]);
        }

        return [
            'country' => $country,
            'route' => $route !== '' ? $route : null,
            'nights' => $nights,
            'flight' => $flight !== '' ? $flight : null,
            'hotels' => $hotels,
            'notes' => $notes,
            'dates' => $dates,
        ];
    }

    private function hotelsFromMain(DOMXPath $xpath, DOMElement $root): ?string
    {
        $lines = [];
        $capture = false;
        foreach ($xpath->query('.//*', $root) as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($node->nodeName);
            if ($tag === 'h4') {
                $heading = $this->plain($node->textContent ?? '');
                $capture = str_contains(mb_strtolower($heading), 'проживание');

                continue;
            }
            if (! $capture) {
                continue;
            }
            if ($tag === 'h4') {
                break;
            }
            if ($tag === 'li') {
                $text = $this->plain($node->textContent ?? '');
                if ($text !== '') {
                    $lines[] = '• '.$text;
                }
            }
            if ($tag === 'p' && str_contains(mb_strtolower($this->plain($node->textContent ?? '')), 'питание')) {
                $text = $this->plain($node->textContent ?? '');
                if ($text !== '') {
                    $lines[] = $text;
                }
            }
            if ($tag === 'p' && str_contains(mb_strtolower($this->plain($node->textContent ?? '')), 'могут быть заменены')) {
                // usually in previous paragraph; ignore
            }
            if ($tag === 'h4' || ($tag === 'p' && str_starts_with(mb_strtolower($this->plain($node->textContent ?? '')), 'перелет'))) {
                break;
            }
        }

        if ($lines === []) {
            return null;
        }

        $lines[] = '*Отели могут быть заменены на аналогичные';

        return implode("\n", array_values(array_unique($lines)));
    }

    private function notesFromMain(DOMXPath $xpath, DOMElement $root): ?string
    {
        $parts = [];
        foreach ($xpath->query('./p|./ul', $root) as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }
            if (strtolower($node->nodeName) === 'ul') {
                continue;
            }
            $text = $this->plain($node->textContent ?? '');
            if ($text === '' || str_contains(mb_strtolower($text), 'фотографии из открытых')) {
                continue;
            }
            if (preg_match('/^(экскурсионные|программа маршрута|по вторникам|проживание|питание|перелет)/ui', $text)) {
                if (str_starts_with(mb_strtolower($text), 'программа маршрута')) {
                    $parts[] = $text;
                } elseif (preg_match('/^экскурсионные групповые/ui', $text)) {
                    $parts[] = $text;
                }
            }
        }

        $excursions = [];
        $capture = false;
        foreach ($xpath->query('.//*', $root) as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }
            if (strtolower($node->nodeName) === 'p' && str_contains($this->plain($node->textContent ?? ''), 'Экскурсии с русскоговорящим')) {
                $capture = true;

                continue;
            }
            if ($capture && strtolower($node->nodeName) === 'li') {
                $text = $this->plain($node->textContent ?? '');
                if ($text !== '') {
                    $excursions[] = '• '.$text;
                }
            }
            if ($capture && strtolower($node->nodeName) === 'p' && ! str_contains($this->plain($node->textContent ?? ''), 'Экскурсии')) {
                break;
            }
            if ($capture && strtolower($node->nodeName) === 'h4') {
                break;
            }
        }

        $notes = trim(implode("\n\n", array_filter([
            implode("\n", $parts),
            $excursions !== [] ? "Экскурсии по программе:\n".implode("\n", $excursions) : null,
        ])));

        return $notes !== '' ? $notes : null;
    }

    /**
     * @return list<string> Y-m-d
     */
    private function departureDates(string $text): array
    {
        $dates = [];
        // Keep each year on its own line — do not let \s swallow the next "2027：" block.
        if (! preg_match_all('/(20\d{2})\s*[：:]\s*([0-9., \t]+)/u', $text, $years, PREG_SET_ORDER)) {
            return [];
        }

        foreach ($years as $yearBlock) {
            $year = (int) $yearBlock[1];
            if (! preg_match_all('/(\d{1,2})\.(\d{1,2})/u', $yearBlock[2], $days, PREG_SET_ORDER)) {
                continue;
            }
            foreach ($days as $day) {
                $month = (int) $day[2];
                $dom = (int) $day[1];
                if (! checkdate($month, $dom, $year)) {
                    continue;
                }
                $dates[] = sprintf('%04d-%02d-%02d', $year, $month, $dom);
            }
        }

        sort($dates);

        return array_values(array_unique($dates));
    }

    /**
     * @param  list<string>  $dates
     * @return list<array{hotel_name: ?string, stars: ?int, depart_on: ?string, room: ?string, nights: ?int, weekday: ?int, price_dbl_usd: ?float, price_dbl_rub: ?int, price_sngl_usd: ?float, price_sngl_rub: ?int, price_trpl_usd: ?float, price_trpl_rub: ?int}>
     */
    private function pricesFromDates(array $dates, ?float $usd, ?int $rub, ?int $nights, ?int $weekday = null): array
    {
        if ($dates === []) {
            if ($usd === null && $rub === null) {
                return [];
            }

            return [$this->priceRow(null, $nights, $weekday, $usd, $rub)];
        }

        $prices = [];
        foreach ($dates as $departOn) {
            $prices[] = $this->priceRow($departOn, $nights, $weekday, $usd, $rub);
        }

        return $prices;
    }

    /**
     * @return array{hotel_name: ?string, stars: ?int, depart_on: ?string, room: ?string, nights: ?int, weekday: ?int, price_dbl_usd: ?float, price_dbl_rub: ?int, price_sngl_usd: ?float, price_sngl_rub: ?int, price_trpl_usd: ?float, price_trpl_rub: ?int}
     */
    private function priceRow(?string $departOn, ?int $nights, ?int $weekday, ?float $usd, ?int $rub): array
    {
        if ($weekday === null && $departOn !== null) {
            $weekday = (int) (new \DateTimeImmutable($departOn))->format('w');
        }

        return [
            'hotel_name' => null,
            'stars' => null,
            'depart_on' => $departOn,
            'room' => null,
            'nights' => $nights,
            'weekday' => $weekday,
            'price_dbl_usd' => $usd,
            'price_dbl_rub' => $rub,
            'price_sngl_usd' => null,
            'price_sngl_rub' => null,
            'price_trpl_usd' => null,
            'price_trpl_rub' => null,
        ];
    }

    /**
     * @return list<array{title: string, days_count: int, nights: int, weekday: ?int, weekday_label: ?string, dates: list<string>, route: ?string}>
     */
    private function durationPrograms(DOMXPath $xpath): array
    {
        $programs = [];
        foreach ($xpath->query('//h4') as $heading) {
            if (! $heading instanceof DOMElement) {
                continue;
            }
            $title = mb_strtolower($this->plain($heading->textContent ?? ''));
            if (! str_contains($title, 'продолжительность')) {
                continue;
            }

            $list = $heading->nextSibling;
            while ($list !== null && ! ($list instanceof DOMElement)) {
                $list = $list->nextSibling;
            }
            if ($list instanceof DOMElement && strtolower($list->nodeName) === 'ul') {
                foreach ($xpath->query('./li', $list) as $item) {
                    if (! $item instanceof DOMElement) {
                        continue;
                    }
                    $program = $this->programFromDurationText($this->plain($item->textContent ?? ''));
                    if ($program !== null) {
                        $programs[] = $program;
                    }
                }
            } else {
                $program = $this->programFromDurationText($this->plain($xpath->evaluate('string(following-sibling::*[1])', $heading)));
                if ($program !== null) {
                    $programs[] = $program;
                }
            }
        }

        return $programs;
    }

    /**
     * @return array{title: string, days_count: int, nights: int, weekday: ?int, weekday_label: ?string, dates: list<string>, route: ?string}|null
     */
    private function programFromDurationText(string $text): ?array
    {
        if (! preg_match('/(\d+)\s*дней\s*\/\s*(\d+)\s*ноч/ui', $text, $duration)) {
            return null;
        }

        $daysCount = (int) $duration[1];
        $nights = (int) $duration[2];
        [$weekday, $weekdayLabel] = $this->weekdayFromText($text);
        $dates = [];
        if (preg_match('/с\s*(\d{2}\.\d{2}\.\d{4})\s*до\s*(\d{2}\.\d{2}\.\d{4})/ui', $text, $range)) {
            $dates = $this->weeklyDates($range[1], $range[2], $weekday, $this->extraDates($text, $range[1], $range[2]));
        }

        $route = null;
        if (preg_match('/:\s*([^:]+?)\s*:\s*с\s*\d{2}\.\d{2}\.\d{4}/ui', $text, $routeMatch)) {
            $route = trim(preg_replace('/\s*-\s*/u', ' - ', $routeMatch[1]) ?? $routeMatch[1]);
        }

        return [
            'title' => $daysCount.' дней / '.$nights.' ночей',
            'days_count' => $daysCount,
            'nights' => $nights,
            'weekday' => $weekday,
            'weekday_label' => $weekdayLabel,
            'dates' => $dates,
            'route' => $route,
        ];
    }

    /**
     * @return array{0: ?int, 1: ?string}
     */
    private function weekdayFromText(string $text): array
    {
        $weekdays = [
            'воскресень' => [0, 'воскресеньям'],
            'понедельник' => [1, 'понедельникам'],
            'вторник' => [2, 'вторникам'],
            'сред' => [3, 'средам'],
            'четверг' => [4, 'четвергам'],
            'пятниц' => [5, 'пятницам'],
            'суббот' => [6, 'субботам'],
        ];
        $lower = mb_strtolower($text);
        foreach ($weekdays as $needle => [$dayOfWeek, $label]) {
            if (str_contains($lower, $needle)) {
                return [$dayOfWeek, $label];
            }
        }

        return [null, null];
    }

    /**
     * @param  list<string>  $extra
     * @return list<string>
     */
    private function weeklyDates(string $from, string $to, ?int $weekday, array $extra): array
    {
        $start = \DateTimeImmutable::createFromFormat('!d.m.Y', $from);
        $end = \DateTimeImmutable::createFromFormat('!d.m.Y', $to);
        if (! $start instanceof \DateTimeImmutable || ! $end instanceof \DateTimeImmutable) {
            return $extra;
        }

        $dates = $extra;
        for ($cursor = $start; $cursor <= $end; $cursor = $cursor->modify('+1 day')) {
            if ($weekday === null || (int) $cursor->format('w') === $weekday) {
                $dates[] = $cursor->format('Y-m-d');
            }
        }

        $dates = array_values(array_unique($dates));
        sort($dates);

        return $dates;
    }

    /**
     * @return list<string>
     */
    private function extraDates(string $text, string $from, string $to): array
    {
        $dates = [];
        if (! preg_match_all('/(\d{2})\.(\d{2})\.(\d{4})/u', $text, $matches, PREG_SET_ORDER)) {
            return [];
        }

        foreach ($matches as $match) {
            $raw = $match[1].'.'.$match[2].'.'.$match[3];
            if ($raw === $from || $raw === $to) {
                continue;
            }
            if (! checkdate((int) $match[2], (int) $match[1], (int) $match[3])) {
                continue;
            }
            $dates[] = sprintf('%04d-%02d-%02d', (int) $match[3], (int) $match[2], (int) $match[1]);
        }

        return $dates;
    }

    /**
     * @param  list<array{dates: list<string>}>  $programs
     * @return list<string>
     */
    private function datesFromPrograms(array $programs): array
    {
        $dates = [];
        foreach ($programs as $program) {
            foreach ($program['dates'] as $date) {
                $dates[] = $date;
            }
        }
        $dates = array_values(array_unique($dates));
        sort($dates);

        return $dates;
    }

    /**
     * @param  list<array{nights: int, weekday: ?int, dates: list<string>}>  $programs
     * @return list<array{hotel_name: ?string, stars: ?int, depart_on: ?string, room: ?string, nights: ?int, weekday: ?int, price_dbl_usd: ?float, price_dbl_rub: ?int, price_sngl_usd: ?float, price_sngl_rub: ?int, price_trpl_usd: ?float, price_trpl_rub: ?int}>
     */
    private function pricesFromPrograms(array $programs, ?float $usd, ?int $rub): array
    {
        $prices = [];
        foreach ($programs as $program) {
            foreach ($this->pricesFromDates($program['dates'], $usd, $rub, $program['nights'], $program['weekday']) as $price) {
                $prices[] = $price;
            }
        }

        usort($prices, fn (array $a, array $b): int => strcmp((string) $a['depart_on'], (string) $b['depart_on']));

        return $prices;
    }

    /**
     * @param  list<array{route: ?string}>  $programs
     */
    private function routeFromPrograms(array $programs): ?string
    {
        foreach ($programs as $program) {
            if (($program['route'] ?? null) !== null && $program['route'] !== '') {
                return preg_replace('/\s*\([^)]*\)/', '', (string) $program['route']) ?: $program['route'];
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function datesFromOfferLinks(DOMXPath $xpath): array
    {
        $candidates = [];
        foreach ($xpath->query('//a[contains(@href,"dates=")]/@href') as $hrefNode) {
            $href = html_entity_decode((string) $hrefNode->nodeValue, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (! preg_match('/dates=([^&]+)/', $href, $match)) {
                continue;
            }
            $raw = urldecode($match[1]);
            foreach (explode(',', $raw) as $part) {
                $part = trim($part);
                if (preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', $part, $d)) {
                    $candidates[] = sprintf('%04d-%02d-%02d', (int) $d[3], (int) $d[2], (int) $d[1]);
                }
            }
        }

        sort($candidates);

        return array_values(array_unique($candidates));
    }

    /**
     * @return array{0: ?float, 1: ?int}
     */
    private function fromPrice(DOMXPath $xpath): array
    {
        $text = $this->plain($xpath->evaluate('string(//*[contains(@class,"card") and contains(@class,"offer")][1]//*[contains(@class,"price")])'));
        if ($text === '') {
            $text = $this->plain($xpath->evaluate('string(//*[contains(@class,"price")])'));
        }

        $usd = null;
        $rub = null;
        if (preg_match('/от\s*(\d[\d\s]*)\s*\$/ui', $text, $match)) {
            $usd = (float) preg_replace('/\D+/', '', $match[1]);
        }
        if (preg_match('/~\s*(\d[\d\s]*)\s*[Р₽R]/ui', $text, $match)) {
            $rub = (int) preg_replace('/\D+/', '', $match[1]);
        }

        return [$usd, $rub];
    }

    /**
     * @return list<array{day_label: string, cities: ?string, summary: ?string, body: ?string, photos: list<string>, short_number: ?int, long_number: ?int, sights: list<array{name: string, url: string, type: string, city: ?string, country: ?string}>, links: list<array{label: string, url: string}>}>
     */
    private function days(DOMXPath $xpath, string $pageUrl): array
    {
        $shortByAnchor = $this->shortProgram($xpath);
        $days = [];
        foreach ($xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " collapsible item day ")]') as $item) {
            if (! $item instanceof DOMElement) {
                continue;
            }

            $subhead = $this->plain($xpath->evaluate('string(.//*[contains(@class,"subhead")])', $item));
            $numbers = $this->dayNumbers($subhead);
            if ($numbers === null) {
                continue;
            }

            $cities = $this->plain($xpath->evaluate('string(.//*[contains(@class,"hdr")]//h2)', $item));
            $lead = $this->plain($xpath->evaluate('string(.//*[contains(@class,"lead")])', $item));
            $content = $xpath->query('.//*[contains(@class,"content")]', $item)->item(0);
            $detail = $content instanceof DOMNode ? $this->dayBody($xpath, $content) : null;
            $anchor = $this->plain($xpath->evaluate('string(.//a[@name][1]/@name)', $item));
            $summary = $shortByAnchor[$anchor] ?? ($lead !== '' ? $lead : null);

            $bodyParts = array_filter([$lead, $detail], fn ($value) => $value !== null && $value !== '');
            $body = trim(implode("\n\n", $bodyParts));
            $photos = $content instanceof DOMElement ? $this->dayPhotos($xpath, $content, $pageUrl) : [];
            $labelNumber = $numbers['short'] ?? $numbers['long'] ?? $numbers['single'];

            $days[] = [
                'day_label' => $labelNumber !== null ? $labelNumber.' день' : $subhead,
                'cities' => $cities !== '' ? $cities : null,
                'summary' => $summary,
                'body' => $body !== '' ? $body : null,
                'photos' => $photos,
                'short_number' => $numbers['short'] ?? $numbers['single'],
                'long_number' => $numbers['long'] ?? $numbers['single'],
                'sights' => [],
                'links' => [],
            ];
        }

        return $days;
    }

    /**
     * @return array{single: ?int, short: ?int, long: ?int}|null
     */
    private function dayNumbers(string $subhead): ?array
    {
        if (preg_match('/^(?:день\s*(\d+)|(\d+)\s*день)$/ui', $subhead, $match)) {
            $number = (int) ($match[1] !== '' ? $match[1] : $match[2]);

            return ['single' => $number, 'short' => null, 'long' => null];
        }

        if (preg_match('/^день\s*(\d+|-)\s*\/\s*(\d+|-)/ui', $subhead, $match)) {
            return [
                'single' => null,
                'short' => $match[1] === '-' ? null : (int) $match[1],
                'long' => $match[2] === '-' ? null : (int) $match[2],
            ];
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    private function shortProgram(DOMXPath $xpath): array
    {
        $section = $this->collapsibleByHeading($xpath, 'Краткая программа по дням');
        if (! $section instanceof DOMElement) {
            return [];
        }

        $items = [];
        foreach ($xpath->query('.//li', $section) as $item) {
            if (! $item instanceof DOMElement) {
                continue;
            }
            $href = $this->plain($xpath->evaluate('string(.//a[@href][1]/@href)', $item));
            $anchor = ltrim($href, '#');
            $text = $this->plain($xpath->evaluate('string(.//a[1])', $item));
            if ($anchor === '' || $text === '' || ! str_starts_with($href, '#')) {
                continue;
            }
            $items[$anchor] = $text;
        }

        return $items;
    }

    /**
     * @param  list<array{day_label: string, cities: ?string, summary: ?string, body: ?string, photos: list<string>, short_number: ?int, long_number: ?int, sights: list<array{name: string, url: string, type: string, city: ?string, country: ?string}>, links: list<array{label: string, url: string}>}>  $sourceDays
     * @return list<array{day_label: string, cities: ?string, summary: ?string, body: ?string, photos: list<string>, sights: list<array{name: string, url: string, type: string, city: ?string, country: ?string}>, links: list<array{label: string, url: string}>}>
     */
    private function plainDays(array $sourceDays): array
    {
        return array_map(fn (array $day): array => $this->publicDay($day, $day['short_number'] ?? $day['long_number']), $sourceDays);
    }

    /**
     * @param  array{day_label: string, cities: ?string, summary: ?string, body: ?string, photos: list<string>, short_number?: ?int, long_number?: ?int, sights: list<array{name: string, url: string, type: string, city: ?string, country: ?string}>, links: list<array{label: string, url: string}>}  $day
     * @return array{day_label: string, cities: ?string, summary: ?string, body: ?string, photos: list<string>, sights: list<array{name: string, url: string, type: string, city: ?string, country: ?string}>, links: list<array{label: string, url: string}>}
     */
    private function publicDay(array $day, ?int $number): array
    {
        return [
            'day_label' => $number !== null ? $number.' день' : $day['day_label'],
            'cities' => $day['cities'],
            'summary' => $day['summary'] ?? null,
            'body' => $day['body'],
            'photos' => $day['photos'],
            'sights' => $day['sights'],
            'links' => $day['links'],
        ];
    }

    /**
     * @param  list<array{day_label: string, cities: ?string, summary: ?string, body: ?string, photos: list<string>, short_number: ?int, long_number: ?int, sights: list<array{name: string, url: string, type: string, city: ?string, country: ?string}>, links: list<array{label: string, url: string}>}>  $sourceDays
     * @param  list<array{title: string, days_count: int, nights: int, weekday: ?int, weekday_label: ?string, dates: list<string>, route: ?string}>  $programs
     * @return list<array{title: string, days_count: ?int, nights: ?int, weekday: ?int, weekday_label: ?string, days: list<array{day_label: string, cities: ?string, summary: ?string, body: ?string, photos: list<string>, sights: list<array{name: string, url: string, type: string, city: ?string, country: ?string}>, links: list<array{label: string, url: string}>}>}>
     */
    private function programVariants(array $sourceDays, array $programs): array
    {
        $hasDualDays = false;
        foreach ($sourceDays as $day) {
            if ($day['short_number'] !== $day['long_number'] || $day['short_number'] === null || $day['long_number'] === null) {
                $hasDualDays = true;
                break;
            }
        }
        if (! $hasDualDays || count($programs) < 2) {
            return [];
        }

        usort($programs, fn (array $a, array $b): int => $a['days_count'] <=> $b['days_count']);
        $variants = [];
        foreach ($programs as $index => $program) {
            $useShort = $index === 0;
            $days = [];
            foreach ($sourceDays as $day) {
                $number = $useShort ? $day['short_number'] : $day['long_number'];
                if ($number === null) {
                    continue;
                }
                $days[] = $this->publicDay($day, $number);
            }
            if ($days === []) {
                continue;
            }
            $variants[] = [
                'title' => $program['title'],
                'days_count' => $program['days_count'],
                'nights' => $program['nights'],
                'weekday' => $program['weekday'],
                'weekday_label' => $program['weekday_label'],
                'days' => $days,
            ];
        }

        return count($variants) >= 2 ? $variants : [];
    }

    private function dayBody(DOMXPath $xpath, DOMNode $content): ?string
    {
        $chunks = [];
        foreach ($xpath->query('./p|./ul', $content) as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }
            if (strtolower($node->nodeName) === 'ul') {
                foreach ($xpath->query('./li', $node) as $li) {
                    $text = $this->plain($li->textContent ?? '');
                    if ($text !== '') {
                        $chunks[] = '• '.$text;
                    }
                }

                continue;
            }

            $text = $this->plain($node->textContent ?? '');
            if ($text === '' || $text === "\u{00a0}" || $text === ' ') {
                continue;
            }
            if (str_starts_with(mb_strtolower($text), 'подробнее о программе')) {
                continue;
            }
            $chunks[] = $text;
        }

        $body = trim(implode("\n", $chunks));

        return $body !== '' ? $body : null;
    }

    /**
     * @return list<string>
     */
    private function dayPhotos(DOMXPath $xpath, DOMElement $content, string $pageUrl): array
    {
        $photos = [];
        foreach ($xpath->query('.//*[contains(@class,"card") and contains(@class,"photo")][@data-url]', $content) as $card) {
            if (! $card instanceof DOMElement) {
                continue;
            }
            $url = html_entity_decode($card->getAttribute('data-url'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $absolute = $this->absoluteUrl($pageUrl, $url);
            if ($absolute !== null) {
                $photos[$absolute] = $absolute;
            }
            if (count($photos) >= 6) {
                break;
            }
        }

        return array_values($photos);
    }

    private function bulletBlock(DOMXPath $xpath, string $heading): ?string
    {
        foreach ($xpath->query('//b|//strong') as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }
            if (! str_contains($this->plain($node->textContent ?? ''), $heading)) {
                continue;
            }

            $container = $node->parentNode;
            if (! $container instanceof DOMElement) {
                continue;
            }
            $lines = [];
            foreach ($xpath->query('.//ul/li', $container) as $item) {
                $text = $this->plain($item->textContent ?? '');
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

    private function collapsibleByHeading(DOMXPath $xpath, string $heading): ?DOMElement
    {
        foreach ($xpath->query('//div[contains(@class,"collapsible")]') as $block) {
            if (! $block instanceof DOMElement) {
                continue;
            }
            $title = $this->plain($xpath->evaluate('string(.//h3)', $block));
            if (str_contains($title, $heading)) {
                return $block;
            }
        }

        return null;
    }

    private function nightsFromDurationText(DOMXPath $xpath): ?int
    {
        $text = $this->plain($xpath->evaluate('string(//*[contains(@class,"duration")])'));
        if (preg_match('/(\d+)\s*дн/ui', $text, $match)) {
            $days = (int) $match[1];

            return max(0, $days - 1);
        }

        return null;
    }

    private function countryFallback(DOMXPath $xpath, string $title): ?string
    {
        $text = $title.' '.$this->plain($xpath->evaluate('string(//title)'));
        foreach (['Китай', 'Таиланд', 'Вьетнам', 'Япония', 'Корея'] as $country) {
            if (str_contains($text, $country)) {
                return $country;
            }
        }

        return null;
    }

    /**
     * @param  list<array{body: ?string}>  $days
     */
    private function guessFlight(array $days): ?string
    {
        foreach ($days as $day) {
            if (preg_match('/рейс[а]?\s+[A-Z]{0,2}\d+[^\n.]*/u', (string) ($day['body'] ?? ''), $match)) {
                return $this->plain($match[0]);
            }
            if (preg_match('/Beijing Capital Airlines/ui', (string) ($day['body'] ?? ''), $match)) {
                return 'Перелет на рейсах а/к Beijing Capital Airlines';
            }
        }

        return null;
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
                    if (in_array($name, ['li', 'p', 'div'], true)) {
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
