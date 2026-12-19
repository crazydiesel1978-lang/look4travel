<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['eyebrow', 'title', 'subtitle', 'image_path', 'gallery', 'link_url', 'link_label', 'tour_id', 'is_active', 'sort_order'])]
class Banner extends Model
{
    protected function casts(): array
    {
        return [
            'gallery' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function imageUrl(): ?string
    {
        return self::publicUrl($this->image_path);
    }

    /**
     * @return list<string>
     */
    public function galleryUrls(): array
    {
        return array_values(array_filter(array_map(
            fn ($path) => self::publicUrl(is_string($path) ? $path : null),
            (array) $this->gallery,
        )));
    }

    private static function publicUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        return '/storage/'.ltrim($path, '/');
    }
}
