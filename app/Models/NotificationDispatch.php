<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'notification_rule_id',
    'mag_travel_order_id',
    'mag_id',
    'recipient_email',
    'recipient_phone',
    'recipient_name',
    'status',
    'dedupe_key',
    'campaign_id',
    'queue_position',
    'trigger_on',
    'error_message',
    'rendered_subject',
    'rendered_html',
    'tracking_token',
    'context',
    'sent_at',
    'opened_at',
    'open_count',
    'unsubscribed_at',
])]
class NotificationDispatch extends Model
{
    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    public const STATUS_SKIPPED = 'skipped';

    public const STATUS_QUEUED = 'queued';

    public const STATUS_SENDING = 'sending';

    protected function casts(): array
    {
        return [
            'trigger_on' => 'date',
            'context' => 'array',
            'sent_at' => 'datetime',
            'opened_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
            'open_count' => 'integer',
        ];
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(NotificationRule::class, 'notification_rule_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(MagTravelOrder::class, 'mag_travel_order_id');
    }

    public static function makeTrackingToken(): string
    {
        return (string) Str::uuid();
    }

    public function openPixelUrl(): ?string
    {
        if (blank($this->tracking_token)) {
            return null;
        }

        return route('notifications.open', ['token' => $this->tracking_token]);
    }

    public function deliveryLabel(): string
    {
        return match ($this->status) {
            self::STATUS_SENT => 'Доставлено в почту',
            self::STATUS_FAILED => 'Не доставлено',
            self::STATUS_SKIPPED => 'Не отправлялось',
            self::STATUS_QUEUED => 'В очереди',
            self::STATUS_SENDING => 'Отправляется',
            default => $this->status,
        };
    }

    public function isOpened(): bool
    {
        return $this->opened_at !== null;
    }

    public function isUnsubscribed(): bool
    {
        if ($this->unsubscribed_at !== null) {
            return true;
        }

        $email = strtolower(trim((string) $this->recipient_email));

        return $email !== '' && NotificationUnsubscribe::isUnsubscribed($email);
    }

    /**
     * Search by surname / first letters / email (Cyrillic-safe on SQLite).
     */
    public function scopeSearchClients(Builder $query, string $search): Builder
    {
        $term = trim($search);
        if ($term === '') {
            return $query;
        }

        $variants = array_values(array_unique(array_filter([
            $term,
            mb_strtoupper($term, 'UTF-8'),
            mb_strtolower($term, 'UTF-8'),
            mb_convert_case(mb_strtolower($term, 'UTF-8'), MB_CASE_TITLE, 'UTF-8'),
        ], fn (string $value): bool => $value !== '')));

        return $query->where(function (Builder $outer) use ($variants): void {
            foreach ($variants as $variant) {
                $contains = '%'.$variant.'%';
                $starts = $variant.'%';

                $outer
                    // Surname is usually the first token: "БУРЦЕВА С. А."
                    ->orWhere('recipient_name', 'like', $starts)
                    ->orWhere('recipient_name', 'like', $contains)
                    ->orWhere('recipient_email', 'like', $contains)
                    ->orWhereHas('order', function (Builder $orderQuery) use ($starts, $contains): void {
                        $orderQuery
                            ->where('tourist_name', 'like', $starts)
                            ->orWhere('tourist_name', 'like', $contains)
                            ->orWhere('customer_first_name', 'like', $contains)
                            ->orWhere('customer_middle_name', 'like', $contains)
                            ->orWhere('payload', 'like', $contains);
                    });
            }
        });
    }
}
