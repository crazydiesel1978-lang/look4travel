<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tour_day_id', 'attraction_id', 'label', 'sort'])]
class TourDayLink extends Model
{
    public $timestamps = false;

    public function day(): BelongsTo
    {
        return $this->belongsTo(TourDay::class, 'tour_day_id');
    }

    public function attraction(): BelongsTo
    {
        return $this->belongsTo(Attraction::class);
    }
}
