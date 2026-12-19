<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

#[Fillable([
    'max_message_id',
    'max_url',
    'text',
    'markup',
    'photos',
    'video_url',
    'video_poster',
    'posted_at',
    'is_published',
    'views_count',
])]
class BlogPost extends Model
{
    protected function casts(): array
    {
        return [
            'markup' => 'array',
            'photos' => 'array',
            'posted_at' => 'datetime',
            'is_published' => 'boolean',
            'views_count' => 'integer',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function photos(): array
    {
        return array_values(array_filter($this->photos ?? [], fn ($url) => is_string($url) && $url !== ''));
    }

    public function hasMedia(): bool
    {
        return $this->photos() !== [] || filled($this->video_url);
    }

    public function hasLocalVideo(): bool
    {
        $url = trim((string) $this->video_url);
        if ($url === '') {
            return false;
        }

        return str_starts_with($url, '/storage/')
            || str_contains($url, '/storage/blog/');
    }

    public function playableVideoUrl(): ?string
    {
        return $this->hasLocalVideo() ? (string) $this->video_url : null;
    }

    public function title(int $limit = 90): string
    {
        $text = static::sanitizeText((string) $this->text);
        if ($text === '') {
            return 'Запись блога Look4travel';
        }

        $firstLine = trim((string) Str::before($text, "\n"));
        $source = $firstLine !== '' ? $firstLine : $text;

        return Str::limit($source, $limit, '…');
    }

    public function seoText(): string
    {
        return app(\App\Support\BlogDestinationSeo::class)->text($this);
    }

    /**
     * @return array<string, mixed>
     */
    public function seoInfographic(): array
    {
        return app(\App\Support\BlogDestinationSeo::class)->infographic($this);
    }

    public function seoPageTitle(): string
    {
        $seo = $this->seoInfographic();
        $place = ! empty($seo['has_destination']) && filled($seo['place'] ?? null)
            ? trim((string) $seo['place'])
            : '';
        $season = filled($seo['season_label'] ?? null) ? trim((string) $seo['season_label']) : '';
        $hook = $this->seoTitleHook(58);

        if ($place !== '') {
            $hook = $this->seoTitleHookWithoutPlace($hook, $place);
        }

        if ($hook === '') {
            $hook = $season !== ''
                ? 'куда ехать в '.$season
                : 'заметки о турах и курортах';
        }

        if ($place !== '') {
            $base = $place.': '.$hook;
        } else {
            $base = $hook;
        }

        // Date+time keeps near-identical MAX posts unique in SERP (no DB lookup).
        if ($this->posted_at instanceof Carbon) {
            $dateBit = $this->posted_at->format('d.m H:i');
            if (! str_contains($base, $dateBit)) {
                $base = Str::limit($base, 55, '…').' · '.$dateBit;
            }
        }

        return Str::limit($base, 78, '…').' — блог Look4travel';
    }

    /**
     * Hook for SERP titles from post body start: no emoji, no ALL-CAPS spam.
     */
    public function seoTitleHook(int $limit = 58): string
    {
        $text = static::sanitizeText((string) $this->text);
        if ($text === '') {
            return '';
        }

        // Prefer several early lines so near-duplicate first lines still diverge.
        $lines = preg_split("/\n+/u", $text) ?: [];
        $chunks = [];
        foreach ($lines as $line) {
            $clean = static::stripSeoTitleDecorations($line);
            if ($clean === '') {
                continue;
            }
            $chunks[] = static::normalizeSeoTitleCase($clean);
            if (mb_strlen(implode(' ', $chunks), 'UTF-8') >= $limit + 24) {
                break;
            }
            if (count($chunks) >= 3) {
                break;
            }
        }

        $source = trim(implode(' ', $chunks));
        if ($source === '') {
            $source = static::normalizeSeoTitleCase(static::stripSeoTitleDecorations($text));
        }
        if ($source === '') {
            return '';
        }

        return trim(static::limitSeoTitleHook($source, $limit));
    }

    /**
     * Truncate long hooks but keep a short tail so near-duplicate openings stay unique.
     */
    public static function limitSeoTitleHook(string $text, int $limit): string
    {
        if ($limit < 12 || mb_strlen($text, 'UTF-8') <= $limit) {
            return $text;
        }

        $tail = min(20, (int) floor($limit / 3));
        $head = $limit - $tail - 1;
        if ($head < 8) {
            return mb_substr($text, 0, $limit - 1, 'UTF-8').'…';
        }

        return rtrim(mb_substr($text, 0, $head, 'UTF-8'), " \t-–—,;:").'…'
            .ltrim(mb_substr($text, -$tail, null, 'UTF-8'), " \t-–—,;:");
    }

    public static function stripSeoTitleDecorations(string $text): string
    {
        $text = preg_replace(
            '/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE00}-\x{FE0F}\x{200D}\x{20E3}\x{2300}-\x{23FF}]/u',
            '',
            $text,
        ) ?? $text;
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
        $text = preg_replace('/^[\s\p{P}\p{S}«»„“”]+/u', '', $text) ?? $text;
        $text = trim($text, " \t\n\r\0\x0B-–—|·•");

        return $text;
    }

    public static function normalizeSeoTitleCase(string $text): string
    {
        $letters = preg_replace('/[^\p{L}]/u', '', $text) ?? '';
        $len = mb_strlen($letters, 'UTF-8');
        if ($len < 4) {
            return $text;
        }

        $upperChars = 0;
        for ($i = 0; $i < $len; $i++) {
            $ch = mb_substr($letters, $i, 1, 'UTF-8');
            if ($ch === mb_strtoupper($ch, 'UTF-8') && $ch !== mb_strtolower($ch, 'UTF-8')) {
                $upperChars++;
            }
        }

        if (($upperChars / $len) < 0.45) {
            return $text;
        }

        $lower = mb_strtolower($text, 'UTF-8');

        return mb_strtoupper(mb_substr($lower, 0, 1, 'UTF-8'), 'UTF-8')
            .mb_substr($lower, 1, null, 'UTF-8');
    }

    private function seoTitleHookWithoutPlace(string $hook, string $place): string
    {
        if ($hook === '' || $place === '') {
            return $hook;
        }

        $pattern = '/^'.preg_quote($place, '/').'\b[\s:,\-–—]*/iu';
        $stripped = trim((string) preg_replace($pattern, '', $hook));

        return $stripped !== '' ? $stripped : $hook;
    }

    public function seoPageDescription(): string
    {
        $seo = $this->seoInfographic();
        $parts = [];

        if (filled($seo['about'] ?? null)) {
            $parts[] = \App\Support\Seo::truncate((string) $seo['about'], 120);
        } else {
            $fallback = $this->seoText();
            if ($fallback !== '') {
                $parts[] = \App\Support\Seo::truncate($fallback, 120);
            }
        }

        $visits = is_array($seo['visit'] ?? null) ? $seo['visit'] : [];
        if ($visits !== []) {
            $spots = collect($visits)
                ->pluck('place')
                ->filter(fn ($place) => filled($place))
                ->take(3)
                ->implode(', ');
            if ($spots !== '') {
                $parts[] = 'Что посмотреть: '.$spots.'.';
            }
        }

        if ($parts === []) {
            return \App\Support\Seo::truncate($this->seoText(), 180);
        }

        return \App\Support\Seo::truncate(implode(' ', $parts), 180);
    }

    public function seoImage(): string
    {
        if (filled($this->video_poster)) {
            return (string) $this->video_poster;
        }

        $photos = $this->photos();
        if ($photos !== []) {
            return $photos[0];
        }

        return (string) config('seo.defaults.image', '/images/logo.png');
    }

    /**
     * Tourvisor short search codes from markup links like ?tvsearch=jwqz0e.
     *
     * @return list<string>
     */
    public function tvSearchCodes(): array
    {
        $codes = [];
        $markup = is_array($this->markup) ? $this->markup : [];
        foreach ($markup as $element) {
            if (! is_array($element) || strtolower((string) ($element['type'] ?? '')) !== 'link') {
                continue;
            }
            $url = (string) ($element['url'] ?? '');
            if (preg_match('/[?&]tvsearch=([a-zA-Z0-9_-]+)/', $url, $match) === 1) {
                $codes[] = strtolower($match[1]);
            }
        }

        if (preg_match_all('/[?&]tvsearch=([a-zA-Z0-9_-]+)/', (string) $this->text, $matches) > 0) {
            foreach ($matches[1] as $code) {
                $codes[] = strtolower((string) $code);
            }
        }

        return array_values(array_unique($codes));
    }

    public function firstTvSearchUrl(): ?string
    {
        $code = $this->tvSearchCodes()[0] ?? null;

        return $code !== null ? 'https://look4travel.ru/?tvsearch='.$code : null;
    }

    /**
     * Live "price from" via first tvsearch link, with text fallback.
     *
     * @return array{amount: int, currency: string, label: string, search_url: string}|null
     */
    public function priceFromOffer(bool $live = true): ?array
    {
        $codes = $this->tvSearchCodes();
        if ($live && $codes !== []) {
            $resolved = app(\App\Services\Tourvisor\TourvisorShortSearchPrice::class)->resolve($codes[0]);
            if ($resolved !== null) {
                return $resolved;
            }
        }

        return $this->priceFromTextFallback();
    }

    /**
     * @return array{amount: int, currency: string, label: string, search_url: string}|null
     */
    public function priceFromTextFallback(): ?array
    {
        $text = (string) $this->text;
        if ($text === '') {
            return null;
        }

        if (preg_match('/(\d(?:[\d\s]{2,}))\s*(RUB|₽|руб\.?)/iu', $text, $match) !== 1) {
            return null;
        }

        $amount = (int) preg_replace('/\D+/', '', $match[1]);
        if ($amount < 1) {
            return null;
        }

        $label = 'от '.number_format($amount, 0, ',', ' ').' ₽';

        return [
            'amount' => $amount,
            'currency' => '₽',
            'label' => $label,
            'search_url' => $this->firstTvSearchUrl() ?? route('blog.show', $this, false),
        ];
    }

    /**
     * @return array{name: string, role: string, photo: string, about: string}
     */
    public function author(): array
    {
        return [
            'name' => 'Юлия Маркова',
            'role' => 'менеджер Look4travel',
            'photo' => '/images/team/markova-yulia.jpg',
            'about' => 'Подбираю туры по-человечески: куда ехать сейчас, какой отель брать и где не переплатить.',
        ];
    }

    public function excerpt(int $limit = 280): string
    {
        $text = static::sanitizeText((string) $this->text);

        return $text === '' ? '' : Str::limit($text, $limit);
    }

    public function needsExpansion(int $limit = 220): bool
    {
        $text = (string) $this->text;

        return $text !== '' && mb_strlen($text) > $limit;
    }

    public function displayHtml(?int $limit = null): string
    {
        $text = (string) $this->text;
        if ($text === '') {
            return '';
        }

        $markup = is_array($this->markup) ? $this->markup : [];

        if ($limit !== null) {
            $text = Str::limit(static::sanitizeText($text), $limit);
            $markup = [];
        }

        return static::renderFormattedText($text, $markup);
    }

    /**
     * @param  list<array<string, mixed>>  $markup
     */
    public static function renderFormattedText(string $text, array $markup = []): string
    {
        if ($text === '') {
            return '';
        }

        $units = static::utf16Units($text);
        $length = count($units);
        $opens = [];
        $closes = [];

        foreach ($markup as $element) {
            if (! is_array($element)) {
                continue;
            }

            $type = strtolower((string) ($element['type'] ?? ''));
            $from = max(0, (int) ($element['from'] ?? 0));
            $span = max(0, (int) ($element['length'] ?? 0));
            if ($span === 0 || $from >= $length) {
                continue;
            }

            $to = min($length, $from + $span);
            $opens[$from][] = [$type, $element, $to - $from];
            $closes[$to][] = [$type, $element];
        }

        foreach ($opens as $index => $items) {
            usort($items, fn (array $a, array $b): int => $b[2] <=> $a[2]);
            $opens[$index] = $items;
        }
        foreach ($closes as $index => $items) {
            usort($items, fn (array $a, array $b): int => $a[0] <=> $b[0]);
            $closes[$index] = array_reverse($items);
        }

        $html = '';
        $closeStack = [];
        $skipNextUnit = false;
        for ($i = 0; $i <= $length; $i++) {
            if (isset($closes[$i])) {
                foreach ($closes[$i] as [$type]) {
                    $html .= array_pop($closeStack) ?? static::closeTag($type);
                }
            }

            if (isset($opens[$i])) {
                foreach ($opens[$i] as [$type, $element]) {
                    [$open, $close] = static::wrapTags($type, $element);
                    if ($open !== '') {
                        $html .= $open;
                        $closeStack[] = $close;
                    }
                }
            }

            if ($i >= $length) {
                continue;
            }

            if ($skipNextUnit) {
                $skipNextUnit = false;

                continue;
            }

            [$char, $consumed] = static::utf16UnitsToUtf8($units, $i);
            $html .= e($char);
            $skipNextUnit = $consumed > 1;
        }

        if ($markup === []) {
            $html = preg_replace(
                '~(https?://[^\s<]+|www\.[^\s<]+)~iu',
                '<a href="$1" target="_blank" rel="noopener">$1</a>',
                $html,
            ) ?? $html;
            $html = str_replace('href="www.', 'href="https://www.', $html);
        }

        return nl2br($html, false);
    }

    /**
     * Max markup offsets are UTF-16 code units. Keep raw 2-byte LE units so
     * supplementary-plane emoji (surrogate pairs) stay addressable and renderable.
     *
     * @return list<string>
     */
    private static function utf16Units(string $text): array
    {
        $utf16 = mb_convert_encoding($text, 'UTF-16LE', 'UTF-8');
        if (! is_string($utf16) || $utf16 === '') {
            return [];
        }

        $bytes = strlen($utf16);
        $units = [];

        for ($offset = 0; $offset + 1 < $bytes; $offset += 2) {
            $units[] = substr($utf16, $offset, 2);
        }

        return $units;
    }

    /**
     * @param  list<string>  $units
     * @return array{0: string, 1: int}
     */
    private static function utf16UnitsToUtf8(array $units, int $index): array
    {
        $unit = $units[$index] ?? '';
        if ($unit === '') {
            return ['', 1];
        }

        $code = unpack('v', $unit)[1];
        $next = $units[$index + 1] ?? null;

        if ($code >= 0xD800 && $code <= 0xDBFF && is_string($next)) {
            $nextCode = unpack('v', $next)[1];
            if ($nextCode >= 0xDC00 && $nextCode <= 0xDFFF) {
                $char = mb_convert_encoding($unit.$next, 'UTF-8', 'UTF-16LE');

                return [is_string($char) ? $char : '', 2];
            }
        }

        $char = mb_convert_encoding($unit, 'UTF-8', 'UTF-16LE');

        return [is_string($char) ? $char : '', 1];
    }

    /**
     * @param  array<string, mixed>  $element
     * @return array{0: string, 1: string}
     */
    private static function wrapTags(string $type, array $element): array
    {
        return match ($type) {
            'strong', 'heading' => ['<strong>', '</strong>'],
            'emphasized' => ['<em>', '</em>'],
            'underline' => ['<u>', '</u>'],
            'strikethrough' => ['<s>', '</s>'],
            'monospaced' => ['<code>', '</code>'],
            'highlighted' => ['<mark>', '</mark>'],
            'quote' => ['<blockquote>', '</blockquote>'],
            'link' => [
                '<a href="'.e(static::safeUrl((string) ($element['url'] ?? ''))).'" target="_blank" rel="noopener">',
                '</a>',
            ],
            'user_mention' => filled($element['user_link'] ?? null)
                ? [
                    '<a href="'.e('https://max.ru/'.ltrim((string) $element['user_link'], '@')).'" target="_blank" rel="noopener">',
                    '</a>',
                ]
                : ['<span class="blog-mention">', '</span>'],
            default => ['', ''],
        };
    }

    private static function closeTag(string $type): string
    {
        return static::wrapTags($type, [])[1];
    }

    private static function safeUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '#';
        }

        if (str_starts_with($url, 'www.')) {
            $url = 'https://'.$url;
        }

        if (! preg_match('~^(https?:|mailto:|tel:)~i', $url)) {
            return '#';
        }

        return $url;
    }

