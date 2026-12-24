<?php

namespace App\Models;

use App\Support\TourCopy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

#[Fillable([
    'source_url',
    'title',
    'slug',
    'country',
    'route',
    'flight',
    'visa',
    'nights',
    'price_from_rub',
    'price_from_usd',
    'included',
    'excluded',
    'hotels',
    'notes',
    'is_popular',
    'show_in_banner',
    'cover_path',
    'cover_photos',
    'parsed_at',
])]
class Tour extends Model
{
    protected function casts(): array
    {
        return [
            'nights' => 'integer',
            'price_from_rub' => 'integer',
            'price_from_usd' => 'integer',
            'is_popular' => 'boolean',
            'show_in_banner' => 'boolean',
            'cover_photos' => 'array',
            'parsed_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function sourceHost(): ?string
    {
        $host = parse_url((string) $this->source_url, PHP_URL_HOST);
        if (! is_string($host) || $host === '') {
            return null;
        }

        return preg_replace('/^www\./i', '', strtolower($host)) ?: null;
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'tour';
        $slug = $base;
        $n = 2;

        while (static::query()
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->where('slug', $slug)
            ->exists()) {
            $slug = $base.'-'.$n;
            $n++;
        }

        return $slug;
    }

    public function fromPriceLabel(): ?string
    {
        $offer = $this->lowestOffer();
        if ($offer === null) {
            return null;
        }

        return 'от '.self::formatMoney($offer['amount'], $offer['currency']);
    }

    /**
     * Short unique text for tour page / meta: route, nights, price and nearest date.
     */
    public function marketingSummary(): string
    {
        $chunks = [];

        if (filled($this->country)) {
            $chunks[] = 'Тур в '.$this->country.' от Look4travel.';
        } else {
            $chunks[] = 'Тур от Look4travel.';
        }

        if (filled($this->route)) {
            $chunks[] = 'Маршрут: '.TourCopy::route($this->route).'.';
        }

        if ($this->nights) {
            $chunks[] = $this->nights.' ночей в программе.';
        }

        $offer = $this->lowestOffer();
        if ($offer !== null) {
            $chunks[] = 'Цена '.$this->fromPriceLabel().'.';
        }

        $next = $this->nextDeparture();
        if ($next !== null) {
            $chunks[] = 'Ближайший заезд '.$next->format('d.m.Y').'.';
        }

        $chunks[] = 'Подберём даты и оформим заявку под ваш бюджет.';

        return trim(preg_replace('/\s+/u', ' ', implode(' ', $chunks)) ?? '');
    }

    /**
     * @return array{amount: int, currency: string}|null
     */
    public function lowestOffer(): ?array
    {
        $rub = $this->lowestPrice('rub');
        if ($rub) {
            return ['amount' => $rub, 'currency' => 'RUB'];
        }

        $usd = $this->lowestPrice('usd');
        if ($usd) {
            return ['amount' => $usd, 'currency' => 'USD'];
        }

        return null;
    }

    public function pricedIn(): string
    {
        if ($this->price_from_usd) {
            return 'USD';
        }

        $inDollars = $this->prices->contains(
            fn (TourPrice $price): bool => $price->price_dbl_usd || $price->price_sngl_usd || $price->price_trpl_usd
        );

        return $inDollars ? 'USD' : 'RUB';
    }

    /** China Travel-style date/hotel price matrix. R-Express / ITM are "from" only. */
    public function showsPriceDirectory(): bool
    {
        $host = strtolower((string) parse_url((string) $this->source_url, PHP_URL_HOST));

        return ! str_ends_with($host, 'r-express.ru')
            && ! str_ends_with($host, 'itmgroup.ru')
            && ! str_ends_with($host, 'paks.ru');
    }

    public function offer(string $currency): ?string
    {
        $amount = $this->lowestPrice($currency === 'USD' ? 'usd' : 'rub');
        if (! $amount) {
            return null;
        }

        return 'от '.self::formatMoney($amount, $currency);
    }

    public static function formatMoney(float|int|string|null $amount, string $currency): string
    {
        if (! $amount) {
            return '—';
        }

        $formatted = number_format((float) $amount, 0, ',', ' ');

        return $currency === 'USD' ? $formatted.' $' : $formatted.' ₽';
    }

    public function coverUrl(): ?string
    {
        return $this->coverCandidates()[0] ?? null;
    }

    /**
     * @return list<string>
     */
    public function coverPhotoUrls(): array
    {
        $urls = [];

        foreach ($this->cover_photos ?? [] as $path) {
            $url = $this->storageUrl($path);
            if ($url !== null) {
                $urls[] = $url;
            }
        }

        return $urls;
    }

    public function selectedCoverUrl(): ?string
    {
        return $this->normalizeCoverUrl($this->cover_path);
    }

    /**
     * Варианты обложки для выбора в админке: свои фото, дни, достопримечательности.
     *
     * @return array<string, string> url => label
     */
    public function adminCoverOptions(): array
    {
        $options = [];

        foreach ($this->coverPhotoUrls() as $index => $url) {
            $options[$url] = 'Своё фото '.($index + 1);
        }

        $days = $this->relationLoaded('days') ? $this->days : $this->days()->with('attractions')->get();

        foreach ($days as $day) {
            if (str_contains(mb_strtolower((string) $day->cities), 'вылет')) {
                continue;
            }

            if (filled($day->image_path) && ($url = $day->imageUrl())) {
                $options[$url] = trim('День: '.($day->day_label ?: '').' '.($day->cities ?: '')) ?: 'Фото дня';
            }
        }

        foreach ($days as $day) {
            if (str_contains(mb_strtolower((string) $day->cities), 'вылет')) {
                continue;
            }

            foreach ($day->attractions as $attraction) {
                if ($attraction->type === 'hotel') {
                    continue;
                }

                foreach ($attraction->photoUrls() as $index => $url) {
                    if (! isset($options[$url])) {
                        $options[$url] = $attraction->name.($index > 0 ? ' · '.($index + 1) : '');
                    }
                }
            }
        }

        return $options;
    }

    /**
     * @return list<string>
     */
    public function coverCandidates(): array
    {
        $urls = [];

        if ($selected = $this->selectedCoverUrl()) {
            $urls[$selected] = $selected;
        }

        foreach ($this->coverPhotoUrls() as $url) {
            $urls[$url] = $url;
        }

        $days = $this->relationLoaded('days') ? $this->days : $this->days()->with('attractions')->get();

        foreach ($days as $day) {
            if (str_contains(mb_strtolower((string) $day->cities), 'вылет')) {
                continue;
            }
            if (filled($day->image_path) && ($url = $day->imageUrl())) {
                $urls[$url] = $url;
            }
        }

        foreach ($days as $day) {
            if (str_contains(mb_strtolower((string) $day->cities), 'вылет')) {
                continue;
            }
            foreach ($day->attractions as $attraction) {
                if ($attraction->type === 'hotel') {
                    continue;
                }
                foreach ($attraction->photoUrls() as $url) {
                    $urls[$url] = $url;
                }
            }
        }

        foreach ($this->countryCoverFallbacks() as $url) {
            $urls[$url] = $url;
        }

        return array_values($urls);
    }

    private function storageUrl(mixed $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $path = trim($path);

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return '/storage/'.ltrim($path, '/');
    }

    private function normalizeCoverUrl(mixed $value): ?string
    {
        return $this->storageUrl($value);
    }

    /**
     * Подбирает разные обложки для карточек в одной ленте.
     *
     * @param  iterable<int, Tour>  $tours
     * @return array<int, string|null> tour id => cover url
     */
    public static function uniqueCovers(iterable $tours): array
    {
        $used = [];
        $covers = [];

        foreach ($tours as $tour) {
            $picked = null;
            foreach ($tour->coverCandidates() as $url) {
                if (! isset($used[$url])) {
                    $picked = $url;
                    break;
                }
            }

            if ($picked !== null) {
                $used[$picked] = true;
            }

            $covers[$tour->getKey()] = $picked;
        }

        return $covers;
    }

    /**
     * @return list<string>
     */
    private function countryCoverFallbacks(): array
    {
        $country = mb_strtolower(trim((string) $this->country));

        return match (true) {
            str_contains($country, 'китай') => [
                '/images/destinations/maps/china-beijing.jpg',
                '/images/destinations/maps/china-shanghai.jpg',
                '/images/destinations/maps/china-hainan.jpg',
                '/images/destinations/maps/china-zhangjiajie.jpg',
                '/images/destinations/china.jpg?v=2',
            ],
            str_contains($country, 'вьетнам') => [
                '/images/destinations/maps/vietnam-phuquoc.jpg',
                '/images/destinations/maps/vietnam-danang.jpg',
                '/images/destinations/maps/vietnam-nhatrang.jpg',
                '/images/destinations/maps/vietnam-hoian.jpg',
                '/images/destinations/vietnam.jpg?v=2',
            ],
            str_contains($country, 'таиланд') => [
                '/images/destinations/maps/thailand-pattaya.jpg',
                '/images/destinations/maps/thailand-phuket.jpg',
                '/images/destinations/maps/thailand-samui.jpg',
                '/images/destinations/maps/thailand-krabi.jpg',
                '/images/destinations/thailand.jpg?v=2',
            ],
            str_contains($country, 'мальдив') => [
                '/images/destinations/maps/maldives-male-north.jpg',
                '/images/destinations/maps/maldives-male-south.jpg',
                '/images/destinations/maps/maldives-ari.jpg',
                '/images/destinations/maps/maldives-baa.jpg',
                '/images/destinations/maldives.jpg?v=2',
            ],
            str_contains($country, 'египет') => [
                '/images/destinations/maps/hurghada.jpg?v=3',
                '/images/destinations/maps/sharm.jpg?v=3',
                '/images/destinations/maps/marsa-alam.jpg?v=3',
                '/images/destinations/maps/el-gouna.jpg?v=3',
                '/images/destinations/egypt.jpg?v=2',
            ],
            default => [],
        };
    }

    public function nextDeparture(): ?Carbon
    {
        return $this->upcomingPrices()->first()?->depart_on;
    }

    public function nextOffer(string $currency): ?string
    {
        $price = $this->upcomingPrices()->first();
        if (! $price) {
            return null;
        }

        $amount = $this->amountOn($price, $currency);
        if (! $amount) {
            return null;
        }

        return 'от '.self::formatMoney($amount, $currency);
    }

    /**
     * @return list<string>
     */
    public function heroImages(): array
    {
        $urls = [];

        if ($selected = $this->selectedCoverUrl()) {
            $urls[] = $selected;
        }

        foreach ($this->coverPhotoUrls() as $url) {
            if (! in_array($url, $urls, true)) {
                $urls[] = $url;
            }

            if (count($urls) >= 3) {
                return $urls;
            }
        }

        $days = $this->relationLoaded('days') ? $this->days : $this->days()->with('attractions')->get();

        foreach ($days as $day) {
            if (str_contains(mb_strtolower((string) $day->cities), 'вылет')) {
                continue;
            }

            foreach ($day->attractions as $attraction) {
                if ($attraction->type === 'hotel') {
                    continue;
                }

                foreach ($attraction->photoUrls() as $url) {
                    if (! in_array($url, $urls, true)) {
                        $urls[] = $url;
                    }

                    if (count($urls) >= 3) {
                        return $urls;
                    }
                }
            }
        }

        return $urls;
    }

    /**
     * Departure rows that are still bookable (today or later).
     *
     * @return Collection<int, TourPrice>
     */
    public function upcomingPrices(): Collection
    {
        return $this->prices
            ->filter(fn (TourPrice $price): bool => $price->depart_on !== null && $price->depart_on->gte(today()))
            ->sortBy('depart_on')
            ->values();
    }

    private function amountOn(TourPrice $price, string $currency): ?int
    {
        $fields = $currency === 'USD'
            ? ['price_dbl_usd', 'price_sngl_usd', 'price_trpl_usd']
            : ['price_dbl_rub', 'price_sngl_rub', 'price_trpl_rub'];

        $amounts = [];
        foreach ($fields as $field) {
            if ($price->{$field}) {
                $amounts[] = (int) round((float) $price->{$field});
            }
        }

        return $amounts === [] ? null : min($amounts);
    }

    /**
     * Numeric amount for sorting lists (USD preferred, RUB≈USD via /90).
     */
    public function sortablePrice(): float
    {
        $usd = $this->lowestPrice('usd');
        if ($usd !== null) {
            return (float) $usd;
        }

        $rub = $this->lowestPrice('rub');
        if ($rub !== null) {
            return round((float) $rub / 90, 2);
        }

        return PHP_FLOAT_MAX;
    }

    public function sortableNights(): int
    {
        return (int) ($this->nights ?: PHP_INT_MAX);
    }

    private function lowestPrice(string $currency): ?int
    {
        $manual = $currency === 'rub' ? $this->price_from_rub : $this->price_from_usd;
        if ($manual) {
            return (int) $manual;
        }

        $fields = $currency === 'rub'
            ? ['price_dbl_rub', 'price_sngl_rub', 'price_trpl_rub']
            : ['price_dbl_usd', 'price_sngl_usd', 'price_trpl_usd'];

        $amounts = [];
        foreach ($this->upcomingPrices() as $price) {
            foreach ($fields as $field) {
                if ($price->{$field}) {
                    $amounts[] = (int) round((float) $price->{$field});
                }
            }
        }

        return $amounts === [] ? null : min($amounts);
    }

    public function days(): HasMany
    {
        return $this->hasMany(TourDay::class)->orderBy('sort');
    }

    public function programVariants(): HasMany
    {
        return $this->hasMany(TourProgramVariant::class)->orderBy('sort')->orderBy('id');
    }

    public function prices(): HasMany
    {
        return $this->hasMany(TourPrice::class)->orderBy('sort');
    }

    public function hasProgramVariants(): bool
    {
        if ($this->relationLoaded('programVariants')) {
            return $this->programVariants->isNotEmpty();
        }

        return $this->programVariants()->exists();
    }
}
