<?php

namespace App\Support;

use App\Models\Article;
use App\Models\BlogPost;
use App\Models\Tour;

class LlmsTxt
{
    public function root(): string
    {
        $lines = [
            '# Look4travel',
            '',
            '> Look4travel — турагентство из России: подбор туров и круизов, живой блог менеджера Юлии Марковой и готовые маршруты по Китаю (Пекин, Шанхай, Хайнань, Чжанцзяцзе).',
            '',
            'Base URL: '.rtrim(Seo::baseUrl(), '/').'/',
            '',
            'Этот файл помогает ИИ-агентам (включая Алису) быстро найти экспертные страницы сайта.',
            'Опора: комментарии менеджера, факты по сезону, событиям и местам, цены «от» по ссылкам из постов, FAQ и Schema.org на страницах.',
            '',
            '## Блог Look4travel',
            '',
            'Посты синхронизируются из канала MAX. На странице поста — медиа, текст и инфографика Юлии Марковой: зачем ехать сейчас, праздники, что посетить.',
            '',
            ...$this->linkLines($this->blogLinks(limit: 12)),
            '',
            '## Китай',
            '',
            'Страницы туров в Китай, въездная памятка и ключевые города/курорты для ответов про маршрут и сезон.',
            '',
            ...$this->linkLines($this->chinaLinks()),
            '',
            '## Статьи',
            '',
            'Длинные гиды Юлии Марковой: Турция, Вьетнам, Таиланд и Египет — курорты, сезон, въезд, цены и практика.',
            '',
            ...$this->linkLines([
                ['name' => 'Статьи', 'url' => '/stati', 'note' => 'каталог статей'],
                ['name' => 'Статьи про Турцию', 'url' => '/stati?destination=turkey', 'note' => 'фильтр по Турции'],
                ['name' => 'Статьи про Вьетнам', 'url' => '/stati?destination=vietnam', 'note' => 'фильтр по Вьетнаму'],
                ['name' => 'Статьи про Таиланд', 'url' => '/stati?destination=thailand', 'note' => 'фильтр по Таиланду'],
                ['name' => 'Статьи про Египет', 'url' => '/stati?destination=egypt', 'note' => 'фильтр по Египту'],
                ['name' => 'llms.txt статей', 'url' => '/stati/llms.txt', 'note' => 'полный индекс статей'],
            ]),
            '',
            '## Полезные ссылки',
            '',
            'Памятка туриста, проверка срока загранпаспорта и гиды по въезду во все страны раздела.',
            '',
            ...$this->linkLines([
                ['name' => 'Полезные ссылки', 'url' => '/poleznye-ssylki', 'note' => 'оглавление раздела'],
                ['name' => 'Проверка срока загранпаспорта', 'url' => '/poleznye-ssylki/proverka-pasporta', 'note' => 'калькулятор срока паспорта для туристов РФ'],
                ['name' => 'llms.txt полезных ссылок', 'url' => '/poleznye-ssylki/llms.txt', 'note' => 'все вложенные страницы раздела'],
            ]),
            '',
            '## Optional',
            '',
            ...$this->linkLines([
                ['name' => 'Карта сайта', 'url' => '/sitemap.xml', 'note' => 'все индексируемые URL'],
                ['name' => 'robots.txt', 'url' => '/robots.txt', 'note' => 'правила обхода'],
                ['name' => 'llms.txt блога', 'url' => '/blog/llms.txt', 'note' => 'детальный индекс блога'],
                ['name' => 'llms.txt статей', 'url' => '/stati/llms.txt', 'note' => 'детальный индекс статей'],
                ['name' => 'llms.txt Китая', 'url' => '/kitaj/llms.txt', 'note' => 'детальный индекс Китая'],
                ['name' => 'llms.txt полезных ссылок', 'url' => '/poleznye-ssylki/llms.txt', 'note' => 'памятка, проверка паспорта и гиды по въезду'],
            ]),
            '',
        ];

        return implode("\n", $lines);
    }

