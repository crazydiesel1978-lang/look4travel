<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable([
    'code',
    'amount',
    'buyer_name',
    'buyer_phone',
    'buyer_email',
    'recipient_name',
    'wishes',
    'comment',
    'mode',
    'status',
    'payload',
    'sbp_qrc_id',
    'sbp_payload',
    'sbp_qr_image',
    'sbp_operation_id',
    'paid_at',
])]
class GiftCertificateOrder extends Model
{
    public const MODE_ORDER = 'order';

    public const MODE_PAY = 'pay';

    public const STATUS_NEW = 'new';

    public const STATUS_AWAITING_PAYMENT = 'awaiting_payment';

    public const STATUS_PAID = 'paid';

    public const STATUS_CANCELLED = 'cancelled';

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'payload' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public static function generateCode(): string
    {
        do {
            $code = 'L4T-GIFT-'.Str::upper(Str::random(6));
        } while (static::query()->where('code', $code)->exists());

        return $code;
    }

    public function markPaid(?string $operationId = null): void
    {
        $payload = [
            'status' => self::STATUS_PAID,
            'paid_at' => $this->paid_at ?? now(),
        ];

        if (filled($operationId)) {
            $payload['sbp_operation_id'] = $operationId;
        }

        $this->update($payload);
    }

    public function hasSbpQr(): bool
    {
        return filled($this->sbp_qrc_id) && filled($this->sbp_payload);
    }

    public function sbpQrDataUri(): ?string
    {
        if (blank($this->sbp_qr_image)) {
            return null;
        }

        if (str_starts_with($this->sbp_qr_image, 'data:')) {
            return $this->sbp_qr_image;
        }

        return 'data:image/png;base64,'.$this->sbp_qr_image;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_NEW => 'Новая',
            self::STATUS_AWAITING_PAYMENT => 'Ждёт оплаты',
            self::STATUS_PAID => 'Оплачен',
            self::STATUS_CANCELLED => 'Отменён',
            default => $this->status,
        };
    }

    public function modeLabel(): string
    {
        return $this->mode === self::MODE_PAY ? 'Оплата' : 'Заказ';
    }
}
