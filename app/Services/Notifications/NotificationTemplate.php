<?php

namespace App\Services\Notifications;

use App\Models\MagTravelOrder;

class NotificationTemplate
{
    public function sampleOrder(?string $email = null): MagTravelOrder
    {
        $order = new MagTravelOrder([
            'mag_id' => 0,
            'agreement_code' => 'TEST-001',
            'tourist_name' => 'Иванов И. И.',
            'customer_email' => $email ?: 'test@example.com',
            'customer_phone' => '+7 900 000-00-00',
            'country' => 'Египет',
            'supplier' => 'Тестовый оператор',
            'manager_name' => 'Юлия',
            'tourist_paid_amount' => 150000,
            'check_in_on' => now()->addDays(10)->toDateString(),
            'check_out_on' => now()->addDays(17)->toDateString(),
            'customer_birth_on' => now()->subYears(30)->toDateString(),
            'passport_expires_on' => now()->addMonths(6)->toDateString(),
            'last_pay_on' => now()->toDateString(),
            'customer_first_name' => 'ИВАН',
            'customer_middle_name' => 'ИВАНОВИЧ',
            'payload' => [
                'CustomerName' => 'ИВАНОВ',
                'CustomerFirstName' => 'ИВАН',
            ],
        ]);

        return $order;
    }

    /**
     * @param  array<string, scalar|null>  $extra
     */
    public function render(string $template, MagTravelOrder $order, array $extra = []): string
    {
        $memos = app(CountryMemoResolver::class)->placeholders($order->country);

        $replacements = array_merge([
            '{{name}}' => $order->greetingName(),
            '{{full_name}}' => (string) ($order->tourist_name ?: $order->greetingName()),
            '{{email}}' => (string) ($order->customer_email ?: ''),
            '{{phone}}' => (string) ($order->customer_phone ?: ''),
            '{{agreement}}' => (string) ($order->agreement_code ?: ''),
            '{{country}}' => (string) ($order->country ?: ''),
            '{{supplier}}' => (string) ($order->supplier ?: ''),
            '{{manager}}' => (string) ($order->manager_name ?: ''),
            '{{check_in}}' => $order->check_in_on?->format('d.m.Y') ?: '',
            '{{check_out}}' => $order->check_out_on?->format('d.m.Y') ?: '',
            '{{birthday}}' => $order->customer_birth_on?->format('d.m.Y') ?: '',
            '{{passport_expires}}' => $order->passport_expires_on?->format('d.m.Y') ?: '',
            '{{paid_at}}' => $order->last_pay_on?->format('d.m.Y') ?: '',
            '{{paid_amount}}' => $order->tourist_paid_amount !== null
                ? number_format((float) $order->tourist_paid_amount, 0, ',', ' ').' ₽'
                : '',
            '{{country_memo}}' => $memos['country_memo'],
            '{{before_trip}}' => $memos['before_trip'],
            '{{country_memo_url}}' => $memos['country_memo_url'],
            '{{travel_memo_url}}' => $memos['travel_memo_url'],
        ], $this->wrapExtras($extra));

        return strtr($template, $replacements);
    }

    /**
     * @param  array<string, scalar|null>  $extra
     * @return array<string, string>
     */
    private function wrapExtras(array $extra): array
    {
        $out = [];
        foreach ($extra as $key => $value) {
            $token = str_starts_with($key, '{{') ? $key : '{{'.$key.'}}';
            $out[$token] = (string) ($value ?? '');
        }

        return $out;
    }
}
