<?php

namespace App\Services\Concerts;

use App\Support\ConcertCatalog;
use App\Support\ImportedText;
use GdImage;
use Illuminate\Support\Facades\Http;
use Throwable;

class BsiConcertSync
{
    private const LIST_URL = 'https://bsigroup.ru/sobytiynye-tury/';

    private const EVENT_BASE = 'https://bsigroup.ru/event-tours/';

    /**
     * @return array{updated:int, created:int, removed:int, total:int}
     */
    public function sync(int $listPages = 5): array
    {
        $existing = collect(ConcertCatalog::all())->keyBy(
            static fn (array $event): string => (string) ($event['slug'] ?? ''),
        );

        $urls = $this->collectEventUrls($listPages);
        $merged = [];
        $updated = 0;
        $created = 0;

        foreach ($urls as $url) {
            $slug = $this->slugFromUrl($url);
            if ($slug === '') {
                continue;
            }

            try {
                $html = $this->fetchHtml($url);
                $parsed = $this->parseEvent($html, $slug, $url);
            } catch (Throwable) {
                if ($existing->has($slug)) {
                    $merged[$slug] = $existing->get($slug);
                }

                continue;
            }

            if ($this->shouldSkipSparseTourTwin($parsed)) {
                continue;
            }

            if ($existing->has($slug)) {
                $merged[$slug] = $this->mergeExisting($existing->get($slug), $parsed);
                $updated++;
            } else {
                $merged[$slug] = $this->finalizeNew($parsed, $existing->first());
                $created++;
            }
        }

        // Prefer richer duplicates by title.
        $byTitle = [];
        foreach ($merged as $event) {
            $title = (string) ($event['title'] ?? '');
            if ($title === '') {
                continue;
            }
            $prev = $byTitle[$title] ?? null;
            if ($prev === null || $this->eventScore($event) > $this->eventScore($prev)) {
                $byTitle[$title] = $event;
            }
        }

        $events = array_values($byTitle);
        usort($events, function (array $a, array $b): int {
            $da = ConcertCatalog::resolveStartDate($a) ?? '9999-99-99';
            $db = ConcertCatalog::resolveStartDate($b) ?? '9999-99-99';

            return [$da, (string) ($a['title'] ?? '')] <=> [$db, (string) ($b['title'] ?? '')];
        });

        ConcertCatalog::store($events);

        return [
            'updated' => $updated,
            'created' => $created,
            'removed' => max(0, $existing->count() - count($events)),
            'total' => count($events),
        ];
    }

    /**
     * @return list<string>
     */
    private function collectEventUrls(int $listPages): array
    {
        $urls = [];

        for ($page = 1; $page <= max(1, $listPages); $page++) {
            $url = $page === 1 ? self::LIST_URL : self::LIST_URL.'page/'.$page.'/';
            try {
                $html = $this->fetchHtml($url);
            } catch (Throwable) {
                continue;
            }

            if (preg_match_all('#https?://bsigroup\.ru/event-tours/([a-z0-9\-]+)/?#i', $html, $matches)) {
                foreach ($matches[1] as $slug) {
                    $urls[strtolower($slug)] = self::EVENT_BASE.strtolower($slug).'/';
                }
            }
        }

        return array_values($urls);
    }

    private function fetchHtml(string $url): string
    {
        $response = Http::timeout(40)
            ->withHeaders([
                'User-Agent' => 'Look4travelConcertBot/1.0 (+https://look4travel.ru)',
                'Accept' => 'text/html,application/xhtml+xml',
            ])
            ->get($url);

        if (! $response->successful()) {
            throw new BsiConcertSyncException('BSI ответил HTTP '.$response->status().' для '.$url);
        }

        return $response->body();
    }

    private function slugFromUrl(string $url): string
    {
        if (preg_match('#/event-tours/([a-z0-9\-]+)/?#i', $url, $match)) {
            return strtolower($match[1]);
        }

        return '';
    }

