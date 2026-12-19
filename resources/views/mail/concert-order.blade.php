Новая заявка на билеты / событие

Событие: {{ $eventTitle }}
Страница: {{ $pageUrl }}
@if ($ticket !== '')
Выбранный билет: {{ $ticket }}
@endif

Имя: {{ $customerName }}
Телефон: {{ $customerPhone }}
Почта: {{ $customerEmail }}
Количество человек: {{ $guests }}
@if ($comment !== '')
Комментарий: {{ $comment }}
@endif

Время: {{ now()->format('d.m.Y H:i') }}
