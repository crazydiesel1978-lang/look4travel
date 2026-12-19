<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'slug', 'type', 'city', 'country', 'source_url', 'description', 'photos', 'photos_checked_at'])]
class Attraction extends Model
{
    protected function casts(): array
    {
        return [
            'photos' => 'array',
            'photos_checked_at' => 'datetime',
        ];
    }

    /**
     * @return list<string>
     */
    public function photoUrls(): array
    {
        return array_values(array_map(
            fn (string $path) => '/storage/'.ltrim($path, '/'),
            array_filter((array) $this->photos, 'is_string'),
        ));
    }

    public const TYPES = [
        'sight' => 'Достопримечательность',
        'city' => 'Город',
        'hotel' => 'Отель',
    ];

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? self::TYPES['sight'];
    }

    protected static function booted(): void
    {
        static::saving(function (Attraction $attraction): void {
            if (blank($attraction->slug) && filled($attraction->name)) {
                $attraction->slug = static::uniqueSlug($attraction->name, $attraction->getKey());
            }
        });
    }

    public function days(): BelongsToMany
    {
        return $this->belongsToMany(TourDay::class, 'tour_day_attraction');
    }

    /**
     * @return list<string>
     */
    public function paragraphs(): array
    {
        $parts = preg_split('/\R{2,}/u', trim((string) $this->description)) ?: [];

        return array_values(array_filter(array_map('trim', $parts)));
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'sight';
        }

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
}
