<?php

namespace App\Services\Tours;

use App\Models\Attraction;
use Illuminate\Support\Collection;

class AttractionMatcher
{
    /** @var list<string> */
    private const STOPWORDS = [
        'город', 'деревня', 'храм', 'парк', 'отель', 'музей', 'дворец', 'площадь',
        'улица', 'река', 'озеро', 'гора', 'горы', 'остров', 'мост', 'башня',
        'сад', 'сады', 'большой', 'малый', 'древний', 'новый', 'старый',
        'национальный', 'международный', 'китайский', 'императорский',
        'летний', 'зимний', 'старинный', 'исторический', 'городской',
        'финансовый', 'смотровая', 'площадка', 'прогулка', 'прогулки',
        'центр', 'история', 'культура', 'церемония', 'плантации', 'радости',
        'стеклянный', 'стеклянная', 'стеклянное', 'стеклянные', 'стеклянная',
    ];

    /** @var Collection<int, Attraction>|null */
    private ?Collection $catalog = null;

    /**
     * @return Collection<int, Attraction>
     */
    public function match(?string $text, ?string $country = null): Collection
    {
        $haystack = $this->normalize((string) $text);
        if ($haystack === '') {
            return collect();
        }

        $found = [];
        foreach ($this->catalog($country) as $attraction) {
            foreach ($this->needles($attraction) as $needle) {
                if ($this->contains($haystack, $needle['text'], $needle['flexible'])) {
                    $found[$attraction->id] = $attraction;
                    break;
                }
            }
        }

        return collect($found)->sortBy(fn (Attraction $attraction) => mb_strlen($attraction->name))->values();
    }

    /**
     * @param  Collection<int, Attraction>  $matches
     * @return Collection<int, Attraction>
     */
    public function forDay(Collection $matches, ?string $text): Collection
    {
        $haystack = $this->normalize((string) $text);
        if ($haystack === '') {
            return collect();
        }

        return $matches
            ->filter(fn (Attraction $attraction): bool => $this->fitsDay($attraction, $haystack))
            ->values();
    }

    public function flush(): void
    {
        $this->catalog = null;
    }

