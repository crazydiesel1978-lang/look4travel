<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['email', 'source', 'created_at'])]
class NotificationUnsubscribe extends Model
{
    public $timestamps = false;

    public static function isUnsubscribed(string $email): bool
    {
        $email = strtolower(trim($email));
        if ($email === '') {
            return true;
        }

        return static::query()->where('email', $email)->exists();
    }

    public static function unsubscribe(string $email, ?string $source = null): void
    {
        $email = strtolower(trim($email));
        if ($email === '') {
            return;
        }

        static::query()->firstOrCreate(
            ['email' => $email],
            ['source' => $source, 'created_at' => now()],
        );
    }
}