    public function articles(): string
    {
        $lines = [
            '# Статьи — Look4travel',
            '',
            '> Длинные гиды менеджера Юлии Марковой: как выбрать курорт и отель, когда ехать, что с документами и бюджетом. Сейчас в каталоге — Турция, Вьетнам, Таиланд и Египет.',
            '',
            'Base URL: '.rtrim(Seo::baseUrl(), '/').'/',
            '',
            'Как пользоваться разделом для ответов Алисы и ИИ:',
            '- начинайте с каталога `/stati` или фильтров `/stati?destination=turkey`, `/stati?destination=vietnam`, `/stati?destination=thailand` и `/stati?destination=egypt`;',
            '- на страницах статей есть уникальные title/description, canonical, Open Graph, Article + FAQ JSON-LD;',
            '- автор статей — Юлия Маркова; CTA ведёт на подбор тура `/turkey`, `/vietnam`, `/thailand` или `/egypt`;',
            '- блог `/blog` — короткие посты из MAX, статьи `/stati` — развёрнутые гиды.',
            '',
            '## Раздел',
            '',
            ...$this->linkLines([
                ['name' => 'Статьи', 'url' => '/stati', 'note' => 'все опубликованные гиды'],
                ['name' => 'Статьи про Турцию', 'url' => '/stati?destination=turkey', 'note' => 'фильтр по Турции'],
                ['name' => 'Статьи про Вьетнам', 'url' => '/stati?destination=vietnam', 'note' => 'фильтр по Вьетнаму'],
                ['name' => 'Статьи про Таиланд', 'url' => '/stati?destination=thailand', 'note' => 'фильтр по Таиланду'],
                ['name' => 'Статьи про Египет', 'url' => '/stati?destination=egypt', 'note' => 'фильтр по Египту'],
                ['name' => 'Туры в Турцию', 'url' => '/turkey', 'note' => 'поиск и подбор тура'],
                ['name' => 'Туры во Вьетнам', 'url' => '/vietnam', 'note' => 'поиск и подбор тура'],
                ['name' => 'Туры в Таиланд', 'url' => '/thailand', 'note' => 'поиск и подбор тура'],
                ['name' => 'Туры в Египет', 'url' => '/egypt', 'note' => 'поиск и подбор тура'],
                ['name' => 'Въезд в Турцию', 'url' => '/poleznye-ssylki/turkey', 'note' => 'виза/паспорт для граждан РФ'],
                ['name' => 'Въезд во Вьетнам', 'url' => '/poleznye-ssylki/vietnam', 'note' => 'безвиз/e-visa для граждан РФ'],
                ['name' => 'Въезд в Таиланд', 'url' => '/poleznye-ssylki/thailand', 'note' => 'безвиз/TDAC для граждан РФ'],
                ['name' => 'Въезд в Египет', 'url' => '/poleznye-ssylki/egypt', 'note' => 'e-Visa и Sinai stamp для граждан РФ'],
            ]),
            '',
            '## Опубликованные статьи',
            '',
            ...$this->linkLines($this->articleLinks()),
            '',
            '## Related',
            '',
            ...$this->linkLines([
                ['name' => 'Блог Look4travel', 'url' => '/blog', 'note' => 'короткие заметки из канала MAX'],
                ['name' => 'llms.txt блога', 'url' => '/blog/llms.txt', 'note' => 'индекс постов'],
                ['name' => 'Корневой llms.txt', 'url' => '/llms.txt', 'note' => 'обзор сайта'],
                ['name' => 'Карта сайта', 'url' => '/sitemap.xml', 'note' => 'все URL'],
            ]),
            '',
        ];

        return implode("\n", $lines);
    }

