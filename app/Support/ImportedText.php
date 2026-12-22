<?php

namespace App\Support;

class ImportedText
{
    public static function line(?string $value): ?string
    {
        $text = self::normalize((string) $value, false);

        return $text === '' ? null : $text;
    }

    public static function block(?string $value): ?string
    {
        $text = self::normalize((string) $value, true);

        return $text === '' ? null : $text;
    }

    private static function normalize(string $value, bool $keepBreaks): string
    {
        $value = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = str_replace(["\xc2\xa0", "\r\n", "\r"], [' ', "\n", "\n"], $value);

        if ($keepBreaks) {
            $lines = preg_split("/\n/u", $value) ?: [];
            $lines = array_map(
                fn (string $line): string => trim(preg_replace('/[ \t]+/u', ' ', $line) ?? $line),
                $lines,
            );
            $value = trim(preg_replace("/\n{3,}/u", "\n\n", implode("\n", $lines)) ?? '');
        } else {
            $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
        }

        return $value;
    }
}