    /**
     * @return array<string, mixed>
     */
    private function parseEvent(string $html, string $slug, string $sourceUrl): array
    {
        $title = $this->firstMatch($html, '#<h1[^>]*>(.*?)</h1>#is') ?? $slug;
        $title = $this->plainText($title);

        $facts = $this->parseFacts($html);
        $tickets = $this->parseTickets($html);
        $priceFrom = $facts['price'] ?? '';
        if ($priceFrom === '' && $tickets !== []) {
            $priceFrom = 'от '.$tickets[0]['price'];
        } elseif ($priceFrom !== '' && ! str_starts_with(mb_strtolower($priceFrom), 'от')) {
            $priceFrom = 'от '.$priceFrom;
        }

        $aboutHtml = $this->firstMatch($html, '#single-event__about-body[^"]*"[^>]*>(.*?)</div>#is') ?? '';
        $about = $this->plainText($aboutHtml);
        $included = $this->parseIncluded($html);
        $schemeRemote = $this->firstMatch($html, '#data-fancybox="event-scheme"[^>]*href="([^"]+)"#i')
            ?? $this->firstMatch($html, '#single-event__venue-map[^>]*>\s*<img[^>]+(?:data-src|src)="([^"]+)"#is');
        $heroRemote = $this->firstMatch($html, '#property="og:image"\s+content="([^"]+)"#i')
            ?? $this->firstMatch($html, '#name="og:image"\s+content="([^"]+)"#i');

        return [
            'slug' => $slug,
            'source_url' => $sourceUrl,
            'title' => $title,
            'category' => $this->guessCategory($title),
            'subtitle' => '',
            'location' => trim(implode(' · ', array_filter([
                $facts['dates'] ?? null,
                $facts['venue'] ?? null,
                $priceFrom !== '' ? $priceFrom : null,
            ]))),
            'dates' => $facts['dates'] ?? '',
            'venue' => $facts['venue'] ?? '',
            'price_from' => $priceFrom,
            'summary' => $about,
            'about' => $about,
            'venue_note' => $this->plainText($this->firstMatch($html, '#single-event__venue-map-note[^>]*>(.*?)</figcaption>#is') ?? '')
                ?: 'Схема ориентировочная: точная раскладка секторов зависит от площадки и формата шоу.',
            'hero_image' => $this->storeImage($heroRemote, $slug, 'hero'),
            'scheme_image' => $this->storeImage($schemeRemote, $slug, 'scheme'),
            'tickets' => $tickets,
            'included' => $included,
            'faqs' => [],
        ];
    }

    /**
     * @return array{dates?:string, venue?:string, price?:string}
     */
    private function parseFacts(string $html): array
    {
        $facts = [];
        if (! preg_match_all(
            '#single-event__hero-fact[^>]*>\s*<span[^>]*hero-fact-label[^>]*>(.*?)</span>\s*<span[^>]*hero-fact-value[^>]*>(.*?)</span>#is',
            $html,
            $matches,
            PREG_SET_ORDER,
        )) {
            return $facts;
        }

        foreach ($matches as $match) {
            $label = mb_strtolower($this->plainText($match[1]));
            $value = $this->plainText($match[2]);
            if ($value === '') {
                continue;
            }
            if (str_contains($label, 'дат')) {
                $facts['dates'] = $value;
            } elseif (str_contains($label, 'площад') || str_contains($label, 'место')) {
                $facts['venue'] = $value;
            } elseif (str_contains($label, 'цен')) {
                if (preg_match('/data-price-rub="(\d+)"/i', $match[2], $rub)) {
                    $facts['price'] = number_format((int) $rub[1], 0, '.', ' ').' ₽';
                } else {
                    $facts['price'] = $value;
                }
            }
        }

        return $facts;
    }

    /**
     * @return list<array{name:string, price:string}>
     */
    private function parseTickets(string $html): array
    {
        $tickets = [];
        if (! preg_match_all(
            '#data-offer-ticket="([^"]+)"([\s\S]*?)</label>#i',
            $html,
            $matches,
            PREG_SET_ORDER,
        )) {
            return $tickets;
        }

        foreach ($matches as $match) {
            $name = $this->plainText($match[1]);
            $chunk = $match[2];
            $price = '';
            if (preg_match('/data-price-rub="(\d+)"/i', $chunk, $rub)) {
                $price = number_format((int) $rub[1], 0, '.', ' ').' ₽';
            } elseif (preg_match('#ui-option__price[^>]*>([^<]+)#i', $chunk, $visible)) {
                $price = $this->plainText($visible[1]);
            }
            if ($name === '' || $price === '') {
                continue;
            }
            $tickets[] = ['name' => $name, 'price' => $price];
        }

        return $tickets;
    }