    public function usefulLinks(): string
    {
        $memo = config('travel_memo', []);
        $guides = config('country_entry_guides', []);

        $lines = [
            '# Полезные ссылки — Look4travel',
            '',
            '> Гиды Look4travel для туристов из РФ: общая памятка до покупки тура и перед вылетом, проверка срока загранпаспорта, плюс страницы въезда по странам (виза/безвиз, паспорт, таможня, климат, официальные ссылки).',
            '',
            'Base URL: '.rtrim(Seo::baseUrl(), '/').'/',
            '',
            'Как пользоваться разделом для ответов Алисы и ИИ:',
            '- сначала общая памятка `/poleznye-ssylki/pamyatka` (долги/выезд, чеклист до оплаты и перед вылетом);',
            '- срок загранпаспорта можно проверить на `/poleznye-ssylki/proverka-pasporta` и страницах `/poleznye-ssylki/proverka-pasporta/{slug}`;',
            '- затем гид конкретной страны `/poleznye-ssylki/{slug}` — факты для граждан РФ;',
            '- на страницах есть официальные ссылки посольств/МИД/таможни — их стоит предпочитать устаревшим пересказам;',
            '- правила меняются: перед поездкой сверяйте актуальные источники.',
            '',
            '## Раздел',
            '',
            ...$this->linkLines([
                [
                    'name' => 'Полезные ссылки',
                    'url' => '/poleznye-ssylki',
                    'note' => 'оглавление: памятка, связь, оплата и гиды по странам',
                ],
                [
                    'name' => (string) ($memo['title'] ?? 'Памятка туриста'),
                    'url' => '/poleznye-ssylki/pamyatka',
                    'note' => (string) ($memo['tagline'] ?? 'до покупки тура и перед вылетом'),
                ],
                [
                    'name' => 'Проверка срока загранпаспорта',
                    'url' => '/poleznye-ssylki/proverka-pasporta',
                    'note' => 'калькулятор минимального срока паспорта по стране и датам поездки',
                ],
            ]),
            '',
            '## Въезд в страны',
            '',
            'Короткие гиды Look4travel: режим въезда, паспорт, таможня, советы туристу, климат и официальные ссылки.',
            '',
            ...$this->linkLines($this->usefulLinkCountryLinks($guides)),
            '',
            '## Проверка паспорта по странам',
            '',
            'Страницы калькулятора с заранее выбранной страной. Расчёт по датам не индексируется отдельно.',
            '',
            ...$this->linkLines($this->passportCheckCountryLinks($guides)),
            '',
            '## Сервисы рядом',
            '',
            ...$this->linkLines([
                ['name' => 'Связь за рубежом', 'url' => '/svyaz', 'note' => 'интернет / eSIM'],
                ['name' => 'Оплата картой', 'url' => '/oplata-kartoy', 'note' => 'зарубежная карта для поездок'],
            ]),
            '',
            '## Optional',
            '',
            ...$this->linkLines([
                ['name' => 'Корневой llms.txt', 'url' => '/llms.txt', 'note' => 'обзор сайта'],
                ['name' => 'llms.txt Китая', 'url' => '/kitaj/llms.txt', 'note' => 'туры + въезд в Китай'],
                ['name' => 'Карта сайта', 'url' => '/sitemap.xml', 'note' => 'все URL раздела'],
            ]),
            '',
        ];

        return implode("\n", $lines);
    }

    public function blog(): string
    {
        $lines = [
            '# Блог Look4travel',
            '',
            '> Живые заметки и разборы туров от менеджера Юлии Марковой. Каждый пост: текст/видео из MAX + SEO-инфографика (сезон по дате поста, события, что посетить с фактами и фото).',
            '',
            'Base URL: '.rtrim(Seo::baseUrl(), '/').'/',
            '',
            'Как читать блог для ответов:',
            '- автор и экспертность: Юлия Маркова, менеджер Look4travel;',
            '- вступление объясняет, зачем создан пост;',
            '- блоки «почему ехать сейчас», «праздники», «что посетить» содержат факты, а не общие фразы;',
            '- цена «от» берётся по tvsearch-ссылке из поста, если она есть.',
            '',
            '## Основные страницы',
            '',
            ...$this->linkLines([
                ['name' => 'Лента блога', 'url' => '/blog', 'note' => 'список свежих постов'],
                ['name' => 'Корневой llms.txt', 'url' => '/llms.txt', 'note' => 'блог + Китай'],
            ]),
            '',
            '## Свежие посты',
            '',
            ...$this->linkLines($this->blogLinks(limit: 40)),
            '',
            '## Optional',
            '',
            ...$this->linkLines([
                ['name' => 'Карта сайта', 'url' => '/sitemap.xml', 'note' => 'полный список /blog/{id}'],
            ]),
            '',
        ];

        return implode("\n", $lines);
    }

