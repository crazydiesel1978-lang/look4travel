<?php

namespace App\Services\Tours;

use App\Models\Attraction;
use App\Models\Tour;
use App\Models\TourProgramVariant;
use App\Support\ApplyPendingMigrations;
use App\Support\ImportedText;
use Illuminate\Support\Facades\DB;

class TourImporter
{
    public function __construct(
        private TourPageFetcher $fetcher,
        private ChinaTravelParser $chinaTravel,
        private RExpressParser $rExpress,
        private ItmGroupParser $itmGroup,
        private PaksParser $paks,
        private PhotoStore $photos,
        private AttractionMatcher $attractions,
        private ApplyPendingMigrations $migrations,
    ) {}

    public function import(string $url, ?Tour $tour = null): Tour
    {
        set_time_limit(300);
        $this->migrations->handle();

        $url = $this->fetcher->guard($url);
        $parser = $this->parserFor($url);
        $html = $this->fetcher->get($url);
        $parsed = $parser->parse($html, $url);
        $parsed['variants'] ??= [];
        $parsed = $this->ensureRExpressFromPrice($parser, $parsed, $url);
        $this->attractions->flush();

        if ($tour) {
            $duplicate = Tour::query()->where('source_url', $url)->whereKeyNot($tour->getKey())->exists();
            if ($duplicate) {
                throw new TourParseException('Тур с такой ссылкой уже есть.');
            }
        } else {
            $tour = Tour::query()->firstOrNew(['source_url' => $url]);
        }

        $dayBuckets = $this->dayBuckets($parsed);
        $sightUrls = [];
        foreach ($dayBuckets as $day) {
            foreach ($day['sights'] as $sight) {
                $sightUrls[$sight['url']] = $sight;
            }
        }

        $known = Attraction::query()
            ->whereIn('source_url', array_keys($sightUrls))
            ->get()
            ->keyBy('source_url');

        $missing = [];
        foreach ($sightUrls as $sightUrl => $sight) {
            $existing = $known->get($sightUrl);
            if (! $existing || blank($existing->description) || ! $existing->photos_checked_at) {
                $missing[] = $sightUrl;
            }
        }

        $descriptions = [];
        $photoUrls = [];
        foreach ($missing as $sightUrl) {
            try {
                $html = $this->fetcher->get($sightUrl);
                $descriptions[$sightUrl] = $parser->parsePlace($html, $sightUrl);
                $photoUrls[$sightUrl] = $descriptions[$sightUrl]['photos'];
            } catch (TourParseException) {
                continue;
            }
            unset($html);
        }

        foreach ($this->photos->storeMany($photoUrls) as $sightUrl => $paths) {
            $descriptions[$sightUrl]['stored_photos'] = $paths;
        }

        $galleryPaths = $this->photos->storeList($parsed['photos'] ?? []);
        $dayPhotoMap = [];
        foreach ($dayBuckets as $index => $day) {
            $dayUrls = $day['photos'] ?? [];
            if ($dayUrls === []) {
                continue;
            }
            $stored = $this->photos->storeList($dayUrls);
            if ($stored !== []) {
                $dayPhotoMap[$index] = $stored[0];
            }
        }

        return DB::transaction(function () use ($tour, $url, $parsed, $descriptions, $galleryPaths, $dayPhotoMap, $dayBuckets) {
            $tour->fill([
                'source_url' => $url,
                'title' => ImportedText::line($parsed['title']) ?? $parsed['title'],
                'country' => ImportedText::line($parsed['country'] ?? null),
                'route' => ImportedText::line($parsed['route'] ?? null),
                'flight' => ImportedText::line($parsed['flight'] ?? null),
                'visa' => ImportedText::line($parsed['visa'] ?? null),
                'nights' => $parsed['nights'],
                'included' => ImportedText::block($parsed['included'] ?? null),
                'excluded' => ImportedText::block($parsed['excluded'] ?? null),
                'hotels' => ImportedText::block($parsed['hotels'] ?? null),
                'notes' => ImportedText::block($parsed['notes'] ?? null),
                'parsed_at' => now(),
            ]);
            $tour->save();

            if (blank($tour->slug)) {
                $tour->slug = Tour::uniqueSlug($tour->title, $tour->getKey());
                $tour->save();
            }

            $images = $tour->days()->whereNotNull('image_path')->pluck('image_path', 'sort');
            $dayIds = $tour->days()->pluck('id');
            if ($dayIds->isNotEmpty()) {
                DB::table('tour_day_attraction')->whereIn('tour_day_id', $dayIds)->delete();
                DB::table('tour_day_links')->whereIn('tour_day_id', $dayIds)->delete();
            }
            $tour->days()->delete();
            $tour->prices()->delete();
            $tour->programVariants()->delete();

            $variantModels = [];
            foreach ($parsed['variants'] as $index => $variant) {
                $variantModels[$index] = $tour->programVariants()->create([
                    'sort' => $index + 1,
                    'title' => $variant['title'],
                    'days_count' => $variant['days_count'],
                    'nights' => $variant['nights'],
                    'weekday' => $variant['weekday'],
                    'weekday_label' => $variant['weekday_label'],
                ]);
            }

            $galleryIndex = 0;
            $globalSort = 0;
            if ($variantModels !== []) {
                foreach ($parsed['variants'] as $variantIndex => $variant) {
                    /** @var TourProgramVariant $variantModel */
                    $variantModel = $variantModels[$variantIndex];
                    foreach ($variant['days'] as $dayIndex => $day) {
                        $globalSort++;
                        $this->storeDay(
                            tour: $tour,
                            day: $day,
                            sort: $globalSort,
                            imagePath: $images[$globalSort]
                                ?? ($dayPhotoMap[$this->flatIndexForVariantDay($parsed['variants'], $variantIndex, $dayIndex)]
                                    ?? null),
                            galleryPaths: $galleryPaths,
                            galleryIndex: $galleryIndex,
                            descriptions: $descriptions,
                            country: $parsed['country'] ?? null,
                            variantId: $variantModel->id,
                        );
                    }
                }
            } else {
                foreach ($dayBuckets as $index => $day) {
                    $globalSort++;
                    $this->storeDay(
                        tour: $tour,
                        day: $day,
                        sort: $globalSort,
                        imagePath: $images[$globalSort] ?? ($dayPhotoMap[$index] ?? null),
                        galleryPaths: $galleryPaths,
                        galleryIndex: $galleryIndex,
                        descriptions: $descriptions,
                        country: $parsed['country'] ?? null,
                        variantId: null,
                    );
                }
            }

            $variantsByWeekday = collect($variantModels)->filter(fn (TourProgramVariant $variant) => $variant->weekday !== null)
                ->keyBy('weekday');

            foreach ($parsed['prices'] as $index => $price) {
                $weekday = $price['weekday'] ?? null;
                unset($price['weekday']);

                $variantId = null;
                if ($weekday !== null && $variantsByWeekday->has($weekday)) {
                    $variantId = $variantsByWeekday->get($weekday)->id;
                }

                $tour->prices()->create([
                    'sort' => $index + 1,
                    'tour_program_variant_id' => $variantId,
                    ...$price,
                ]);
            }

            return $tour->refresh();
        });
    }