    public static function sanitizeText(string $text): string
    {
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = strip_tags($text);
        $text = str_replace("\xc2\xa0", ' ', $text);
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
        $text = preg_replace("/\n{3,}/u", "\n\n", $text) ?? $text;

        return trim($text);
    }

    public function postedLabel(): string
    {
        /** @var Carbon|null $date */
        $date = $this->posted_at;
        if ($date === null) {
            return '';
        }

        $months = [1 => 'января', 2 => 'февраля', 3 => 'марта', 4 => 'апреля', 5 => 'мая', 6 => 'июня', 7 => 'июля', 8 => 'августа', 9 => 'сентября', 10 => 'октября', 11 => 'ноября', 12 => 'декабря'];

        return $date->day.' '.$months[(int) $date->month].' '.$date->year;
    }

    public function viewsLabel(): string
    {
        $count = max(0, (int) $this->views_count);
        $mod100 = $count % 100;
        $mod10 = $count % 10;

        $word = 'просмотров';
        if ($mod10 === 1 && $mod100 !== 11) {
            $word = 'просмотр';
        } elseif ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 10 || $mod100 >= 20)) {
            $word = 'просмотра';
        }

        return number_format($count, 0, ',', ' ').' '.$word;
    }

    public function recordView(): int
    {
        static::query()->whereKey($this->getKey())->increment('views_count');
        $this->views_count = (int) $this->views_count + 1;

        return (int) $this->views_count;
    }
}
