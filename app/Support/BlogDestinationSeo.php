<?php

namespace App\Support;

use App\Models\BlogPost;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class BlogDestinationSeo
{
    /**
     * @return list<string>
     */
    public function paragraphs(BlogPost $post): array
    {
        $plain = BlogPost::sanitizeText((string) $post->text);
        $destination = $this->detect($plain);
        $date = $post->posted_at instanceof Carbon ? $post->posted_at->copy() : now();
        $months = $this->seasonMonths($date);

        if ($destination === null) {
            return [$this->genericParagraph($plain, $post->postedLabel())];
        }

        $paragraphs = [];
        $paragraphs[] = $this->aboutParagraph($destination, $plain, $post->postedLabel());
        $paragraphs[] = $this->seasonParagraph($destination, $months);
        $events = $this->eventsParagraph($destination, $months);
        if ($events !== null) {
            $paragraphs[] = $events;
        }
        $paragraphs[] = $this->recommendationsParagraph($destination);
        $paragraphs[] = 'Если есть желание посетить '.$destination['name'].' в '.$this->monthPairLabel($months).' — напишите мне даты и бюджет: спокойно сравним отели и скажу, что реально стоит брать.';

        return $paragraphs;
    }

    public function text(BlogPost $post): string
    {
        return implode(' ', $this->paragraphs($post));
    }

    /**
     * Structured payload for the on-page SEO infographic (written as Юлия Маркова).
     *
     * @return array<string, mixed>
     */
    public function infographic(BlogPost $post): array
    {
        $plain = BlogPost::sanitizeText((string) $post->text);
        $destination = $this->detect($plain);
        $date = $post->posted_at instanceof Carbon ? $post->posted_at->copy() : now();
        $months = $this->seasonMonths($date);
        $seasonLabel = $this->monthPairLabel($months);
        $author = $post->author();
        $price = $post->priceFromOffer(live: true);
        $searchUrl = $price['search_url'] ?? $post->firstTvSearchUrl();

        if ($destination === null) {
            $about = $this->genericParagraph($plain, $post->postedLabel());
            if ($price !== null) {
                $about .= ' По ссылке из поста сейчас вижу '.$price['label'].' — можно ориентироваться на эту цифру и дальше уже точечно подбирать.';
            }

            return [
                'has_destination' => false,
                'title' => 'Комментарий менеджера',
                'subtitle' => $author['name'].' · '.$author['role'],
                'place' => null,
                'country' => null,
                'type_label' => null,
                'season_label' => $seasonLabel,
                'about' => $about,
                'why_now' => [],
                'events' => [],
                'visit' => [],
                'suits' => [],
                'pitfalls' => [],
                'price' => $price,
                'search_url' => $searchUrl,
                'author' => $author,
                'cta' => 'Если хотите, напишите мне даты и бюджет — спокойно сравним варианты вместе.',
                'cta_url' => $searchUrl ?: url('/'),
                'meta' => $about,
            ];
        }

        $whyNow = [];
        foreach ($months as $month) {
            $reason = $destination['season'][$month] ?? null;
            if (is_string($reason) && $reason !== '') {
                $whyNow[] = [
                    'month' => $this->monthName($month),
                    'text' => $reason,
                ];
            }
        }

        $events = [];
        foreach ($months as $month) {
            foreach ($destination['events'][$month] ?? [] as $event) {
                if (is_string($event) && $event !== '') {
                    $events[] = [
                        'month' => $this->monthName($month),
                        'text' => $event,
                    ];
                }
            }
        }

        $typeLabel = match ($destination['type']) {
            'city' => 'город',
            'resort' => 'курорт',
            default => 'страна',
        };

        $about = $this->purposeAbout($destination, $plain, $post->postedLabel(), $price);

        $suits = $destination['suits'] ?? [
            'если хотите просто выбрать даты и уехать без головной боли',
            'если любите формат «прилетели — и уже отдыхаете»',
        ];
        $pitfalls = $destination['pitfalls'] ?? [
            'цены прыгают быстро, так что лучше сверять свежий поиск на сайте',
            'смотрите не только звёзды: питание, перелёт и где стоит отель решают больше',
        ];

        $ctaUrl = $searchUrl ?: ($destination['page'] ?? url('/'));
        $payload = [
            'has_destination' => true,
            'destination_key' => $destination['key'] ?? null,
            'page' => $destination['page'] ?? null,
            'entry_guide' => $destination['entry_guide'] ?? null,
            'title' => $destination['name'],
            'subtitle' => 'Комментарий Юлии Марковой · '.$destination['country'],
            'place' => $destination['name'],
            'country' => $destination['country'],
            'type_label' => $typeLabel,
            'season_label' => $seasonLabel,
            'about' => $about,
            'why_now' => $whyNow,
            'events' => $events,
            'visit' => $this->visitCards($destination),
            'suits' => array_slice($suits, 0, 3),
            'pitfalls' => array_slice($pitfalls, 0, 3),
            'price' => $price,
            'search_url' => $searchUrl,
            'author' => $author,
            'cta' => 'Если есть желание посетить '.$destination['name'].' в '.$seasonLabel.' — напишите мне даты. Подберу отель так, чтобы не переплатить и не разочароваться.',
            'cta_url' => $ctaUrl,
            'meta' => '',
        ];
        $payload['meta'] = $about;

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $destination
     * @param  array{label: string}|null  $price
     */
    private function purposeAbout(array $destination, string $plain, string $postedLabel, ?array $price): string
    {
        $extra = trim((string) ($destination['about'] ?? ''));
        if ($extra !== '') {
            $extra = mb_strtoupper(mb_substr($extra, 0, 1)).mb_substr($extra, 1);
            if (! str_ends_with($extra, '.')) {
                $extra .= '.';
            }
        }

        $about = trim($this->purposeLead($destination, $plain).' '.$extra);
        if ($price !== null) {
            $about .= ' По ссылке из поста сейчас вижу '.$price['label'].' — от этой цены «от» уже удобно ориентироваться.';
        }
        if ($postedLabel !== '') {
            $about .= ' Публикация от '.$postedLabel.'.';
        }

        return $about;
    }

    /**
     * @param  array<string, mixed>  $destination
     */
    private function purposeLead(array $destination, string $plain): string
    {
        $topic = $this->postTopic($plain);
        if ($topic === null) {
            return 'Пост я создала для того, чтобы коротко объяснить, зачем ехать в '.$destination['name'].' и на что смотреть при выборе.';
        }

        $lower = mb_strtolower($topic);
        if (str_contains($lower, 'отел') || str_contains($lower, 'рифами') || str_contains($lower, 'коралл')) {
            return 'Пост я создала для того, чтобы помочь выбрать направление и отель в '.$destination['name'].': '.$topic.'.';
        }
        if (str_contains($lower, 'цен') || str_contains($lower, 'тур')) {
            return 'Пост я создала для того, чтобы показать актуальные варианты по '.$destination['name'].': '.$topic.'.';
        }

        return 'Пост я создала для того, чтобы разобрать '.$destination['name'].' по сути: '.$topic.'.';
    }

    /**
     * @param  array<string, mixed>  $destination
     * @return list<array{place: string, why: string, description: string, image: string|null, slug: string}>
     */
    private function visitCards(array $destination): array
    {
        $key = (string) ($destination['key'] ?? 'place');
        $cards = [];

        foreach (array_slice($destination['visit'] ?? [], 0, 3) as $item) {
            if (! is_array($item) || empty($item['place'])) {
                continue;
            }

            $slug = (string) ($item['slug'] ?? Str::slug((string) $item['place'], '-', 'ru'));
            if ($slug === '') {
                $slug = 'spot-'.(count($cards) + 1);
            }

            $relative = 'images/blog/visit/'.$key.'-'.$slug.'.jpg';
            $image = is_file(public_path($relative)) ? '/'.$relative : null;
            $description = trim((string) ($item['description'] ?? ''));
            if ($description === '') {
                $description = trim((string) ($item['why'] ?? ''));
            }

            $cards[] = [
                'place' => (string) $item['place'],
                'why' => (string) ($item['why'] ?? ''),
                'description' => $description,
                'image' => $image,
                'slug' => $slug,
            ];
        }

        return $cards;
    }

    /**
     * First line of the post, cleaned for human reading.
     */
    private function postTopic(string $plain): ?string
    {
        if ($plain === '') {
            return null;
        }

        $line = trim((string) Str::before($plain, "\n"));
        if ($line === '') {
            $line = $plain;
        }

        $line = Str::limit($line, 90, '…');
        $letters = preg_replace('/[^\p{L}]+/u', '', $line) ?? '';
        $upper = preg_replace('/[^\p{Lu}]+/u', '', $line) ?? '';
        if ($letters !== '' && mb_strlen($upper) >= (int) (mb_strlen($letters) * 0.7)) {
            $line = mb_strtolower($line);
            $line = mb_strtoupper(mb_substr($line, 0, 1)).mb_substr($line, 1);
            $line = preg_replace_callback(
                '/(?<!\p{L})(египт\p{L}*|тайланд\p{L}*|таиланд\p{L}*|мальдив\p{L}*|турци\p{L}*|вьетнам\p{L}*|китай\p{L}*|оаэ|дубай\p{L}*|хургад\p{L}*|паттай\p{L}*|хайнан\p{L}*|пекин\p{L}*|шарм(?:[-\s]?эль[-\s]?шейх)?)(?!\p{L})/ui',
                static fn (array $m): string => mb_strtoupper(mb_substr($m[0], 0, 1)).mb_strtolower(mb_substr($m[0], 1)),
                $line
            ) ?? $line;
        }

        return $line !== '' ? $line : null;
    }

    /**
     * @return array{
     *   key: string,
     *   name: string,
     *   country: string,
     *   type: string,
     *   about: string,
     *   season: array<int, string>,
     *   events: array<int, list<string>>,
     *   visit: list<array{place: string, why: string}>
     * }|null
     */
    public function detect(string $text): ?array
    {
        $haystack = $this->normalize($text);
        if ($haystack === '') {
            return null;
        }

        $best = null;
        $bestLen = 0;

        foreach ($this->catalog() as $destination) {
            foreach ($destination['aliases'] as $alias) {
                $needle = $this->normalize($alias);
                $len = mb_strlen($needle);
                // Prefer the longest alias; keep the first/more specific destination on ties.
                if ($needle === '' || $len < $bestLen) {
                    continue;
                }
                if ($len === $bestLen && $best !== null) {
                    continue;
                }
                if ($this->containsWord($haystack, $needle)) {
                    $best = $destination;
                    $bestLen = $len;
                }
            }
        }

        return $best;
    }

    /**
     * @return array{0: int, 1: int}
     */
    public function seasonMonths(Carbon $date): array
    {
        $current = (int) $date->month;
        $next = $current === 12 ? 1 : $current + 1;

        return [$current, $next];
    }

    private function genericParagraph(string $plain, string $postedLabel): string
    {
        if ($plain === '') {
            return 'Пост я создала для того, чтобы коротко подсказать: куда ехать сейчас, какой отель брать и на какие даты лучше смотреть.';
        }

        $topic = $this->postTopic($plain) ?? Str::limit($plain, 160, '…');
        $datePart = $postedLabel !== '' ? " Публикация от {$postedLabel}." : '';

        return "Пост я создала для того, чтобы разобрать тему по делу: {$topic}.{$datePart} "
            .'Если нужно — сравню варианты на сайте и скажу честно, что брать.';
    }

    /**
     * @param  array<string, mixed>  $destination
     */
    private function aboutParagraph(array $destination, string $plain, string $postedLabel): string
    {
        return $this->purposeAbout($destination, $plain, $postedLabel, null);
    }

    /**
     * @param  array<string, mixed>  $destination
     * @param  array{0: int, 1: int}  $months
     */
    private function seasonParagraph(array $destination, array $months): string
    {
        $pair = $this->monthPairLabel($months);
        $reasons = [];
        foreach ($months as $month) {
            $reason = $destination['season'][$month] ?? null;
            if (is_string($reason) && $reason !== '') {
                $reasons[] = $this->monthName($month).' — '.$reason;
            }
        }

        if ($reasons === []) {
            return "На {$pair} я бы уже смотрела {$destination['name']}: чем раньше зафиксируем даты, тем спокойнее с хорошим номером.";
        }

        return "Почему именно {$pair} для {$destination['name']}: "
            .implode(' ', $reasons)
            .' Короче, сейчас самое время не тянуть.';
    }

    /**
     * @param  array<string, mixed>  $destination
     * @param  array{0: int, 1: int}  $months
     */
    private function eventsParagraph(array $destination, array $months): ?string
    {
        $events = [];
        foreach ($months as $month) {
            $list = $destination['events'][$month] ?? [];
            foreach ($list as $event) {
                if (is_string($event) && $event !== '') {
                    $events[] = $this->monthName($month).' — '.$event;
                }
            }
        }

        if ($events === []) {
            return null;
        }

        return 'Если хотите праздничную атмосферу, я обычно ориентируюсь на это: '
            .implode('; ', array_unique($events))
            .'. Под эти даты и вылет подбираем.';
    }

    /**
     * @param  array<string, mixed>  $destination
     */
    private function recommendationsParagraph(array $destination): string
    {
        /** @var list<array{place: string, why: string}> $visit */
        $visit = $destination['visit'];
        $bits = [];
        foreach (array_slice($visit, 0, 3) as $item) {
            $bits[] = $item['place'].' — '.$item['why'];
        }

        return 'Из must-see в '.$destination['name'].' я почти всегда советую: '.implode('; ', $bits).'.';
    }

    /**
     * @param  array{0: int, 1: int}  $months
     */
    public function monthPairLabel(array $months): string
    {
        return $this->monthNameGenitive($months[0]).'–'.$this->monthNameGenitive($months[1]);
    }

    private function monthName(int $month): string
    {
        return [
            1 => 'январь', 2 => 'февраль', 3 => 'март', 4 => 'апрель',
            5 => 'май', 6 => 'июнь', 7 => 'июль', 8 => 'август',
            9 => 'сентябрь', 10 => 'октябрь', 11 => 'ноябрь', 12 => 'декабрь',
        ][$month] ?? '';
    }

    private function monthNameGenitive(int $month): string
    {
        return [
            1 => 'январь', 2 => 'февраль', 3 => 'март', 4 => 'апрель',
            5 => 'май', 6 => 'июнь', 7 => 'июль', 8 => 'август',
            9 => 'сентябрь', 10 => 'октябрь', 11 => 'ноябрь', 12 => 'декабрь',
        ][$month] ?? '';
    }

    private function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = str_replace(['ё', 'й'], ['е', 'и'], $text);
        $text = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    private function containsWord(string $haystack, string $needle): bool
    {
        if ($needle === '') {
            return false;
        }

        // Allow soft matching inside travel copy without strict word boundaries for multi-word resorts.
        return str_contains($haystack, $needle);
    }

    /**
     * Related published posts with the same destination key.
     *
     * @return \Illuminate\Support\Collection<int, BlogPost>
     */
    public function relatedPosts(BlogPost $post, int $limit = 3): \Illuminate\Support\Collection
    {
        $detected = $this->detect((string) $post->text);
        $key = is_array($detected) ? (string) ($detected['key'] ?? '') : '';
        if ($key === '') {
            return collect();
        }

        return BlogPost::query()
            ->published()
            ->whereKeyNot($post->getKey())
            ->orderByDesc('posted_at')
            ->orderByDesc('id')
            ->limit(60)
            ->get()
            ->filter(function (BlogPost $candidate) use ($key): bool {
                $other = $this->detect((string) $candidate->text);

                return is_array($other) && ($other['key'] ?? null) === $key;
            })
            ->take(max(1, $limit))
            ->values();
    }

    /**
     * Recent blog posts that match a destination landing slug (e.g. kitaj, vietnam).
     *
     * @return \Illuminate\Support\Collection<int, BlogPost>
     */
    public function postsForSiteSlug(string $slug, int $limit = 6): \Illuminate\Support\Collection
    {
        $slug = trim($slug, '/');
        if ($slug === '') {
            return collect();
        }

        $keys = [];
        foreach ($this->catalog() as $destination) {
            $page = trim((string) ($destination['page'] ?? ''), '/');
            if ($page === $slug || str_starts_with($page, $slug.'-') || str_starts_with($page, $slug.'/')) {
                $keys[] = (string) $destination['key'];
            }
        }

        $slugKeyMap = [
            'kitaj' => ['china', 'hainan', 'beijing'],
            'thailand' => ['thailand', 'pattaya'],
            'egypt' => ['egypt', 'hurghada', 'sharm'],
            'vietnam' => ['vietnam'],
            'maldives' => ['maldives'],
            'sri-lanka' => ['sri_lanka'],
            'tanzania' => ['tanzania'],
            'indonesia' => ['indonesia'],
            'turkey' => ['turkey'],
        ];
        foreach ($slugKeyMap[$slug] ?? [] as $key) {
            $keys[] = $key;
        }
        $keys = array_values(array_unique($keys));
        if ($keys === []) {
            return collect();
        }

        return BlogPost::query()
            ->published()
            ->orderByDesc('posted_at')
            ->orderByDesc('id')
            ->limit(80)
            ->get()
            ->filter(function (BlogPost $post) use ($keys): bool {
                $detected = $this->detect((string) $post->text);

                return is_array($detected) && in_array((string) ($detected['key'] ?? ''), $keys, true);
            })
            ->take(max(1, $limit))
            ->values();
    }

    public function entryGuideForSiteSlug(string $slug): ?string
    {
        $slug = trim($slug, '/');
        $map = [
            'kitaj' => '/poleznye-ssylki/kitaj',
            'thailand' => '/poleznye-ssylki/thailand',
            'egypt' => '/poleznye-ssylki/egypt',
            'vietnam' => '/poleznye-ssylki/vietnam',
            'maldives' => '/poleznye-ssylki/maldives',
            'sri-lanka' => '/poleznye-ssylki/sri-lanka',
            'tanzania' => '/poleznye-ssylki/tanzania',
            'indonesia' => '/poleznye-ssylki/indonesia',
            'seychelles' => '/poleznye-ssylki/seychelles',
            'mauritius' => '/poleznye-ssylki/mauritius',
            'qatar' => '/poleznye-ssylki/qatar',
            'turkey' => '/poleznye-ssylki/turkey',
            'uae' => '/poleznye-ssylki/uae',
        ];

        return $map[$slug] ?? null;
    }

    /**
     * @return list<array{
     *   key: string,
     *   name: string,
     *   country: string,
     *   type: string,
     *   aliases: list<string>,
     *   about: string,
     *   season: array<int, string>,
     *   events: array<int, list<string>>,
     *   visit: list<array{place: string, why: string}>
     * }>
     */
    private function catalog(): array
    {
        return [
            [
                'key' => 'pattaya',
                'name' => 'Паттайя',
                'country' => 'Таиланд',
                'type' => 'resort',
                'page' => '/thailand-pattaya',
                'entry_guide' => '/poleznye-ssylki/thailand',
                'aliases' => ['паттайа', 'паттайя', 'pattaya'],
                'about' => 'тут можно нормально отдохнуть у моря без безумных цен: отелей полно, до Бангкока рукой подать.',
                'suits' => ['парам и семьям на простой пляжный отдых', 'если хотите бунгало/виллу подальше от шума', 'если Таиланд смотрите в первый раз и без сложного маршрута'],
                'pitfalls' => ['центр и спокойные районы — это разные вселенные', 'смотрите, какая линия пляжа и что с питанием', 'на хорошие даты цены улетают быстро'],
                'season' => [
                    11 => 'сухой сезон уже включается: меньше дождей, гулять приятно весь день',
                    12 => 'погода огонь, праздничная атмосфера — самое то для бунгало у моря',
                    1 => 'солнце стабильное, после каникул ещё можно поймать нормальные даты',
                    2 => 'сухой сезон ещё держится, море и лёгкие поездки комфортные',
                ],
                'events' => [
                    12 => ['Новый год: ужины, шоу и салют на набережной'],
                    1 => ['продолжение новогодних каникул'],
                ],
                'visit' => [
                    [
                        'slug' => 'walking-street',
                        'place' => 'Walking Street',
                        'why' => 'главная вечерняя улица курорта',
                        'description' => 'Главная ночная улица Паттайи у набережной: бары, шоу, клубы. Работает вечером и ночью; днём здесь почти нечего смотреть.',
                    ],
                    [
                        'slug' => 'koh-larn',
                        'place' => 'остров Ко Лан',
                        'why' => 'ближайший остров с более чистой водой',
                        'description' => 'Остров в 7–8 км от Паттайи, паром около 40–45 минут. Вода обычно чище городской; популярны пляжи Таваен и Самаэ.',
                    ],
                    [
                        'slug' => 'sanctuary-of-truth',
                        'place' => 'Святилище Истины',
                        'why' => 'деревянный храмовый комплекс',
                        'description' => 'Огромный деревянный храм у моря в районе На Клыа: резьба по мотивам индуизма и буддизма, высота около 100 м. Скорее видовая и фото-точка, чем пляж; обычно хватает 1,5–2 часов.',
                    ],
                ],
            ],
            [
                'key' => 'thailand',
                'name' => 'Таиланд',
                'country' => 'Таиланд',
                'type' => 'country',
                'page' => '/thailand',
                'entry_guide' => '/poleznye-ssylki/thailand',
                'aliases' => ['таиланд', 'тайланд', 'thailand'],
                'about' => 'зимой это море, еда и большой выбор отелей под разный бюджет',
                'suits' => ['если зимой хочется моря без драмы', 'семьям и парам', 'если любите выбирать из многих вариантов'],
                'pitfalls' => ['Паттайя, Пхукет и острова — совсем разный отдых', 'смотрите сезон дождей именно по вашему курорту', 'звёзды отеля сами по себе почти ничего не говорят'],
                'season' => [
                    11 => 'старт сухого сезона на большинстве пляжей',
                    12 => 'пик комфортной погоды и новогодних дат',
                    1 => 'сухой сезон: удобно и для пляжа, и для поездок',
                    2 => 'сухой сезон ещё держится',
                ],
                'events' => [
                    12 => ['Новый год на курортах'],
                    1 => ['высокий туристический сезон'],
                    4 => ['Сонгкран — тайский Новый год'],
                ],
                'visit' => [
                    [
                        'slug' => 'bangkok',
                        'place' => 'Бангкок',
                        'why' => 'столица, храмы и старт маршрута',
                        'description' => 'Столица: Большой дворец, Ват Арун, рынки и стритфуд. Часто 1–2 дня на старте маршрута перед вылетом на пляж.',
                    ],
                    [
                        'slug' => 'beach-resorts',
                        'place' => 'Паттайя или Пхукет',
                        'why' => 'основные пляжные курорты',
                        'description' => 'Паттайя — ближе к Бангкоку и обычно дешевле; Пхукет — остров с разными бухтами, от Патонга до более спокойных пляжей.',
                    ],
                    [
                        'slug' => 'nearby-islands',
                        'place' => 'острова рядом',
                        'why' => 'день на воде рядом с курортом',
                        'description' => 'Однодневные выезды с курорта: Ко Лан у Паттайи, острова Пхи-Пхи/Рача у Пхукета. Берут ради воды и снорклинга.',
                    ],
                ],
            ],
            [
                'key' => 'hurghada',
                'name' => 'Хургада',
                'country' => 'Египет',
                'type' => 'resort',
                'page' => '/egypt',
                'entry_guide' => '/poleznye-ssylki/egypt',
                'aliases' => ['хургада', 'hurghada'],
                'about' => 'тёплое Красное море и семейный all inclusive без дальнего перелёта',
                'suits' => ['семьям с детьми', 'если хотите всё включено и без лишней беготни', 'если зимой нужно море без дальнего перелёта'],
                'pitfalls' => ['риф и вход в воду у каждого отеля свои — это надо смотреть', 'зимой спрашивайте про подогрев бассейна/аквапарка', 'ветер сильно зависит от бухты'],
                'season' => [
                    11 => 'мягкая погода без летней жары',
                    12 => 'стабильное зимнее море из России',
                    1 => 'сухо и солнечно — удобно семьям',
                    2 => 'тепло без летней духоты',
                    3 => 'комфортные даты до весеннего наплыва',
                ],
                'events' => [
                    12 => ['новогодние ужины в отелях'],
                    1 => ['каникулы и праздничная анимация'],
                    4 => ['весенние праздники'],
                ],
                'visit' => [
                    [
                        'slug' => 'shore-snorkel',
                        'place' => 'снорклинг у берега',
                        'why' => 'кораллы Красного моря',
                        'description' => 'У многих отелей риф начинается у понтона или берега: кораллы и рыбы Красного моря без дальней лодки. Качество входа в воду зависит от конкретного отеля.',
                    ],
                    [
                        'slug' => 'giftun',
                        'place' => 'остров Giftun',
                        'why' => 'морская экскурсия на день',
                        'description' => 'Охраняемый остров в Красном море, до него обычно 45–60 минут на лодке. День: пляж, снорклинг, иногда обед на борту.',
                    ],
                    [
                        'slug' => 'desert-safari',
                        'place' => 'пустынное сафари',
                        'why' => 'короткий выезд в пустыню',
                        'description' => 'Выезд в пустыню на джипах или квадроциклах, часто с закатом и ужином. Обычно полдня, без ночёвки.',
                    ],
                ],
            ],
            [
                'key' => 'sharm',
                'name' => 'Шарм-эль-Шейх',
                'country' => 'Египет',
                'type' => 'resort',
                'page' => '/egypt-reef',
                'entry_guide' => '/poleznye-ssylki/egypt',
                'aliases' => ['шарм эль шеих', 'шарм-эль-шейх', 'шарм эль шейх', 'шарм', 'sharm'],
                'about' => 'курорт с сильными рифами, прозрачной водой и отелями, где можно почти не выезжать',
                'suits' => ['если любите маску и кораллы', 'парам и семьям на спокойный all inclusive без гонки по экскурсиям'],
                'pitfalls' => ['не на каждом пляже удобно заходить в воду', 'смотрите, далеко ли до Наама-Бей, если хотите погулять вечером', 'места на хорошие даты лучше ловить заранее'],
                'season' => [
                    11 => 'бархатный сезон: тёплое море без жары',
                    12 => 'тёплое море зимой и праздники в отелях',
                    1 => 'сухая погода и сильный рифовый сезон',
                    2 => 'море ещё отличное, без летнего пекла',
                ],
                'events' => [
                    12 => ['новогодние ужины и шоу в отелях'],
                    1 => ['пик высокого сезона на Красном море'],
                ],
                'visit' => [
                    [
                        'slug' => 'ras-mohammed',
                        'place' => 'Рас-Мохаммед',
                        'why' => 'нацпарк с лучшими рифами',
                        'description' => 'Национальный парк на южной оконечности Синая, ~30–40 км от Шарма. Известен рифами Yolanda и Shark Reef; обычно едут на лодке на полдня или день.',
                    ],
                    [
                        'slug' => 'naama-bay',
                        'place' => 'Наама-Бей',
                        'why' => 'главная прогулочная набережная',
                        'description' => 'Центральная бухта курорта: набережная, магазины, кафе, вечерние прогулки. Если отель далеко, на такси 15–30 минут.',
                    ],
                    [
                        'slug' => 'hotel-reef',
                        'place' => 'кораллы у отеля',
                        'why' => 'снорклинг без дальней дороги',
                        'description' => 'Во многих отелях Шарма риф у понтона: снорклинг без экскурсии. Смотрите тип берега — песок, кораллы или только понтон.',
                    ],
                ],
            ],
            [
                'key' => 'egypt',
                'name' => 'Египет',
                'country' => 'Египет',
                'type' => 'country',
                'page' => '/egypt',
                'entry_guide' => '/poleznye-ssylki/egypt',
                'aliases' => ['египет', 'egypt'],
                'about' => 'быстрое зимнее море: короткий перелёт, all inclusive и курорты под разный бюджет',
                'suits' => ['семьям', 'если зимой хочется моря без долгой дороги', 'если важны рифы и тёплая вода'],
                'pitfalls' => ['тут почти всё решает отель — бухта и риф важнее красивой картинки', 'на праздники лучше не тянуть с бронью'],
                'season' => [
                    11 => 'тепло без июльской жары',
                    12 => 'сильный вариант Нового года у моря',
                    1 => 'сухая тёплая зима для семей',
                    2 => 'ещё комфортно для пляжа и выездов',
                    3 => 'хорошие даты до весеннего подорожания',
                ],
                'events' => [
                    12 => ['новогодние праздники на Красном море'],
                    1 => ['каникулы в отелях'],
                    4 => ['весенние праздники'],
                ],
                'visit' => [
                    [
                        'slug' => 'red-sea-resorts',
                        'place' => 'Хургада или Шарм',
                        'why' => 'основные пляжные курорты',
                        'description' => 'Два главных курорта Красного моря. Хургада чаще семейнее и доступнее по цене; Шарм сильнее по рифам и дайвингу.',
                    ],
                    [
                        'slug' => 'cairo-pyramids',
                        'place' => 'Каир и пирамиды',
                        'why' => 'главные исторические объекты',
                        'description' => 'Пирамиды Гизы и Каир: отдельная экскурсия с курорта или стыковка. Из Хургады/Шарма обычно на самолёте или долгим трансфером.',
                    ],
                    [
                        'slug' => 'reef-boats',
                        'place' => 'морские прогулки к рифам',
                        'why' => 'снорклинг и дайвинг',
                        'description' => 'Лодочные выходы к рифам на полдня или день. Нужны, если у отеля слабый вход в воду или хочется более «дикие» точки.',
                    ],
                ],
            ],
            [
                'key' => 'hainan',
                'name' => 'Хайнань',
                'country' => 'Китай',
                'type' => 'resort',
                'page' => '/kitaj',
                'entry_guide' => '/poleznye-ssylki/kitaj',
                'aliases' => ['хаинань', 'хайнань', 'о хаинань', 'остров хаинань', 'hainan'],
                'about' => 'китайский курорт у моря — особенно удобно на Новый год и зимние каникулы',
                'suits' => ['если Китай хотите у моря', 'на новогодние каникулы', 'парам и семьям'],
                'pitfalls' => ['на праздники цены кусаются — смотрите соседние даты', 'бухты Саньи разные по вайбу, это важно'],
                'season' => [
                    11 => 'старт сухого пляжного сезона',
                    12 => 'удобное окно на новогодние каникулы',
                    1 => 'мягкая солнечная зима',
                    2 => 'ещё комфортно до роста влажности',
                ],
                'events' => [
                    12 => ['западный Новый год в Санье'],
                    1 => ['подготовка к китайскому Новому году'],
                    2 => ['Чуньцзе — китайский Новый год'],
                ],
                'visit' => [
                    [
                        'slug' => 'sanya-bays',
                        'place' => 'бухты Саньи',
                        'why' => 'основные пляжные зоны острова',
                        'description' => 'Основные пляжные зоны Саньи: Ялунвань (длинный песчаный пляж), Дадунхай (ближе к центру), Хадаван. От бухты зависят шум, виды и отели.',
                    ],
                    [
                        'slug' => 'nanshan',
                        'place' => 'парк Nanshan',
                        'why' => 'храмовый комплекс у моря',
                        'description' => 'Буддийский парк у моря к западу от Саньи: храмы, статуя Гуаньинь высотой более 100 м. Обычно полдня на прогулку.',
                    ],
                    [
                        'slug' => 'monkey-island',
                        'place' => 'остров Обезьян',
                        'why' => 'короткая экскурсия с канаткой',
                        'description' => 'Остров Наньвань у Саньи: канатная дорога над морем и парк с обезьянами. Лёгкий выезд на 3–4 часа.',
                    ],
                ],
            ],
            [
                'key' => 'beijing',
                'name' => 'Пекин',
                'country' => 'Китай',
                'type' => 'city',
                'page' => '/kitaj',
                'entry_guide' => '/poleznye-ssylki/kitaj',
                'aliases' => ['пекин', 'beijing'],
                'about' => 'классический Китай за одну поездку: стена, Запретный город и центр столицы',
                'suits' => ['на первый раз в Китай', 'если любите экскурсии, а не только пляж'],
                'pitfalls' => ['зимой прохладно — берите удобную обувь и слои', 'на праздники всё бронируйте раньше'],
                'season' => [
                    11 => 'сухой сезон удобен для экскурсий',
                    12 => 'каникулы с городской программой',
                    1 => 'меньше летней толпы',
                    2 => 'атмосфера китайского Нового года',
                ],
                'events' => [
                    12 => ['новогодние иллюминации'],
                    1 => ['подготовка к Чуньцзе'],
                    2 => ['китайский Новый год: ярмарки и гуляния'],
                ],
                'visit' => [
                    [
                        'slug' => 'forbidden-city',
                        'place' => 'Запретный город',
                        'why' => 'императорский дворец в центре',
                        'description' => 'Бывший императорский дворец XV века в центре Пекина, ~980 зданий. На осмотр лучше закладывать 2–3 часа; рядом площадь Тяньаньмэнь.',
                    ],
                    [
                        'slug' => 'great-wall',
                        'place' => 'Великая стена',
                        'why' => 'главный символ Китая',
                        'description' => 'Чаще всего едут на участки Бадалин или Мутяньюй: 1–1,5 часа от города. Полдня или день с трансфером.',
                    ],
                    [
                        'slug' => 'temple-hutongs',
                        'place' => 'храм Неба и хутуны',
                        'why' => 'храм и старые кварталы',
                        'description' => 'Храм Неба — парк и алтарь XV века; хутуны рядом — старые переулки с дворами. Удобно совместить в один день.',
                    ],
                ],
            ],
            [
                'key' => 'china',
                'name' => 'Китай',
                'country' => 'Китай',
                'type' => 'country',
                'page' => '/kitaj',
                'entry_guide' => '/poleznye-ssylki/kitaj',
                'aliases' => ['китай', 'china'],
                'about' => 'можно собрать и пляжный Хайнань, и насыщенный экскурсионный маршрут',
                'suits' => ['экскурсионные поездки', 'комби «море + города»', 'новогодние программы'],
                'pitfalls' => ['темп маршрутов очень разный — лучше сказать мне, насколько вы готовы бегать', 'на праздники места разбирают быстро', 'визовый сценарий зависит от дат и маршрута'],
                'season' => [
                    11 => 'удобно собирать комби до зимних праздников',
                    12 => 'сильный сезон для Хайнаня и city-break',
                    1 => 'каникулы и мягкая зима на юге',
                    2 => 'китайский Новый год',
                ],
                'events' => [
                    12 => ['западный Новый год'],
                    1 => ['подготовка к Чуньцзе'],
                    2 => ['китайский Новый год'],
                ],
                'visit' => [
                    [
                        'slug' => 'hainan',
                        'place' => 'Хайнань',
                        'why' => 'пляжный курорт',
                        'description' => 'Остров на юге Китая, курортная зона Санья. Берут за море и тёплую зиму, а не за экскурсионный темп городов.',
                    ],
                    [
                        'slug' => 'beijing',
                        'place' => 'Пекин',
                        'why' => 'история и главные символы',
                        'description' => 'Столица: Запретный город, Великая стена, площадь Тяньаньмэнь. Обычно 3–4 дня плотной программы.',
                    ],
                    [
                        'slug' => 'shanghai-guilin',
                        'place' => 'Шанхай или Гуйлинь',
                        'why' => 'современный город или природа',
                        'description' => 'Шанхай — небоскрёбы и набережная Банд; Гуйлинь/Яншо — карстовые горы и река Ли. Разный темп поездки.',
                    ],
                ],
            ],
            [
                'key' => 'maldives',
                'name' => 'Мальдивы',
                'country' => 'Мальдивы',
                'type' => 'country',
                'page' => '/maldives',
                'entry_guide' => '/poleznye-ssylki/maldives',
                'aliases' => ['мальдивы', 'мальдив', 'maldives'],
                'about' => 'формат «океан, виллы и тишина» — особенно хорошо для отдыха вдвоём',
                'suits' => ['парам', 'если нужен спокойный красивый пляж без беготни', 'если ловите акцию с апгрейдом питания'],
                'pitfalls' => ['смотрите трансфер и риф у конкретного отеля', 'акции BB=AI бывают не на все даты — проверяем'],
                'season' => [
                    11 => 'старт сухого сезона',
                    12 => 'тёплый океан и праздничные даты',
                    1 => 'пик сухого сезона',
                    2 => 'сильный пляжный сезон',
                    3 => 'комфортно до влажного периода',
                ],
                'events' => [
                    12 => ['праздничные ужины на курортах'],
                    1 => ['высокий романтический сезон'],
                ],
                'visit' => [
                    [
                        'slug' => 'house-reef',
                        'place' => 'house reef у отеля',
                        'why' => 'снорклинг с берега',
                        'description' => 'House reef у вилл/пляжа резорта: снорклинг с берега или понтона. Качество рифа сильно зависит от отеля — это ключевой пункт при выборе.',
                    ],
                    [
                        'slug' => 'sunset-cruise',
                        'place' => 'закатный круиз',
                        'why' => 'прогулка на закате, часто с дельфинами',
                        'description' => 'Прогулка на дони на 1–2 часа на закате. Часто ищут дельфинов; лёгкая активность без долгого дня в море.',
                    ],
                    [
                        'slug' => 'local-island',
                        'place' => 'локальный остров',
                        'why' => 'обычная жизнь рядом с резортом',
                        'description' => 'Жилой атолл рядом с резортом: мечеть, рынок, местные кафе. Обычно 1–2 часа на лодке, если отель это предлагает.',
                    ],
                ],
            ],
            [
                'key' => 'uae',
                'name' => 'ОАЭ',
                'country' => 'ОАЭ',
                'type' => 'country',
                'entry_guide' => '/poleznye-ssylki/uae',
                'aliases' => ['оаэ', 'дубай', 'абу даби', 'абу-даби', 'uae', 'dubai'],
                'about' => 'короткий перелёт, солнце зимой, шопинг и городские локации в одном отпуске',
                'suits' => ['на city-break', 'если хотите солнце зимой без долгой дороги'],
                'pitfalls' => ['летом жарко до невозможности — зима/весна лучше', 'не пытайтесь увидеть всё за два дня'],
                'season' => [
                    11 => 'жара спадает — лучший сезон',
                    12 => 'удобно для каникул и прогулок',
                    1 => 'мягкая зима',
                    2 => 'ещё комфортно до потепления',
                    3 => 'ещё комфортно до летней жары',
                ],
                'events' => [
                    12 => ['новогодний салют в Дубае'],
                    1 => ['фестивали и городские события'],
                    2 => ['шопинг-сезон'],
                ],
                'visit' => [
                    [
                        'slug' => 'burj-khalifa',
                        'place' => 'Burj Khalifa',
                        'why' => 'главный небоскрёб Дубая',
                        'description' => 'Башня 828 м в Downtown Dubai. Смотровые площадки на 124/148 этажах; рядом Dubai Mall и фонтан. Лучше бронировать слот заранее.',
                    ],
                    [
                        'slug' => 'old-dubai',
                        'place' => 'старый Дубай',
                        'why' => 'рынки и район у Creek',
                        'description' => 'Район Dubai Creek: переправа абра, рынок специй и золота, музей в Аль-Фахиди. Контраст к небоскрёбам Downtown.',
                    ],
                    [
                        'slug' => 'desert-safari',
                        'place' => 'пустынное сафари',
                        'why' => 'заезд в пустыню на закате',
                        'description' => 'Вечерний выезд в пустыню: дюны на внедорожнике, иногда квадроциклы, ужин в лагере. Обычно 5–6 часов «под ключ».',
                    ],
                ],
            ],
            [
                'key' => 'turkey',
                'name' => 'Турция',
                'country' => 'Турция',
                'type' => 'country',
                'page' => '/turkey',
                'entry_guide' => '/poleznye-ssylki/turkey',
                'aliases' => ['турция', 'анталия', 'кемер', 'сиде', 'белек', 'аланья', 'turkey'],
                'about' => 'привычный all inclusive: короткий перелёт и большой выбор отелей',
                'suits' => ['семьям', 'если хотите простого и проверенного формата'],
                'pitfalls' => ['отель решает почти всё', 'в пик лета бывает очень жарко'],
                'season' => [
                    4 => 'открытие сезона, цены мягче лета',
                    5 => 'комфортное море для семей',
                    6 => 'высокий сезон',
                    9 => 'бархатный сезон: тёплое море',
                    10 => 'ещё купальный сезон, меньше жары',
                ],
                'events' => [
                    4 => ['открытие курортного сезона'],
                    10 => ['конец сезона'],
                ],
                'visit' => [
                    [
                        'slug' => 'old-antalya',
                        'place' => 'старый город Антальи',
                        'why' => 'исторический центр у моря',
                        'description' => 'Калеичи — старый порт Антальи: узкие улицы, гавань, смотровые площадки. Обычно 2–3 часа пешком.',
                    ],
                    [
                        'slug' => 'waterfalls-canyons',
                        'place' => 'водопады и каньоны',
                        'why' => 'природные экскурсии рядом',
                        'description' => 'Рядом с курортами: Дюден и Куршунлу, каньон Гёйнюк у Кемера. Полудневные выезды без дальних переездов.',
                    ],
                    [
                        'slug' => 'ancient-cities',
                        'place' => 'античные города',
                        'why' => 'развалины рядом с курортами',
                        'description' => 'Античные города региона: Перге, Аспендос, Фаселис, Мира. Амфитеатры и руины на полдня из Антальи/Кемера.',
                    ],
                ],
            ],
            [
                'key' => 'vietnam',
                'name' => 'Вьетнам',
                'country' => 'Вьетнам',
                'type' => 'country',
                'page' => '/vietnam',
                'entry_guide' => '/poleznye-ssylki/vietnam',
                'aliases' => ['вьетнам', 'нячанг', 'фукуок', 'дананг', 'vietnam'],
                'about' => 'море, еда и маршруты — от спокойного курорта до насыщенной поездки',
                'suits' => ['если любите вкусно поесть', 'пляж + лёгкие впечатления'],
                'pitfalls' => ['погода сильно зависит от региона', 'на Тет всё живое, но логистика сложнее'],
                'season' => [
                    11 => 'хорошее окно для южных курортов',
                    12 => 'популярный пляжный сезон',
                    1 => 'сухой сезон на юге',
                    2 => 'удачные даты на Фукуок и юг',
                    3 => 'тепло без новогоднего ажиотажа',
                ],
                'events' => [
                    1 => ['Тет — вьетнамский Новый год'],
                    2 => ['продолжение праздника Тет'],
                ],
                'visit' => [
                    [
                        'slug' => 'resort-beaches',
                        'place' => 'пляжи курорта',
                        'why' => 'основа пляжного отдыха',
                        'description' => 'Пляжная база курорта: Нячанг — город у залива, Фукуок — остров, Дананг — рядом с Хойаном. От выбора зависит море и вечера.',
                    ],
                    [
                        'slug' => 'islands-snorkel',
                        'place' => 'острова и снорклинг',
                        'why' => 'морская экскурсия на день',
                        'description' => 'Однодневные выезды: острова у Нячанга, север/юг Фукуока, морские точки у Дананга. Обычно снорклинг + обед на лодке.',
                    ],
                    [
                        'slug' => 'street-food',
                        'place' => 'стритфуд и рынки',
                        'why' => 'местная еда и атмосфера',
                        'description' => 'Рынки и уличная еда: фо, бань ми, морепродукты. Лучше пробовать в людных местах вечером, рядом с отелем или центром.',
                    ],
                ],
            ],
            [
                'key' => 'sri_lanka',
                'name' => 'Шри-Ланка',
                'country' => 'Шри-Ланка',
                'type' => 'country',
                'page' => '/sri-lanka',
                'entry_guide' => '/poleznye-ssylki/sri-lanka',
                'aliases' => ['шри ланка', 'шри-ланка', 'цейлон', 'sri lanka'],
                'about' => 'пляж, чайные плантации и природа в одной поездке',
                'suits' => ['если любите микс пляж + впечатления'],
                'pitfalls' => ['маршруты по острову лучше не уплотнять до безумия'],
                'season' => [
                    12 => 'сильный сезон юго-западного побережья',
                    1 => 'удобно для пляжа и сафари',
                    2 => 'ещё удачные даты до межсезонья',
                ],
                'events' => [
                    1 => ['высокий сезон на побережье'],
                ],
                'visit' => [
                    [
                        'slug' => 'tea-plantations',
                        'place' => 'чайные плантации',
                        'why' => 'холмы Нувара-Элии',
                        'description' => 'Чайные плантации холмов Нувара-Элии (~1900 м): прохладный климат, фабрики и дегустации. Обычно полдня или день в центре острова.',
                    ],
                    [
                        'slug' => 'sigiriya',
                        'place' => 'Сигирия',
                        'why' => 'скальная крепость',
                        'description' => 'Скала-крепость V века, объект ЮНЕСКО. Подъём ~1200 ступеней, лучше рано утром; на место и осмотр — полдня.',
                    ],
                    [
                        'slug' => 'safari',
                        'place' => 'сафари',
                        'why' => 'национальный парк с животными',
                        'description' => 'Чаще всего парки Яла или Удавалаве: слоны, птицы, иногда леопард. Выезд на джипе утром или вечером, 3–4 часа.',
                    ],
                ],
            ],
        ];
    }
}