    /**
     * @param  array{days?: list<mixed>, variants?: list<array{days: list<mixed>}>}  $parsed
     * @return list<array{day_label: string, cities: ?string, body: ?string, sights: list<array{name: string, url: string, type: string, city: ?string, country: ?string}>, links: list<array{label: string, url: string}>, photos?: list<string>}>
     */
    private function dayBuckets(array $parsed): array
    {
        if (! empty($parsed['variants'])) {
            $days = [];
            foreach ($parsed['variants'] as $variant) {
                foreach ($variant['days'] as $day) {
                    $days[] = $day;
                }
            }

            return $days;
        }

        return $parsed['days'] ?? [];
    }

    /**
     * @param  list<array{days: list<mixed>}>  $variants
     */
    private function flatIndexForVariantDay(array $variants, int $variantIndex, int $dayIndex): int
    {
        $offset = 0;
        for ($i = 0; $i < $variantIndex; $i++) {
            $offset += count($variants[$i]['days']);
        }

        return $offset + $dayIndex;
    }

    /**
     * @param  array{day_label: string, cities: ?string, body: ?string, sights: list<array{name: string, url: string, type: string, city: ?string, country: ?string}>, links: list<array{label: string, url: string}>}  $day
     * @param  array<string, array{name: string, city: ?string, country: ?string, description: ?string, stored_photos?: list<string>}>  $descriptions
     * @param  list<string>  $galleryPaths
     */
    private function storeDay(
        Tour $tour,
        array $day,
        int $sort,
        ?string $imagePath,
        array $galleryPaths,
        int &$galleryIndex,
        array $descriptions,
        ?string $country,
        ?int $variantId,
    ): void {
        if ($imagePath === null && $galleryPaths !== []) {
            $imagePath = $galleryPaths[$galleryIndex % count($galleryPaths)];
            $galleryIndex++;
        }

        $tourDay = $tour->days()->create([
            'tour_program_variant_id' => $variantId,
            'sort' => $sort,
            'day_label' => ImportedText::line($day['day_label']) ?? $day['day_label'],
            'cities' => ImportedText::line($day['cities'] ?? null),
            'summary' => ImportedText::line($day['summary'] ?? null),
            'body' => ImportedText::block($day['body'] ?? null),
            'image_path' => $imagePath,
        ]);

        $ids = [];
        foreach ($day['sights'] as $sight) {
            $ids[$sight['url']] = $this->rememberAttraction($sight, $descriptions[$sight['url']] ?? null)->getKey();
        }

        $haystack = trim(implode("\n", array_filter([
            $day['cities'] ?? null,
            $day['summary'] ?? null,
            $day['body'] ?? null,
        ], fn ($value) => filled($value))));

        $matched = $this->attractions->forDay(
            $this->attractions->match($haystack, $country),
            $haystack,
        );
        foreach ($matched as $attraction) {
            $ids['catalog:'.$attraction->id] = $attraction->getKey();
        }

        if ($ids !== []) {
            $tourDay->attractions()->sync(array_values(array_unique($ids)));
        }
        foreach ($day['links'] ?? [] as $position => $link) {
            if (isset($ids[$link['url']])) {
                $tourDay->links()->create([
                    'attraction_id' => $ids[$link['url']],
                    'label' => $link['label'],
                    'sort' => $position + 1,
                ]);
            }
        }
    }