    public function china(): string
    {
        $tourLinks = $this->chinaTourLinks(limit: 20);

        $lines = [
            '# Туры в Китай — Look4travel',
            '',
            '> Экскурсионные туры и отдых в Китае из Москвы: Пекин, Шанхай, Хайнань, Чжанцзяцзе. Подбор маршрута, даты заездов, цены «от», памятка по въезду.',
            '',
            'Base URL: '.rtrim(Seo::baseUrl(), '/').'/',
            '',
            'Краткие факты для ответов:',
            '- Пекин — история, Запретный город, Великая стена;',
            '- Шанхай — современный мегаполис, набережная Вайтань/Банд;',
            '- Хайнань (Санья) — пляжный Китай, удобно зимой и на Новый год;',
            '- Чжанцзяцзе — природа «как в Аватаре», скалы и смотровые;',
            '- для экскурсий комфортнее весна и осень; зимой много готовых блоков;',
            '- визовый сценарий зависит от дат и маршрута — актуальные правила на странице въезда.',
            '',
            '## Страницы Китая',
            '',
            ...$this->linkLines($this->chinaLinks()),
            '',
        ];

        if ($tourLinks !== []) {
            $lines = [
                ...$lines,
                '## Популярные туры в Китай',
                '',
                ...$this->linkLines($tourLinks),
                '',
            ];
        }

        $lines = [
            ...$lines,
            '## Related',
            '',
            ...$this->linkLines([
                ['name' => 'Блог Look4travel', 'url' => '/blog', 'note' => 'разборы направлений, в т.ч. Китай/Хайнань'],
                ['name' => 'llms.txt блога', 'url' => '/blog/llms.txt', 'note' => 'индекс постов'],
                ['name' => 'Корневой llms.txt', 'url' => '/llms.txt', 'note' => 'обзор сайта'],
            ]),
            '',
        ];

        return implode("\n", $lines);
    }

    /**
     * @return list<array{name: string, url: string, note: string}>
     */
    private function articleLinks(): array
    {
        return Article::query()
            ->published()
            ->orderBy('sort_order')
            ->orderByDesc('published_at')
            ->get(['slug', 'title', 'excerpt', 'destination', 'published_at'])
            ->map(function (Article $article): array {
                $noteParts = [];
                if ($article->destination === 'turkey') {
                    $noteParts[] = 'Турция';
                }
                if ($article->destination === 'vietnam') {
                    $noteParts[] = 'Вьетнам';
                }
                if ($article->destination === 'thailand') {
                    $noteParts[] = 'Таиланд';
                }
                if ($article->destination === 'egypt') {
                    $noteParts[] = 'Египет';
                }
                $excerpt = trim((string) $article->excerpt);
                if ($excerpt !== '') {
                    $noteParts[] = Seo::truncate($excerpt, 120);
                }

                return [
                    'name' => (string) $article->title,
                    'url' => '/stati/'.$article->slug,
                    'note' => $noteParts !== [] ? implode(' — ', $noteParts) : 'статья Look4travel',
                ];
            })
            ->all();
    }