    /**
     * @return list<string>
     */
    private function parseIncluded(string $html): array
    {
        $chunk = $this->firstMatch($html, '#single-event__included[^>]*>(.*?)</(?:ul|div)>#is') ?? '';
        if ($chunk === '') {
            return [];
        }

        if (! preg_match_all('#<li[^>]*>(.*?)</li>#is', $chunk, $matches)) {
            return [];
        }

        $items = [];
        foreach ($matches[1] as $item) {
            $text = $this->plainText($item);
            if ($text !== '') {
                $items[] = $text;
            }
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $parsed
     */
    private function shouldSkipSparseTourTwin(array $parsed): bool
    {
        $slug = (string) ($parsed['slug'] ?? '');
        if (! str_starts_with($slug, 'tur-na-')) {
            return false;
        }

        if (($parsed['tickets'] ?? []) !== [] || filled($parsed['price_from'] ?? null)) {
            return false;
        }

        $about = (string) ($parsed['about'] ?? '');

        return mb_strlen($about) < 40;
    }

    /**
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $fresh
     * @return array<string, mixed>
     */
    private function mergeExisting(array $current, array $fresh): array
    {
        $current['source_url'] = $fresh['source_url'] ?? ($current['source_url'] ?? null);
        $current['title'] = $fresh['title'] ?: ($current['title'] ?? '');
        $current['dates'] = $fresh['dates'] !== '' ? $fresh['dates'] : ($current['dates'] ?? '');
        $current['venue'] = $fresh['venue'] !== '' ? $fresh['venue'] : ($current['venue'] ?? '');
        $current['location'] = $fresh['location'] !== '' ? $fresh['location'] : ($current['location'] ?? '');
        $current['price_from'] = $fresh['price_from'] !== '' ? $fresh['price_from'] : ($current['price_from'] ?? '');
        if (($fresh['tickets'] ?? []) !== []) {
            $current['tickets'] = $fresh['tickets'];
        }
        if (($fresh['included'] ?? []) !== []) {
            $current['included'] = $fresh['included'];
        }
        if (filled($fresh['hero_image'] ?? null)) {
            $current['hero_image'] = $fresh['hero_image'];
        }
        if (filled($fresh['scheme_image'] ?? null)) {
            $current['scheme_image'] = $fresh['scheme_image'];
        }
        if (($current['about'] ?? '') === '' && ($fresh['about'] ?? '') !== '') {
            $current['about'] = $this->paraphrase((string) $fresh['about']);
            $current['summary'] = $current['about'];
        }

        return $current;
    }

    /**
     * @param  array<string, mixed>  $parsed
     * @param  array<string, mixed>|null  $sample
     * @return array<string, mixed>
     */
    private function finalizeNew(array $parsed, ?array $sample): array
    {
        $about = $this->paraphrase((string) ($parsed['about'] ?? ''));
        $parsed['about'] = $about;
        $parsed['summary'] = $about;
        $parsed['faqs'] = $sample['faqs'] ?? $this->defaultFaqs();
        if (($parsed['included'] ?? []) === [] && str_contains(mb_strtolower((string) $parsed['title']), 'билет')) {
            $parsed['included'] = ['Билеты на концерт'];
        }

        return $parsed;
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function eventScore(array $event): int
    {
        return (count($event['tickets'] ?? []) * 10)
            + (filled($event['scheme_image'] ?? null) ? 5 : 0)
            + min(50, mb_strlen((string) ($event['about'] ?? '')) / 10);
    }

    public function optimizeStoredImages(): int
    {
        $events = ConcertCatalog::all();
        $changed = 0;

        foreach ($events as &$event) {
            foreach (['hero_image', 'scheme_image'] as $key) {
                $current = (string) ($event[$key] ?? '');
                $optimized = $this->optimizeLocalImage($current);
                if ($optimized !== '' && $optimized !== $current) {
                    $event[$key] = $optimized;
                    $changed++;
                }
            }
            gc_collect_cycles();
        }
        unset($event);

        if ($changed > 0) {
            ConcertCatalog::store($events);
        }

        return $changed;
    }

    private function storeImage(?string $remoteUrl, string $slug, string $kind): string
    {
        $remoteUrl = trim((string) $remoteUrl);
        $relativeWebp = '/images/concerts/'.$slug.'-'.$kind.'.webp';
        $absoluteWebp = public_path($relativeWebp);
        if (is_file($absoluteWebp) && filesize($absoluteWebp) > 1024) {
            return $relativeWebp;
        }

        $existing = $this->existingConcertImage($slug, $kind);
        if ($existing !== '') {
            $optimized = $this->optimizeLocalImage($existing);
            if ($optimized !== '') {
                return $optimized;
            }
        }

        if ($remoteUrl === '' || str_starts_with($remoteUrl, 'data:')) {
            return $existing;
        }

        try {
            $response = Http::timeout(40)
                ->withHeaders(['User-Agent' => 'Look4travelConcertBot/1.0 (+https://look4travel.ru)'])
                ->get($remoteUrl);
            if (! $response->successful()) {
                return $existing;
            }

            $binary = $response->body();
            if ($binary === '' || strlen($binary) > 8_000_000) {
                return $existing;
            }

            if (! is_dir(dirname($absoluteWebp))) {
                mkdir(dirname($absoluteWebp), 0775, true);
            }

            if ($this->writeWebp($binary, $absoluteWebp)) {
                unset($binary);

                return $relativeWebp;
            }

            unset($binary);
        } catch (Throwable) {
            return $existing;
        }

        return $existing;
    }

    private function existingConcertImage(string $slug, string $kind): string
    {
        foreach (['webp', 'jpg', 'jpeg', 'png', 'gif'] as $extension) {
            $relative = '/images/concerts/'.$slug.'-'.$kind.'.'.$extension;
            $absolute = public_path($relative);
            if (is_file($absolute) && filesize($absolute) > 1024) {
                return $relative;
            }
        }

        return '';
    }

    private function optimizeLocalImage(string $relative): string
    {
        $relative = trim($relative);
        if ($relative === '' || ! str_starts_with($relative, '/images/concerts/')) {
            return $relative;
        }

        $absolute = public_path($relative);
        if (! is_file($absolute)) {
            return $relative;
        }

        $webpRelative = preg_replace('/\.(jpe?g|png|gif|webp)$/i', '.webp', $relative) ?? $relative;
        $webpAbsolute = public_path($webpRelative);
        if (str_ends_with(strtolower($relative), '.webp') && filesize($absolute) > 1024) {
            return $relative;
        }
        if (is_file($webpAbsolute) && filesize($webpAbsolute) > 1024) {
            if ($absolute !== $webpAbsolute) {
                @unlink($absolute);
            }

            return $webpRelative;
        }

        $binary = (string) file_get_contents($absolute);
        if ($binary === '' || ! $this->writeWebp($binary, $webpAbsolute)) {
            unset($binary);

            return $relative;
        }
        unset($binary);

        if ($absolute !== $webpAbsolute) {
            @unlink($absolute);
        }

        return $webpRelative;
    }

    private function writeWebp(string $binary, string $absolute): bool
    {
        $source = @imagecreatefromstring($binary);
        if (! $source instanceof GdImage) {
            return false;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $targetWidth = min(1200, max(1, $width));
        $targetHeight = max(1, (int) round($height * $targetWidth / max(1, $width)));
        $target = imagecreatetruecolor($targetWidth, $targetHeight);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        unset($source);

        $ok = imagewebp($target, $absolute, 78);
        unset($target);

        return $ok && is_file($absolute) && filesize($absolute) > 32;
    }

    private function guessCategory(string $title): string
    {
        $lower = mb_strtolower($title);
        if (str_contains($lower, 'формул') || str_contains($lower, 'гран-при') || str_contains($lower, 'gran pri')) {
            return 'Формула-1';
        }
        if (str_contains($lower, 'матч') || str_contains($lower, 'суперкуб') || str_contains($lower, 'лига')) {
            return 'Спорт';
        }
        if (str_contains($lower, 'фестив')) {
            return 'Фестиваль';
        }

        return 'Концерт';
    }

    private function paraphrase(string $text): string
    {
        if ($text === '') {
            return $text;
        }

        $replacements = [
            'состоится долгожданный концерт' => 'пройдёт долгожданный концерт',
            'состоится концерт' => 'состоится выступление',
            'легендарного тенора' => 'известного тенора',
            'легендарной американской группы' => 'культовой американской группы',
            'это будет яркое музыкальное событие' => 'это будет заметное музыкальное событие',
            'это будет масштабное музыкальное событие' => 'это будет крупное музыкальное событие',
            'незабываемые впечатления' => 'яркие впечатления',
            'в рамках его мирового тура' => 'в рамках мирового тура артиста',
        ];

        foreach ($replacements as $from => $to) {
            $text = str_ireplace($from, $to, $text);
        }

        return $text;
    }

    /**
     * @return list<array{question:string, answer:string}>
     */
    private function defaultFaqs(): array
    {
        return [
            [
                'question' => 'Как забронировать билеты на событие?',
                'answer' => 'Выберите сектор на странице события и отправьте заявку. Менеджер подтвердит наличие и оформит покупку.',
            ],
            [
                'question' => 'Насколько актуальны цены?',
                'answer' => 'Если цена указана на сайте — билеты есть в продаже. Перед оплатой мы ещё раз подтвердим актуальный тариф.',
            ],
            [
                'question' => 'Можно ли добавить перелёт и отель?',
                'answer' => 'Да. В заявке укажите даты и город вылета — соберём поездку под событие.',
            ],
        ];
    }

    private function plainText(string $html): string
    {
        $text = preg_replace('#<(script|style)[^>]*>.*?</\1>#is', ' ', $html) ?? $html;

        return ImportedText::line($text) ?? '';
    }

    private function firstMatch(string $html, string $pattern): ?string
    {
        if (! preg_match($pattern, $html, $match)) {
            return null;
        }

        return $match[1] ?? null;
    }
}