    /**
     * @param  array{name: string, url: string, city: ?string, country: ?string}  $sight
     * @param  array{name: string, city: ?string, country: ?string, description: ?string}|null  $parsed
     */
    private function rememberAttraction(array $sight, ?array $parsed): Attraction
    {
        $attraction = Attraction::query()->firstOrNew(['source_url' => $sight['url']]);
        if (! $attraction->exists) {
            $attraction->name = ImportedText::line($parsed['name'] ?? null) ?? ImportedText::line($sight['name']) ?? $sight['name'];
            $attraction->city = ImportedText::line($parsed['city'] ?? $sight['city'] ?? null);
            $attraction->country = ImportedText::line($parsed['country'] ?? $sight['country'] ?? null);
            $attraction->slug = Attraction::uniqueSlug($attraction->name);
        }

        if (! $attraction->exists || ($attraction->type ?? 'sight') === 'sight') {
            $attraction->type = $sight['type'] ?? 'sight';
        }

        if (blank($attraction->description) && filled($parsed['description'] ?? null)) {
            $attraction->description = ImportedText::block($parsed['description']);
        }
        if ($parsed !== null && empty($attraction->photos)) {
            $attraction->photos = $parsed['stored_photos'] ?? [];
            $attraction->photos_checked_at = now();
        }
        if (blank($attraction->city)) {
            $attraction->city = ImportedText::line($parsed['city'] ?? $sight['city'] ?? null);
        }
        if (blank($attraction->country)) {
            $attraction->country = ImportedText::line($parsed['country'] ?? $sight['country'] ?? null);
        }
        if (blank($attraction->name)) {
            $attraction->name = ImportedText::line($sight['name']) ?? $sight['name'];
        }

        $attraction->save();

        return $attraction;
    }

    /**
     * @param  array<string, mixed>  $parsed
     * @return array<string, mixed>
     */
    private function ensureRExpressFromPrice(ChinaTravelParser|RExpressParser|ItmGroupParser|PaksParser $parser, array $parsed, string $url): array
    {
        if (! $parser instanceof RExpressParser) {
            return $parsed;
        }

        $hasRub = false;
        foreach ($parsed['prices'] ?? [] as $price) {
            if (! empty($price['price_dbl_rub'])) {
                $hasRub = true;
                break;
            }
        }

        if ($hasRub) {
            return $parsed;
        }

        $listingUrl = $parser->listingUrlForTour($url);
        if ($listingUrl === null) {
            return $parsed;
        }

        try {
            $listingHtml = $this->fetcher->get($listingUrl);
        } catch (TourParseException) {
            return $parsed;
        }

        $fromPrice = $parser->fromPriceRubInListing($listingHtml, $url);
        if ($fromPrice === null) {
            return $parsed;
        }

        $prices = $parsed['prices'] ?? [];
        if ($prices === []) {
            $parsed['prices'] = [[
                'hotel_name' => null,
                'stars' => null,
                'depart_on' => null,
                'room' => null,
                'nights' => $parsed['nights'] ?? null,
                'weekday' => null,
                'price_dbl_usd' => null,
                'price_dbl_rub' => $fromPrice,
                'price_sngl_usd' => null,
                'price_sngl_rub' => null,
                'price_trpl_usd' => null,
                'price_trpl_rub' => null,
            ]];

            return $parsed;
        }

        foreach ($prices as &$price) {
            $price['price_dbl_rub'] = $fromPrice;
        }
        unset($price);
        $parsed['prices'] = $prices;

        return $parsed;
    }

    private function parserFor(string $url): ChinaTravelParser|RExpressParser|ItmGroupParser|PaksParser
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $host = preg_replace('/^www\./', '', $host) ?? $host;

        return match (true) {
            str_ends_with($host, 'r-express.ru') => $this->rExpress,
            str_ends_with($host, 'chinatravel.ru') => $this->chinaTravel,
            str_ends_with($host, 'itmgroup.ru') => $this->itmGroup,
            str_ends_with($host, 'paks.ru') => $this->paks,
            default => throw new TourParseException(
                'Пока разбираются ссылки China Travel, Русский Экспресс (r-express.ru), ITM Group (itmgroup.ru) и PAKS (paks.ru).',
            ),
        };
    }
}
