<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'slug', 'is_active', 'sort_order', 'keywords'])]
class PaymentType extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'keywords' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (PaymentType $type): void {
            if (blank($type->slug) && filled($type->name)) {
                $type->slug = Str::slug($type->name, '-');
            }
        });
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(TochkaTransaction::class);
    }

    public function memories(): HasMany
    {
        return $this->hasMany(PaymentTypeMemory::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
