<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

#[Fillable([
    'tour_id',
    'tour_program_variant_id',
    'sort',
    'hotel_name',
    'stars',
    'depart_on',
    'room',
    'nights',
    'price_dbl_usd',
    'price_dbl_rub',
    'price_sngl_usd',
    'price_sngl_rub',
    'price_trpl_usd',
    'price_trpl_rub',
])]
class TourPrice extends Model
{
    public function variant(): BelongsTo
    {
        return $this->belongsTo(TourProgramVariant::class, 'tour_program_variant_id');
    }

    protected function casts(): array
    {
        return [
            'depart_on' => 'date',
            'stars' => 'integer',
            'nights' => 'integer',
            'price_dbl_usd' => 'decimal:2',
            'price_dbl_rub' => 'integer',
            'price_sngl_usd' => 'decimal:2',
            'price_sngl_rub' => 'integer',
            'price_trpl_usd' => 'decimal:2',
            'price_trpl_rub' => 'integer',
        ];
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    /** Departure whose stay includes New Year's Day (1 January). */
    public function isNewYearDeparture(): bool
    {
        if ($this->depart_on === null) {
            return false;
        }

        /** @var Carbon $start */
        $start = $this->depart_on->copy()->startOfDay();
        $nights = max(0, (int) ($this->nights ?: 0));

        if ($nights === 0) {
            $monthDay = (int) $start->format('md');

            return $monthDay >= 1220 || $monthDay <= 108;
        }

        $end = $start->copy()->addDays($nights);
        $newYear = $start->month === 12
            ? $start->copy()->addYear()->startOfYear()
            : $start->copy()->startOfYear();

        return $start->lte($newYear) && $end->gte($newYear);
    }
}