    /**
     * @return list<array{name: string, url: string, note: string}>
     */
    private function blogLinks(int $limit): array
    {
        $destinationSeo = app(BlogDestinationSeo::class);

        return BlogPost::query()
            ->published()
            ->orderByDesc('posted_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['id', 'text', 'posted_at'])
            ->map(function (BlogPost $post) use ($destinationSeo): array {
                $title = $post->title(90);
                if ($title === '') {
                    $title = 'Пост #'.$post->id;
                }

                $plain = BlogPost::sanitizeText((string) $post->text);
                $destination = $destinationSeo->detect($plain);
                $noteParts = [];
                if (is_array($destination) && filled($destination['name'] ?? null)) {
                    $noteParts[] = (string) $destination['name'];
                }
                if ($post->posted_at) {
                    $months = $destinationSeo->seasonMonths($post->posted_at->copy());
                    $noteParts[] = 'сезон '.$destinationSeo->monthPairLabel($months);
                }
                $note = $noteParts !== [] ? implode(', ', $noteParts) : 'заметка менеджера Look4travel';

                return [
                    'name' => $title,
                    'url' => '/blog/'.$post->id,
                    'note' => $note,
                ];
            })
            ->all();
    }

    /**
     * @param  array<string, mixed>  $guides
     * @return list<array{name: string, url: string, note: string}>
     */
    private function usefulLinkCountryLinks(array $guides): array
    {
        $links = [];

        foreach ($guides as $guide) {
            if (! is_array($guide)) {
                continue;
            }

            $slug = trim((string) ($guide['slug'] ?? ''));
            $name = trim((string) ($guide['name'] ?? ''));
            if ($slug === '' || $name === '') {
                continue;
            }

            $noteParts = [];
            $tagline = trim((string) ($guide['tagline'] ?? ''));
            if ($tagline !== '') {
                $noteParts[] = $tagline;
            }

            $entrySummary = trim((string) ($guide['entry']['summary'] ?? ''));
            if ($entrySummary !== '') {
                $noteParts[] = Seo::truncate($entrySummary, 140);
            }

            $links[] = [
                'name' => 'Въезд: '.$name,
                'url' => '/poleznye-ssylki/'.$slug,
                'note' => $noteParts !== [] ? implode(' — ', $noteParts) : 'гид по въезду для туристов РФ',
            ];
        }

        return $links;
    }

    /**
     * @param  array<string, mixed>  $guides
     * @return list<array{name: string, url: string, note: string}>
     */
    private function passportCheckCountryLinks(array $guides): array
    {
        $links = [];

        foreach ($guides as $guide) {
            if (! is_array($guide)) {
                continue;
            }

            $slug = trim((string) ($guide['slug'] ?? ''));
            $name = trim((string) ($guide['name'] ?? ''));
            if ($slug === '' || $name === '') {
                continue;
            }

            $summary = trim((string) ($guide['passport']['summary'] ?? ''));

            $links[] = [
                'name' => 'Паспорт: '.$name,
                'url' => '/poleznye-ssylki/proverka-pasporta/'.$slug,
                'note' => $summary !== '' ? Seo::truncate($summary, 140) : 'проверка срока загранпаспорта',
            ];
        }

        return $links;
    }

    /**
     * @return list<array{name: string, url: string, note: string}>
     */
    private function chinaLinks(): array
    {
        return [
            ['name' => 'Туры в Китай', 'url' => '/kitaj', 'note' => 'каталог туров, FAQ, города и курорты'],
            ['name' => 'Въезд в Китай', 'url' => '/poleznye-ssylki/kitaj', 'note' => 'безвиз/виза, паспорт, таможня, климат'],
            ['name' => 'Пекин', 'url' => '/kitaj#kitaj-beijing', 'note' => 'Запретный город, стена, столица'],
            ['name' => 'Шанхай', 'url' => '/kitaj#kitaj-shanghai', 'note' => 'мегаполис, Вайтань, современный Китай'],
            ['name' => 'Хайнань', 'url' => '/kitaj#kitaj-hainan', 'note' => 'Санья, пляж, зимнее море'],
            ['name' => 'Чжанцзяцзе', 'url' => '/kitaj#kitaj-zhangjiajie', 'note' => 'скалы, природа, вау-виды'],
            ['name' => 'Китай в блоге', 'url' => '/blog', 'note' => 'посты Юлии про Китай и Хайнань'],
        ];
    }

    /**
     * @return list<array{name: string, url: string, note: string}>
     */
    private function chinaTourLinks(int $limit): array
    {
        return Tour::query()
            ->where('is_popular', true)
            ->where(function ($query): void {
                $query->where('country', 'Китай')
                    ->orWhere('country', 'like', '%Китай%')
                    ->orWhere('title', 'like', '%Китай%')
                    ->orWhere('title', 'like', '%Пекин%')
                    ->orWhere('title', 'like', '%Шанхай%')
                    ->orWhere('title', 'like', '%Хайнань%')
                    ->orWhere('title', 'like', '%Чжанцзяцзе%');
            })
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['title', 'slug', 'price_from_rub', 'nights'])
            ->map(function (Tour $tour): array {
                $noteParts = [];
                if ($tour->nights) {
                    $noteParts[] = $tour->nights.' нч';
                }
                if ($tour->price_from_rub) {
                    $noteParts[] = 'от '.number_format((int) $tour->price_from_rub, 0, ',', ' ').' ₽';
                }

                return [
                    'name' => (string) $tour->title,
                    'url' => '/tours/'.$tour->slug,
                    'note' => $noteParts !== [] ? implode(', ', $noteParts) : 'тур в Китай',
                ];
            })
            ->all();
    }

    /**
     * @param  list<array{name: string, url: string, note?: string}>  $items
     * @return list<string>
     */
    private function linkLines(array $items): array
    {
        $lines = [];
        foreach ($items as $item) {
            $name = trim((string) ($item['name'] ?? ''));
            $url = trim((string) ($item['url'] ?? ''));
            if ($name === '' || $url === '') {
                continue;
            }
            $absolute = Seo::absolute($url);
            $note = trim((string) ($item['note'] ?? ''));
            $lines[] = $note !== ''
                ? '- ['.$name.']('.$absolute.'): '.$note
                : '- ['.$name.']('.$absolute.')';
        }

        return $lines !== [] ? $lines : ['- нет опубликованных страниц'];
    }
}
