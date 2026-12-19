<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InfoflotSyncRun extends Model
{
    protected $fillable = [
        'status',
        'started_at',
        'finished_at',
        'stats',
        'error',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'stats' => 'array',
        ];
    }

    public static function latestSuccessful(): ?self
    {
        return static::query()
            ->where('status', 'ok')
            ->orderByDesc('finished_at')
            ->first();
    }
}