    private function fitsDay(Attraction $attraction, string $haystack): bool
    {
        if (blank($attraction->city) || $attraction->type === 'city') {
            return true;
        }

        if ($this->contains($haystack, $this->normalize((string) $attraction->city), true)) {
            return true;
        }

        $name = $this->normalize((string) $attraction->name);
        if ($this->wordMatch($haystack, $name)) {
            return true;
        }

        foreach ($this->words($name) as $word) {
            if ($this->isProperToken($word) && $this->contains($haystack, $word, false)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return Collection<int, Attraction>
     */
    private function catalog(?string $country): Collection
    {
        if ($this->catalog === null) {
            $all = Attraction::query()
                ->whereIn('type', ['sight', 'city'])
                ->get();

            $cityStems = [];
            foreach ($all as $attraction) {
                if ($attraction->type !== 'city') {
                    continue;
                }
                $stem = $this->cityStem((string) $attraction->name);
                if ($stem === '') {
                    continue;
                }
                $cityStems[$stem][] = $attraction;
            }
            $skipCityIds = [];
            foreach ($cityStems as $variants) {
                if (count($variants) < 2) {
                    continue;
                }
                usort($variants, fn (Attraction $a, Attraction $b): int => mb_strlen((string) $a->name) <=> mb_strlen((string) $b->name));
                // Keep the shortest nominative-like form, skip declined duplicates ("Шанхае").
                foreach (array_slice($variants, 1) as $duplicate) {
                    $skipCityIds[$duplicate->id] = true;
                }
            }

            $this->catalog = $all
                ->reject(fn (Attraction $attraction) => isset($skipCityIds[$attraction->id]))
                ->sortByDesc(fn (Attraction $attraction) => mb_strlen((string) $attraction->name))
                ->values();
        }

        if (blank($country)) {
            return $this->catalog;
        }

        $normalizedCountry = $this->normalize($country);

        return $this->catalog->filter(function (Attraction $attraction) use ($normalizedCountry): bool {
            if (blank($attraction->country)) {
                return true;
            }

            return $this->normalize((string) $attraction->country) === $normalizedCountry;
        })->values();
    }

    /**
     * @return list<array{text: string, flexible: bool}>
     */
    private function needles(Attraction $attraction): array
    {
        $needles = [];
        $name = trim((string) $attraction->name);
        $name = rtrim($name, " \t\n\r\0\x0B:.;,");

        if ($name !== '') {
            $needles[] = ['text' => $this->normalize($name), 'flexible' => true];
        }

        if (preg_match_all('/[«"„“”]([^»"„“”]+)[»"„“”]/u', (string) $attraction->name, $matches)) {
            foreach ($matches[1] as $alias) {
                $alias = $this->normalize($alias);
                if (mb_strlen($alias) >= 4) {
                    $needles[] = ['text' => $alias, 'flexible' => true];
                }
            }
        }

        $cityNorm = $this->normalize((string) $attraction->city);
        foreach ($this->words($this->normalize($name)) as $word) {
            if (! $this->isProperToken($word)) {
                continue;
            }
            if ($cityNorm !== '' && (str_contains($cityNorm, $word) || str_contains($word, $cityNorm))) {
                continue;
            }
            $needles[] = ['text' => $word, 'flexible' => false];
        }

        $unique = [];
        foreach ($needles as $needle) {
            if (mb_strlen($needle['text']) < 4) {
                continue;
            }
            $unique[$needle['text']] = $needle;
        }

        $needles = array_values($unique);
        usort($needles, fn (array $a, array $b): int => mb_strlen($b['text']) <=> mb_strlen($a['text']));

        return $needles;
    }

    private function contains(string $haystack, string $needle, bool $flexible): bool
    {
        if ($needle === '' || mb_strlen($needle) < 4) {
            return false;
        }

        if ($this->wordMatch($haystack, $needle)) {
            return true;
        }

        if (! $flexible) {
            // Light case endings only: юйюаню / сиху etc.
            if (mb_strlen($needle) < 6) {
                return false;
            }
            $stem = mb_substr($needle, 0, mb_strlen($needle) - 1);

            return $this->wordMatch($haystack, $stem, 2);
        }

        $needleWords = $this->words($needle);
        if ($needleWords === []) {
            return false;
        }

        if (count($needleWords) === 1) {
            $stem = $this->stem($needleWords[0]);
            if (mb_strlen($stem) < 5 || in_array($stem, self::STOPWORDS, true) || $this->isDescriptive($needleWords[0])) {
                return false;
            }

            return (bool) preg_match('/(?:^|[^\p{L}\p{N}])'.preg_quote($stem, '/').'\p{L}{0,5}(?:$|[^\p{L}\p{N}])/u', $haystack);
        }

        $parts = [];
        foreach ($needleWords as $word) {
            $stem = $this->stem($word);
            if (mb_strlen($stem) < 3) {
                return false;
            }
            $parts[] = preg_quote($stem, '/').'\p{L}{0,5}';
        }

        return (bool) preg_match('/'.implode('\s+', $parts).'/u', $haystack);
    }

    private function wordMatch(string $haystack, string $token, int $extra = 0): bool
    {
        if ($token === '') {
            return false;
        }

        $pattern = '/(?:^|[^\p{L}\p{N}])'.preg_quote($token, '/');
        $pattern .= $extra > 0 ? '\p{L}{0,'.$extra.'}' : '';
        $pattern .= '(?:$|[^\p{L}\p{N}])/u';

        return (bool) preg_match($pattern, $haystack);
    }

    private function isProperToken(string $word): bool
    {
        // Latin brands / place tokens: Unitree, Binjiang...
        if (preg_match('/[a-z0-9]/i', $word)) {
            return mb_strlen($word) >= 4;
        }

        if (mb_strlen($word) < 6) {
            return false;
        }
        if (in_array($this->stem($word), self::STOPWORDS, true) || in_array($word, self::STOPWORDS, true)) {
            return false;
        }
        if ($this->isDescriptive($word)) {
            return false;
        }

        // Only Chinese/foreign toponym-like transliterations as single-word aliases.
        return (bool) preg_match('/(чж|цз|юа|яй|ян|чжоу|шань|чжэнь|мэнь|дун|нань|бэй|хай|син|ган|ху$|юй|цинь|тай|нин|хуан|пу$|лу$|цзе$)/u', $word);
    }

    private function cityStem(string $name): string
    {
        $name = $this->normalize($name);
        if (mb_strlen($name) < 4) {
            return $name;
        }

        return mb_substr($name, 0, max(4, mb_strlen($name) - 1));
    }

    private function isDescriptive(string $word): bool
    {
        $word = $this->normalize($word);

        return (bool) preg_match('/(ский|цкий|ный|ная|ное|ные|овый|овая|ический|янный|янная|янное|янные)$/u', $word);
    }

    /**
     * @return list<string>
     */
    private function words(string $text): array
    {
        preg_match_all('/\p{L}[\p{L}\p{N}-]{2,}/u', $text, $matches);

        return array_values(array_filter(
            $matches[0] ?? [],
            fn (string $word) => ! in_array($this->stem($word), self::STOPWORDS, true) || mb_strlen($word) >= 8,
        ));
    }

    private function stem(string $word): string
    {
        $word = $this->normalize($word);
        $len = mb_strlen($word);
        if ($len <= 4) {
            return $word;
        }

        $cut = $len >= 8 ? 3 : 2;
        $stem = mb_substr($word, 0, $len - $cut);

        return mb_strlen($stem) >= 3 ? $stem : $word;
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower($value);
        $value = str_replace('ё', 'е', $value);
        $value = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value) ?? $value;

        return trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
    }
}
