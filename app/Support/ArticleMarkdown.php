<?php

namespace App\Support;

use Illuminate\Support\Str;
use Symfony\Component\Yaml\Yaml;

class ArticleMarkdown
{
    /**
     * @return array{meta: array<string, mixed>, body: string}
     */
    public static function parse(string $raw): array
    {
        $raw = preg_replace("/^\u{FEFF}/", '', $raw) ?? $raw;
        $meta = [];
        $body = $raw;

        if (preg_match('/\A---\s*\R(.*?)\R---\s*\R(.*)\z/s', $raw, $matches) === 1) {
            $meta = self::parseFrontMatter($matches[1]);
            $body = trim($matches[2]);
        }

        return ['meta' => $meta, 'body' => $body];
    }

    /**
     * @return array<string, mixed>
     */
    private static function parseFrontMatter(string $yaml): array
    {
        try {
            $parsed = Yaml::parse($yaml);
            if (! is_array($parsed)) {
                return [];
            }

            $meta = [];
            foreach ($parsed as $key => $value) {
                if (! is_string($key) || $key === '') {
                    continue;
                }
                if (is_bool($value) || is_int($value) || is_float($value)) {
                    $meta[$key] = $value;
                } elseif ($value === null) {
                    $meta[$key] = '';
                } else {
                    $meta[$key] = trim((string) $value);
                }
            }

            if (isset($meta['sort_order']) && is_numeric($meta['sort_order'])) {
                $meta['sort_order'] = (int) $meta['sort_order'];
            }

            return $meta;
        } catch (\Throwable) {
            return self::parseFrontMatterFallback($yaml);
        }
    }

    /**
     * Line-based fallback for simple key: value front matter.
     *
     * @return array<string, mixed>
     */
    private static function parseFrontMatterFallback(string $yaml): array
    {
        $meta = [];
        $lines = preg_split('/\R/', $yaml) ?: [];
        $i = 0;
        $count = count($lines);

        while ($i < $count) {
            $line = rtrim($lines[$i]);
            $i++;

            if (trim($line) === '' || ! str_contains($line, ':')) {
                continue;
            }

            [$key, $value] = explode(':', $line, 2);
            $key = trim($key);
            $value = ltrim($value);

            if ($key === '') {
                continue;
            }

            if (str_starts_with($value, '"') || str_starts_with($value, "'")) {
                $quote = $value[0];
                $buf = $value;
                while (! self::isQuotedScalarClosed($buf, $quote) && $i < $count) {
                    $buf .= ' '.ltrim($lines[$i]);
                    $i++;
                }
                $value = trim($buf);
                if (str_starts_with($value, $quote) && str_ends_with($value, $quote) && strlen($value) >= 2) {
                    $value = substr($value, 1, -1);
                }
            } else {
                $value = trim($value);
            }

            // Drop accidental UTF-8 replacement chars from broken wraps.
            $value = str_replace("\u{FFFD}", '', $value);
            $value = trim($value);

            if (in_array($key, ['sort_order'], true) && is_numeric($value)) {
                $meta[$key] = (int) $value;
            } else {
                $meta[$key] = $value;
            }
        }

        return $meta;
    }

    private static function isQuotedScalarClosed(string $value, string $quote): bool
    {
        if ($value === '' || ! str_starts_with($value, $quote)) {
            return true;
        }

        // Count unescaped quotes; closed when even count >= 2.
        $count = 0;
        $len = strlen($value);
        for ($j = 0; $j < $len; $j++) {
            if ($value[$j] !== $quote) {
                continue;
            }
            $escaped = $j > 0 && $value[$j - 1] === '\\';
            if (! $escaped) {
                $count++;
            }
        }

        return $count >= 2 && ($count % 2) === 0;
    }

    public static function loadDirectory(string $directory): array
    {
        $files = glob(rtrim($directory, '/').'/*.md') ?: [];
        sort($files);

        $articles = [];
        foreach ($files as $file) {
            $parsed = self::parse((string) file_get_contents($file));
            $slug = (string) ($parsed['meta']['slug'] ?? pathinfo($file, PATHINFO_FILENAME));
            $title = self::cleanText((string) ($parsed['meta']['title'] ?? Str::headline($slug)));
            $excerpt = self::cleanText((string) ($parsed['meta']['excerpt'] ?? ''));

            $articles[] = [
                'slug' => $slug,
                'title' => $title,
                'excerpt' => $excerpt,
                'cover' => (string) ($parsed['meta']['cover'] ?? ''),
                'destination' => (string) ($parsed['meta']['destination'] ?? ''),
                'published_at' => (string) ($parsed['meta']['published_at'] ?? now()->toDateString()),
                'sort_order' => (int) ($parsed['meta']['sort_order'] ?? 0),
                'body' => self::cleanText($parsed['body']),
                'is_published' => true,
            ];
        }

        return $articles;
    }

    private static function cleanText(string $text): string
    {
        $text = str_replace("\u{FFFD}", '', $text);

        return trim($text);
    }
}
