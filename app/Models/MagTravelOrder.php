<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'mag_id',
    'agreement_code',
    'supplier_booking_code',
    'tourist_name',
    'customer_mag_id',
    'customer_first_name',
    'customer_middle_name',
    'customer_email',
    'customer_phone',
    'customer_birth_on',
    'passport_expires_on',
    'last_pay_on',
    'tourist_paid_amount',
    'manager_name',
    'tourist_amount',
    'operator_amount',
    'planned_profit',
    'fact_profit',
    'total_price',
    'net_cost',
    'currency',
    'status_name',
    'operator_pay_status',
    'supplier',
    'country',
    'created_on',
    'check_in_on',
    'check_out_on',
    'payload',
    'synced_at',
])]
class MagTravelOrder extends Model
{
    protected function casts(): array
    {
        return [
            'tourist_amount' => 'decimal:2',
            'operator_amount' => 'decimal:2',
            'planned_profit' => 'decimal:2',
            'fact_profit' => 'decimal:2',
            'total_price' => 'decimal:2',
            'net_cost' => 'decimal:2',
            'tourist_paid_amount' => 'decimal:2',
            'customer_mag_id' => 'integer',
            'created_on' => 'date',
            'check_in_on' => 'date',
            'check_out_on' => 'date',
            'customer_birth_on' => 'date',
            'passport_expires_on' => 'date',
            'last_pay_on' => 'date',
            'payload' => 'array',
            'synced_at' => 'datetime',
        ];
    }

    /**
     * Имя (+ отчество из ClientApi) для обращения в письмах — без фамилии.
     */
    public function greetingName(): string
    {
        $payload = is_array($this->payload) ? $this->payload : [];

        $first = trim((string) (
            $this->customer_first_name
            ?: ($payload['CustomerFirstName'] ?? '')
        ));
        $middle = trim((string) (
            $this->customer_middle_name
            ?: ($payload['CustomerMiddleName'] ?? '')
            ?: ($payload['CustomerPatronymic'] ?? '')
            ?: ($payload['CustomerSecondName'] ?? '')
            ?: ($payload['MiddleName'] ?? '')
        ));

        if ($first !== '') {
            $name = trim($first.($middle !== '' ? ' '.$middle : ''));

            return $this->humanizePersonName($name);
        }

        $fallback = trim((string) ($this->tourist_name ?: ''));

        return $fallback !== '' ? $this->humanizePersonName($fallback) : 'гость';
    }

    private function humanizePersonName(string $name): string
    {
        return mb_convert_case(mb_strtolower($name, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    }
}
