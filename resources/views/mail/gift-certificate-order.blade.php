Новая заявка на подарочный сертификат

Код: {{ $order->code }}
Режим: {{ $order->modeLabel() }}
Статус: {{ $order->statusLabel() }}
Номинал: {{ number_format($order->amount, 0, ',', ' ') }} ₽

Покупатель: {{ $order->buyer_name }}
Телефон: {{ $order->buyer_phone }}
Почта: {{ $order->buyer_email }}
@if (filled($order->recipient_name))
Кому: {{ $order->recipient_name }}
@endif
@if (filled($order->wishes))
Пожелания: {{ $order->wishes }}
@endif
@if (filled($order->comment))
Комментарий: {{ $order->comment }}
@endif

Время: {{ now()->format('d.m.Y H:i') }}
