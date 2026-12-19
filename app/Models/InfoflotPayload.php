<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InfoflotPayload extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'payload',
        'synced_at',
        'sync_run_id',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'synced_at' => 'datetime',
        ];
    }
}
