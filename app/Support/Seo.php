<?php

namespace App\Support;

use Illuminate\Support\Str;

class Seo
{
    public static function forceHttps(): bool
    {
        if (config('seo.force_https')) {
            return true;
        }

        return str_starts_with(strtolower((string) config('app.url')), 'https://');
    }

    public static function indexingAllowed(?string $host = null): bool
    {
        $host = strtolower($host ?: (string) request()->getHost());
        $blocked = config('seo.noindex_hosts', ['dev.look4travel.ru']);

        if (! is_array($blocked)) {
            return true;
        }

        return ! in_array($host, array_map('strtolower', $blocked), true);
    }

    public static function robotsMeta(?string $pageRobots = null): string
    {
        if (! self::indexingAllowed()) {
            return 'noindex,nofollow,noarchive';
        }

        $pageRobots = trim((string) $pageRobots);

        return $pageRobots !== '' ? $pageRobots : 'index,follow,max-image-preview:large';
    }

    public static function baseUrl(): string
    {
        $appUrl = rtrim((string) config('app.url'), '/');
        $host = strtolower((string) config('seo.canonical_host', 'look4travel.ru'));
        $scheme = self::forceHttps() || str_starts_with(strtolower($appUrl), 'https://') ? 'https' : 'http';

        if ($appUrl !== '' && ! preg_match('#^https?://\d{1,3}(\.\d{1,3}){3}#', $appUrl)) {
            $appHost = parse_url($appUrl, PHP_URL_HOST);
            if (is_string($appHost) && $appHost !== '' && ! filter_var($appHost, FILTER_VALIDATE_IP)) {
                return $appUrl;
            }
        }

        return $scheme.'://'.$host;
    }

    public static function absolute(string $pathOrUrl): string
    {
        if ($pathOrUrl === '') {
            return self::baseUrl();
        }

        if (Str::startsWith($pathOrUrl, ['http://', 'https://', '//'])) {
            if (str_starts_with($pathOrUrl, '//')) {
                return (self::forceHttps() ? 'https:' : 'http:').$pathOrUrl;
            }

            return $pathOrUrl;
        }

        return self::baseUrl().'/'.ltrim($pathOrUrl, '/');
    }

    public static function canonical(?string $path = null): string
    {
        if ($path === null || $path === '') {
            $path = '/'.ltrim(request()->path(), '/');
            if ($path === '//') {
                $path = '/';
            }
            if ($path !== '/' && str_ends_with($path, '/')) {
                $path = rtrim($path, '/');
            }
        }

        if ($path === '/') {
            return self::baseUrl().'/';
        }

        return self::absolute($path);
    }

    public static function defaultImage(): string
    {
        return self::absolute((string) config('seo.defaults.image', '/images/logo.png'));
    }

    public static function pageDescription(?string $slug): ?string
    {
        if (! filled($slug)) {
            return null;
        }

        $map = config('seo.page_descriptions', []);

        return is_array($map) ? ($map[$slug] ?? null) : null;
    }

    public static function truncate(?string $text, int $limit = 160): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)) ?? '');

        return $text === '' ? '' : Str::limit($text, $limit, '');
    }

    /**
     * @param  list<array{name: string, url?: string|null}>  $items
     * @return array<string, mixed>
     */
    public static function breadcrumbList(array $items): array
    {
        $elements = [];
        $position = 1;

        foreach ($items as $item) {
            $name = trim((string) ($item['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $element = [
                '@type' => 'ListItem',
                'position' => $position,
                'name' => $name,
            ];

            $url = $item['url'] ?? null;
            if (filled($url)) {
                $element['item'] = self::absolute((string) $url);
            }

            $elements[] = $element;
            $position++;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $elements,
        ];
    }

    /**
     * @param  list<array{question: string, answer: string}>  $faqs
     * @return array<string, mixed>|null
     */
    public static function faqPage(array $faqs): ?array
    {
        $entities = [];
        foreach ($faqs as $faq) {
            $question = trim((string) ($faq['question'] ?? ''));
            $answer = trim((string) ($faq['answer'] ?? ''));
            if ($question === '' || $answer === '') {
                continue;
            }

            $entities[] = [
                '@type' => 'Question',
                'name' => $question,
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $answer,
                ],
            ];
        }

        if ($entities === []) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $entities,
        ];
    }
}
