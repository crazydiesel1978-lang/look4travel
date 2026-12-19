Новая заявка на подбор тура

Направление: {{ $destinationTitle }}
Страница: {{ $pageUrl }}

Имя: {{ $customerName }}
Телефон: {{ $customerPhone }}
Почта: {{ $customerEmail }}
Количество человек: {{ $guests }}
@if ($comment !== '')
Комментарий: {{ $comment }}
@endif

Время: {{ now()->format('d.m.Y H:i') }}
