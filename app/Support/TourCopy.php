<?php

namespace App\Support;

class TourCopy
{
    public static function title(?string $value): string
    {
        return self::line($value) ?? '';
    }

    public static function line(?string $value): ?string
    {
        $text = self::clean((string) $value);
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
        $text = trim($text, " \t|");
        $text = preg_replace('/"([^"]+)"/u', '«$1»', $text) ?? $text;
        $text = preg_replace('/\s+-\s+/u', ' — ', $text) ?? $text;
        $text = preg_replace_callback(
            '/([А-ЯЁ][А-Яа-яЁё]+)-([А-ЯЁ][А-Яа-яЁё]+(?:-[А-ЯЁ][А-Яа-яЁё]+)*)/u',
            fn (array $match): string => $match[1].' — '.str_replace('-', ' — ', $match[2]),
            $text,
        ) ?? $text;
        $text = self::capitalizeSentences($text);

        return $text === '' ? null : $text;
    }

    public static function item(?string $value): ?string
    {
        $text = self::line($value);
        if ($text === null) {
            return null;
        }

        $text = rtrim($text, '.');

        return self::capitalize($text);
    }

    public static function route(?string $value): ?string
    {
        $text = self::line($value);
        if ($text === null) {
            return null;
        }

        $parts = preg_split('/\s*[-–—]\s*/u', $text) ?: [];
        $parts = array_values(array_filter(array_map('trim', $parts)));

        return $parts === [] ? $text : implode(' — ', $parts);
    }

