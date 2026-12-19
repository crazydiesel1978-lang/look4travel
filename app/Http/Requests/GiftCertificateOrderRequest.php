<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GiftCertificateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'buyer_name' => ['required', 'string', 'max:120'],
            'buyer_phone' => ['required', 'string', 'max:40'],
            'buyer_email' => ['required', 'email', 'max:180'],
            'amount' => ['required', 'integer', 'min:10000', 'max:1000000'],
            'recipient_name' => ['nullable', 'string', 'max:120'],
            'wishes' => ['nullable', 'string', 'max:2000'],
            'comment' => ['nullable', 'string', 'max:2000'],
            'mode' => ['required', Rule::in(['order', 'pay'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'buyer_name.required' => 'Укажите имя.',
            'buyer_phone.required' => 'Укажите телефон.',
            'buyer_email.required' => 'Укажите почту.',
            'buyer_email.email' => 'Проверьте формат почты.',
            'amount.required' => 'Укажите номинал сертификата.',
            'amount.min' => 'Минимальный номинал — 10 000 ₽.',
            'mode.required' => 'Выберите способ оформления.',
        ];
    }
}
