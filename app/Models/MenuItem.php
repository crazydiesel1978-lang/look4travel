<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['location', 'group_label', 'label', 'url', 'sort_order', 'is_active', 'open_in_new_tab'])]
class MenuItem extends Model
{
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'open_in_new_tab' => 'boolean',
        ];
    }

    public function scopeActiveLocation(Builder $query, string $location): Builder
    {
        return $query
            ->where('location', $location)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function href(): string
    {
        $url = trim((string) $this->url);

        if ($url === '') {
            return '/';
        }

        if (
            str_starts_with($url, '/')
            || str_starts_with($url, '#')
            || str_starts_with($url, 'http://')
            || str_starts_with($url, 'https://')
            || str_starts_with($url, 'mailto:')
            || str_starts_with($url, 'tel:')
        ) {
            return $url;
        }

        return '/'.$url;
    }

    public function isCurrent(): bool
    {
        $path = parse_url($this->href(), PHP_URL_PATH);

        if (! is_string($path) || $path === '') {
            return false;
        }

        if ($path === '/') {
            return request()->is('/');
        }

        return trim($path, '/') === request()->path();
    }
}
