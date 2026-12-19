<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'transaction_id',
    'payment_id',
    'account_id',
    'direction',
    'payment_type_id',
    'status',
    'amount',
    'currency',
    'document_number',
    'document_date',
    'description',
    'counterparty_name',
    'counterparty_inn',
    'payload',
    'synced_at',
])]
class TochkaTransaction extends Model
{
    public const DIRECTION_CREDIT = 'credit';

    public const DIRECTION_DEBIT = 'debit';

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'document_date' => 'date',
            'payload' => 'array',
            'synced_at' => 'datetime',
        ];
    }

    public function paymentType(): BelongsTo
    {
        return $this->belongsTo(PaymentType::class);
    }

    public function isIncoming(): bool
    {
        return $this->direction === self::DIRECTION_CREDIT;
    }

    public function directionLabel(): string
    {
        return $this->isIncoming() ? 'Приход' : 'Расход';
    }
}
