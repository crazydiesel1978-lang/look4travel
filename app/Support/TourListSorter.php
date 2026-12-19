<?php

namespace App\Support;

use App\Models\Tour;
use Illuminate\Support\Collection;

class TourListSorter
{
    public const DEFAULT = 'default';

    public const PRICE_ASC = 'price_asc';

    public const PRICE_DESC = 'price_desc';

    public const NIGHTS_ASC = 'nights_asc';

    public const NIGHTS_DESC = 'nights_desc';

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::DEFAULT => 'По умолчанию',
            self::PRICE_ASC => 'Сначала дешевле',
            self::PRICE_DESC => 'Сначала дороже',
            self::NIGHTS_ASC => 'Короче по ночам',
            self::NIGHTS_DESC => 'Длиннее по ночам',
        ];
    }

    public static function normalize(?string $sort): string
    {
        $sort = (string) $sort;

        return array_key_exists($sort, self::options()) ? $sort : self::DEFAULT;
    }

    /**
     * @param  Collection<int, Tour>  $tours
     * @return Collection<int, Tour>
     */
    public static function apply(Collection $tours, ?string $sort): Collection
    {
        $sort = self::normalize($sort);

        return match ($sort) {
            self::PRICE_ASC => $tours->sortBy(
                fn (Tour $tour): array => [$tour->sortablePrice(), $tour->id]
            )->values(),
            self::PRICE_DESC => $tours->sortByDesc(
                fn (Tour $tour): array => [
                    $tour->sortablePrice() === PHP_FLOAT_MAX ? -1 : $tour->sortablePrice(),
                    $tour->id,
                ]
            )->values(),
            self::NIGHTS_ASC => $tours->sortBy(
                fn (Tour $tour): array => [$tour->sortableNights(), $tour->id]
            )->values(),
            self::NIGHTS_DESC => $tours->sortByDesc(
                fn (Tour $tour): array => [
                    $tour->nights ? (int) $tour->nights : -1,
                    $tour->id,
                ]
            )->values(),
            default => $tours->values(),
        };
    }
}
