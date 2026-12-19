Новая заявка на круиз

Круиз: {{ $cruise['routeTitle'] ?: $cruise['title'] }}
@if (! empty($cruise['ship']))
Лайнер: {{ $cruise['ship'] }}
@endif
@if (! empty($cruise['start']))
Отправление: {{ $cruise['start'] }}
@endif

Ссылка на сайте: {{ $cruiseUrl }}
Ссылка в Infoflot: {{ $infoflotUrl }}

Имя: {{ $customerName }}
Телефон: {{ $customerPhone }}
Почта: {{ $customerEmail }}
Количество человек: {{ $guests }}
@if ($comment !== '')
Комментарий: {{ $comment }}
@endif

Время: {{ now()->format('d.m.Y H:i') }}
