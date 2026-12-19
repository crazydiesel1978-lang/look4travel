<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'mag_name',
    'display_name',
    'title',
    'email',
    'phone',
    'photo_path',
    'is_active',
    'sort',
])]
class Manager extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    public function photoUrl(): ?string
    {
        if (! filled($this->photo_path)) {
            return null;
        }

        $path = (string) $this->photo_path;
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $relative = Storage::disk('public')->url($path);

        return str_starts_with($relative, 'http')
            ? $relative
            : url($relative);
    }

    public static function findByMagName(?string $magName): ?self
    {
        $magName = trim((string) $magName);
        if ($magName === '') {
            return null;
        }

        return static::query()
            ->where('is_active', true)
            ->where('mag_name', $magName)
            ->first();
    }
}