    /**
     * @return list<string>
     */
    public static function routeCities(?string $value): array
    {
        $route = self::route($value);
        if ($route === null) {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(' — ', $route))));
    }

    /**
     * @return list<string>
     */
    public static function sentences(?string $value): array
    {
        $text = self::line($value);
        if ($text === null) {
            return [];
        }

        $protected = str_replace('ВАЖНО! ', '<<VAZHNO>> ', $text);
        $parts = preg_split('/(?<=[.!?])\s+/u', $protected) ?: [];

        return array_values(array_filter(array_map(
            fn (string $part): string => trim(str_replace('<<VAZHNO>>', 'ВАЖНО!', $part)),
            $parts,
        )));
    }

    /**
     * @return array{items: list<string>, notes: list<string>}
     */
    public static function bullets(?string $value): array
    {
        $items = [];
        $notes = [];

        foreach (self::lines($value) as $line) {
            $isItem = str_starts_with($line, '•') || str_starts_with($line, '- ');
            $text = $isItem
                ? self::item(ltrim($line, "•- \t"))
                : self::line(ltrim($line, "•- \t"));
            if ($text === null) {
                continue;
            }
            if ($isItem) {
                $items[] = $text;
            } else {
                $notes[] = $text;
            }
        }

        return ['items' => $items, 'notes' => $notes];
    }

    /**
     * @return array{rows: list<array{city: string, stars: string, name: string}>, notes: list<string>}
     */
    public static function hotels(?string $value): array
    {
        $buffer = [];
        $notes = [];
        $rows = [];
        $headers = ['город', 'категория', 'наименование отеля'];

        foreach (self::lines($value) as $line) {
            $parts = array_values(array_filter(array_map(
                fn (string $part): string => (string) self::line($part),
                preg_split('/\s*\|\s*/u', $line) ?: [],
            )));

            if ($parts === []) {
                continue;
            }

            if (count($parts) === 1 && in_array(mb_strtolower($parts[0]), $headers, true)) {
                continue;
            }

            if (count($parts) >= 3 && self::looksLikeHotelCity($parts[0]) && self::looksLikeStars($parts[1])) {
                self::flushHotelBuffer($buffer, $rows, $notes);
                $rows[] = [
                    'city' => $parts[0],
                    'stars' => $parts[1],
                    'name' => $parts[2],
                ];

                continue;
            }

            foreach ($parts as $part) {
                $buffer[] = $part;
            }
        }

        self::flushHotelBuffer($buffer, $rows, $notes);

        return ['rows' => $rows, 'notes' => $notes];
    }

    /**
     * @return list<array{title: ?string, items: list<string>, paragraphs: list<string>}>
     */
    public static function notes(?string $value): array
    {
        $sections = [];
        $current = ['title' => null, 'items' => [], 'paragraphs' => []];

        foreach (self::lines($value) as $line) {
            $text = self::line($line);
            if ($text === null) {
                continue;
            }

            if (preg_match('/^(.{3,80}):$/u', $text) === 1) {
                if ($current['title'] !== null || $current['items'] !== [] || $current['paragraphs'] !== []) {
                    $sections[] = $current;
                }
                $current = [
                    'title' => self::heading($text),
                    'items' => [],
                    'paragraphs' => [],
                ];

                continue;
            }

            if (str_starts_with($line, '•') || str_starts_with($line, '- ')) {
                $item = self::item(ltrim($line, "•- \t"));
                if ($item !== null) {
                    $current['items'][] = $item;
                }

                continue;
            }

            foreach (self::sentences($text) as $sentence) {
                $current['paragraphs'][] = $sentence;
            }
        }

        if ($current['title'] !== null || $current['items'] !== [] || $current['paragraphs'] !== []) {
            $sections[] = $current;
        }

        return $sections;
    }

    /**
     * @return list<string>
     */
    public static function lines(?string $value): array
    {
        $raw = str_replace(["\xc2\xa0", "\r\n", "\r"], [' ', "\n", "\n"], (string) $value);
        $lines = preg_split("/\n/u", $raw) ?: [];
        $clean = [];

        foreach ($lines as $line) {
            $line = trim($line);
            $line = trim(preg_replace('/\s*\|\s*$/u', '', $line) ?? $line);
            if ($line !== '' && $line !== '|') {
                $clean[] = $line;
            }
        }

        return $clean;
    }

    /**
     * @param  list<string>  $buffer
     * @param  list<array{city: string, stars: string, name: string}>  $rows
     * @param  list<string>  $notes
     */
    private static function flushHotelBuffer(array &$buffer, array &$rows, array &$notes): void
    {
        while (count($buffer) >= 3 && self::looksLikeHotelCity($buffer[0]) && self::looksLikeStars($buffer[1])) {
            $rows[] = [
                'city' => $buffer[0],
                'stars' => $buffer[1],
                'name' => $buffer[2],
            ];
            $buffer = array_slice($buffer, 3);
        }

        foreach ($buffer as $part) {
            foreach (self::sentences($part) as $sentence) {
                $note = self::capitalize($sentence);
                $notes[] = preg_match('/[.!?]$/u', $note) === 1 ? $note : $note.'.';
            }
        }

        $buffer = [];
    }

    private static function looksLikeHotelCity(string $value): bool
    {
        return preg_match('/\(.+\d.+\s*ноч/u', $value) === 1
            || preg_match('/\d+\s*ноч/u', $value) === 1;
    }

    private static function looksLikeStars(string $value): bool
    {
        return preg_match('/^\d\s*\*?$|^\d\s*зв/u', $value) === 1;
    }

    private static function heading(string $text): string
    {
        $text = rtrim($text, ':');
        $map = [
            'ИНФОРМАЦИЯ О АВИАПЕРЕЛЕТАХ' => 'Информация об авиаперелётах',
            'ИНФОРМАЦИЯ ОБ АВИАПЕРЕЛЕТАХ' => 'Информация об авиаперелётах',
            'ИНФОРМАЦИЯ ПО ТУРУ' => 'Информация по туру',
        ];

        return $map[mb_strtoupper($text)] ?? $text;
    }

    private static function clean(string $value): string
    {
        $value = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = str_replace("\xc2\xa0", ' ', $value);

        $replacements = [
            'с влетом' => 'с вылетом',
            'стоимость утра' => 'стоимость тура',
            'Лоянна' => 'Лоян на',
            'Сиань(' => 'Сиань (',
            'Заключительныйгала-ужинв' => 'Заключительный гала-ужин в',
            'Ламаисткий' => 'Ламаистский',
            'обед -включен' => 'обед включён',
            'обед - включен' => 'обед включён',
            'Обед - включен' => 'Обед включён',
            'включен в стоимость' => 'включён в стоимость',
            'Shangri-la' => 'Shangri-La',
            'программы с Сучжоу' => 'программы в Сиане',
            'по прилете в Москву' => 'после прилёта в Москву',
            'по прилёте в Москву' => 'после прилёта в Москву',
            'т.д,' => 'т. д.,',
            'т.д.' => 'т. д.',
            'и прогулкой по Хутуну' => 'и прогулку по Хутуну',
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $value);
    }

    private static function capitalizeSentences(string $text): string
    {
        return preg_replace_callback(
            '/([.!?])\s+([а-яё])/u',
            fn (array $match): string => $match[1].' '.mb_strtoupper($match[2]),
            $text,
        ) ?? $text;
    }

    private static function capitalize(string $text): string
    {
        if ($text === '') {
            return $text;
        }

        return mb_strtoupper(mb_substr($text, 0, 1)).mb_substr($text, 1);
    }
}
