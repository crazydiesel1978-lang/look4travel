<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable([
    'slug',
    'title',
    'excerpt',
    'body',
    'cover',
    'destination',
    'published_at',
    'is_published',
    'sort_order',
])]
class Article extends Model
{
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeForDestination(Builder $query, string $destination): Builder
    {
        return $query->where('destination', $destination);
    }

    public function htmlBody(): string
    {
        $html = Str::markdown((string) $this->body, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        // Prefer local /storage media from MAX channel; block remote hotlinks.
        $html = preg_replace_callback(
            '/<img\s+([^>]*?)src="([^"]+)"([^>]*)>/i',
            static function (array $m): string {
                $src = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (! str_starts_with($src, '/storage/') && ! str_starts_with($src, '/images/')) {
                    return '';
                }

                return '<img '.$m[1].'src="'.e($src).'"'.$m[3].' loading="lazy">';
            },
            $html,
        ) ?? $html;

        return $html;
    }

    public function readingMinutes(): int
    {
        $chars = mb_strlen(strip_tags(Str::markdown((string) $this->body)));
        $wordsApprox = max(1, (int) round($chars / 6));

        return max(1, (int) ceil($wordsApprox / 180));
    }

    public function seoDescription(): string
    {
        return $this->seoPageDescription();
    }

    public function seoPageTitle(): string
    {
        $title = trim((string) $this->title);
        if ($title === '') {
            $title = 'Статья Look4travel';
        }

        if (! str_contains(mb_strtolower($title), 'look4travel')) {
            $title .= ' — Look4travel';
        }

        return Str::limit($title, 70, '');
    }

    public function seoPageDescription(): string
    {
        $excerpt = trim((string) $this->excerpt);
        if ($excerpt !== '') {
            return Str::limit($excerpt, 160, '');
        }

        $plain = trim(preg_replace('/\s+/u', ' ', strip_tags($this->htmlBody())) ?? '');

        return Str::limit($plain, 160, '');
    }

    public function seoImage(): string
    {
        $cover = trim((string) $this->cover);

        if ($cover !== '') {
            return $cover;
        }

        return match ($this->destination) {
            'vietnam' => '/images/destinations/vietnam.jpg',
            'turkey' => '/images/destinations/turkey.jpg',
            'thailand' => '/images/destinations/thailand.jpg',
            'egypt' => '/images/destinations/egypt.jpg',
            default => '/images/destinations/turkey.jpg',
        };
    }

    /**
     * @return list<string>
     */
    public function seoKeywords(): array
    {
        $tags = ['Look4travel', 'Юлия Маркова'];

        if ($this->destination === 'turkey') {
            $tags = array_merge($tags, ['Турция', 'Анталья', 'туры в Турцию']);
        }

        if ($this->destination === 'vietnam') {
            $tags = array_merge($tags, ['Вьетнам', 'туры во Вьетнам', 'Нячанг']);
        }

        if ($this->destination === 'thailand') {
            $tags = array_merge($tags, ['Таиланд', 'туры в Таиланд', 'Пхукет', 'Паттайя']);
        }

        if ($this->destination === 'egypt') {
            $tags = array_merge($tags, ['Египет', 'туры в Египет', 'Хургада', 'Шарм-эль-Шейх']);
        }

        $slugTags = match ($this->slug) {
            'turkey-kurorty-vybor' => ['курорты Турции', 'Кемер', 'Белек', 'Сиде', 'Аланья'],
            'turkey-sezon-po-mesyacam' => ['сезон в Турции', 'бархатный сезон', 'когда ехать'],
            'turkey-viza-vezd' => ['виза в Турцию', 'въезд в Турцию', 'паспорт'],
            'turkey-all-inclusive' => ['all inclusive', 'UAI', 'отели Турции'],
            'turkey-s-detmi' => ['Турция с детьми', 'семейный отдых'],
            'turkey-antalya' => ['Анталья', 'Калеичи', 'Лара', 'Коньяалты'],
            'turkey-kemer' => ['Кемер', 'галька', 'горы'],
            'turkey-belek' => ['Белек', 'песчаный пляж', 'семейные отели'],
            'turkey-side-alanya' => ['Сиде', 'Аланья'],
            'turkey-ekskursii' => ['экскурсии в Турции', 'Дюден', 'каньоны'],
            'turkey-ceny-byudzhet' => ['цены на Турцию', 'бюджет тура'],
            'turkey-prakticheskie-sovety' => ['советы по Турции', 'трансфер', 'связь'],
            'vietnam-kurorty-vybor' => ['курорты Вьетнама', 'Нячанг', 'Фукуок', 'Дананг', 'Муйне'],
            'vietnam-sezon-po-mesyacam' => ['сезон во Вьетнаме', 'когда ехать во Вьетнам'],
            'vietnam-viza-vezd' => ['виза во Вьетнам', 'безвиз Вьетнам', 'e-visa'],
            'vietnam-nhatrang' => ['Нячанг', 'отели Нячанга'],
            'vietnam-phuquoc' => ['Фукуок', 'остров Фукуок'],
            'vietnam-danang-hoian' => ['Дананг', 'Хойан'],
            'vietnam-muine' => ['Муйне', 'Фантьет'],
            'vietnam-s-detmi' => ['Вьетнам с детьми', 'семейный отдых'],
            'vietnam-eda' => ['еда во Вьетнаме', 'фо', 'стритфуд'],
            'vietnam-ekskursii' => ['экскурсии во Вьетнаме'],
            'vietnam-ceny-byudzhet' => ['цены на Вьетнам', 'бюджет тура'],
            'vietnam-prakticheskie-sovety' => ['советы по Вьетнаму', 'связь', 'деньги'],
            'thailand-kurorty-vybor' => ['курорты Таиланда', 'Пхукет', 'Паттайя', 'Самуи', 'Краби'],
            'thailand-sezon-po-mesyacam' => ['сезон в Таиланде', 'когда ехать в Таиланд'],
            'thailand-viza-vezd' => ['виза в Таиланд', 'безвиз Таиланд', 'TDAC'],
            'thailand-pattaya' => ['Паттайя', 'отели Паттайи'],
            'thailand-phuket' => ['Пхукет', 'пляжи Пхукета'],
            'thailand-samui' => ['Самуи', 'остров Самуи'],
            'thailand-krabi' => ['Краби', 'Рейли', 'Ао Нанг'],
            'thailand-s-detmi' => ['Таиланд с детьми', 'семейный отдых'],
            'thailand-eda' => ['еда в Таиланде', 'том ям', 'стритфуд'],
            'thailand-ekskursii' => ['экскурсии в Таиланде'],
            'thailand-ceny-byudzhet' => ['цены на Таиланд', 'бюджет тура'],
            'thailand-prakticheskie-sovety' => ['советы по Таиланду', 'связь', 'деньги'],
            'egypt-kurorty-vybor' => ['курорты Египта', 'Хургада', 'Шарм-эль-Шейх', 'Марса-Алам', 'Эль-Гуна'],
            'egypt-sezon-po-mesyacam' => ['сезон в Египте', 'когда ехать в Египет'],
            'egypt-viza-vezd' => ['виза в Египет', 'e-Visa Египет', 'Sinai stamp'],
            'egypt-hurghada' => ['Хургада', 'отели Хургады'],
            'egypt-sharm' => ['Шарм-эль-Шейх', 'Наама-Бей'],
            'egypt-marsa-alam' => ['Марса-Алам', 'риф Марса-Алам'],
            'egypt-el-gouna' => ['Эль-Гуна', 'лагуны Эль-Гуны'],
            'egypt-s-detmi' => ['Египет с детьми', 'семейный отдых'],
            'egypt-eda' => ['еда в Египте', 'египетская кухня'],
            'egypt-ekskursii' => ['экскурсии в Египте', 'пирамиды', 'Луксор'],
            'egypt-ceny-byudzhet' => ['цены на Египет', 'бюджет тура'],
            'egypt-prakticheskie-sovety' => ['советы по Египту', 'связь', 'деньги'],
            default => [],
        };

        return array_values(array_unique([...$tags, ...$slugTags]));
    }

    /**
     * FAQ from question-like H2/H3 headings + first paragraph after each.
     *
     * @return list<array{question: string, answer: string}>
     */
    public function faqItems(int $limit = 6): array
    {
        $body = (string) $this->body;
        if ($body === '') {
            return [];
        }

        if (! preg_match_all('/^#{2,3}\s+(.+?)\s*$/mu', $body, $matches, PREG_OFFSET_CAPTURE)) {
            return [];
        }

        $faqs = [];
        $count = count($matches[0]);

        for ($i = 0; $i < $count; $i++) {
            $heading = trim((string) $matches[1][$i][0]);
            if ($heading === '' || ! $this->headingLooksLikeQuestion($heading)) {
                continue;
            }

            $start = $matches[0][$i][1] + strlen($matches[0][$i][0]);
            $end = $i + 1 < $count ? $matches[0][$i + 1][1] : strlen($body);
            $chunk = trim(substr($body, $start, $end - $start));
            $chunk = preg_replace('/^#{1,6}\s+.*$/mu', '', $chunk) ?? $chunk;
            $chunk = preg_replace('/!\[[^\]]*\]\([^)]+\)/', '', $chunk) ?? $chunk;
            $chunk = preg_replace('/\[([^\]]+)\]\([^)]+\)/', '$1', $chunk) ?? $chunk;
            $chunk = preg_replace('/[*_`>#\-]+/u', ' ', $chunk) ?? $chunk;
            $chunk = trim(preg_replace('/\s+/u', ' ', $chunk) ?? '');

            if ($chunk === '') {
                continue;
            }

            $faqs[] = [
                'question' => rtrim($heading, '?').'?',
                'answer' => Str::limit($chunk, 320, ''),
            ];

            if (count($faqs) >= $limit) {
                break;
            }
        }

        return $faqs;
    }

    private function headingLooksLikeQuestion(string $heading): bool
    {
        if (str_contains($heading, '?')) {
            return true;
        }

        return (bool) preg_match(
            '/^(как|когда|кому|что|зачем|нужна|нужен|нужно|стоит|можно|почему|чем|где|сколько)\b/iu',
            $heading,
        );
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
