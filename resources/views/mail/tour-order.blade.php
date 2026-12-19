Новая заявка на тур

Тур: {{ $tour->title }}
Ссылка: {{ $tourUrl }}

Имя: {{ $customerName }}
Телефон: {{ $customerPhone }}
Почта: {{ $customerEmail }}
Количество человек: {{ $guests }}
@if ($comment !== '')
Комментарий: {{ $comment }}
@endif

Время: {{ now()->format('d.m.Y H:i') }}
