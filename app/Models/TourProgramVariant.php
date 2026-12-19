<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tour_id',
    'sort',
    'title',
    'days_count',
    'nights',
    'weekday',
    'weekday_label',
])]
class TourProgramVariant extends Model
{
    protected function casts(): array
    {
        return [
            'sort' => 'integer',
            'days_count' => 'integer',
            'nights' => 'integer',
            'weekday' => 'integer',
        ];
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function days(): HasMany
    {
        return $this->hasMany(TourDay::class)->orderBy('sort');
    }

    public function prices(): HasMany
    {
        return $this->hasMany(TourPrice::class)->orderBy('depart_on')->orderBy('sort');
    }

    public function summary(): string
    {
        $parts = [];
        if ($this->days_count) {
            $parts[] = $this->days_count.' '.($this->days_count === 1 ? 'день' : ($this->days_count < 5 ? 'дня' : 'дней'));
        }
        if ($this->nights) {
            $parts[] = $this->nights.' '.($this->nights === 1 ? 'ночь' : ($this->nights < 5 ? 'ночи' : 'ночей'));
        }
        if (filled($this->weekday_label)) {
            $parts[] = 'вылеты по '.$this->weekday_label;
        }

        return $parts !== [] ? implode(' · ', $parts) : $this->title;
    }
}
