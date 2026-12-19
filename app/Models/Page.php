<?php

namespace App\Models;

use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'slug', 'body', 'is_published'])]
class Page extends Model
{
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function resolveRouteBinding($value, $field = null)
    {
        return static::query()
            ->where($field ?? $this->getRouteKeyName(), $value)
            ->where('is_published', true)
            ->first();
    }

    public function html(): string
    {
        if (blank($this->body)) {
            return '';
        }

        return RichContentRenderer::make($this->body)->toHtml();
    }
}
