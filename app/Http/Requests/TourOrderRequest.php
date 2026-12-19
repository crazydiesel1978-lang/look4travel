<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TourOrderRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:180'],
            'guests' => ['required', 'integer', 'min:1', 'max:50'],
            'ticket' => ['nullable', 'string', 'max:255'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Укажите имя.',
            'phone.required' => 'Укажите телефон.',
            'email.required' => 'Укажите почту.',
            'email.email' => 'Проверьте формат почты.',
            'guests.required' => 'Укажите количество человек.',
            'guests.integer' => 'Количество человек должно быть числом.',
            'guests.min' => 'Укажите хотя бы 1 человека.',
        ];
    }
}
