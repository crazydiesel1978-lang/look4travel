<article class="cruise-offer">
    <a class="cruise-offer-link" href="{{ route('cruises.show', $cruise['id']) }}">
        <span class="cruise-offer-photo">
            @if ($cruise['photo'])
                <img src="{{ $cruise['photo'] }}" alt="{{ $cruise['ship'] ?: ($cruise['routeTitle'] ?: $cruise['title']) }}" loading="lazy">
            @endif
            <span class="cruise-offer-badges">
                @if ($cruise['discount'])
                    <span class="is-drop">↓ Цена снизилась на {{ $cruise['discount'] }}%</span>
                @endif
                @if ($cruise['soon'])
                    <span class="is-soon">Скоро отправление</span>
                @endif
                @if ($cruise['russianGroup'] ?? false)
                    <span class="is-ru">Русские группы</span>
                @endif
                @if ($cruise['visaFree'])
                    <span class="is-visa">Без визы</span>
                @elseif (($cruise['type'] ?? '') === 'Море')
                    <span class="is-visa">Визы оформим</span>
                @endif
            </span>
        </span>
        <span class="cruise-offer-body">
            <span class="cruise-offer-when">
                {{ $cruise['when'] }}
                @if ($cruise['nightsLabel'])
                    <span>· {{ $cruise['nightsLabel'] }}</span>
                @endif
            </span>
            <strong>{{ $cruise['routeTitle'] ?: $cruise['title'] }}</strong>
            @if ($cruise['routeNote'])
                <em>{{ $cruise['routeNote'] }}</em>
            @elseif ($cruise['route'] && $cruise['route'] !== ($cruise['routeTitle'] ?: $cruise['title']))
                <em>{{ $cruise['route'] }}</em>
            @endif
            @if ($cruise['ship'])
                <span class="cruise-offer-ship">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 17.5 5.2 9h13.6l2.2 8.5H3Zm3.2-6.2.9 3.4h9.8l.9-3.4H6.2ZM8 7.2h8l-.6-2.4H8.6L8 7.2Z"/></svg>
                    {{ $cruise['ship'] }}
                </span>
            @endif
            @if ($cruise['price'])
                <span class="cruise-offer-price">
                    <small>от, за человека</small>
                    <span>
                        <b class="money" data-rub="{{ number_format($cruise['price'], 0, ',', ' ') }} ₽" data-usd="{{ $cruise['priceUsd'] ? number_format($cruise['priceUsd'], 0, ',', ' ').' $' : '' }}">{{ number_format($cruise['price'], 0, ',', ' ') }} ₽</b>
                        @if ($cruise['oldPrice'])
                            <s>{{ number_format($cruise['oldPrice'], 0, ',', ' ') }} ₽</s>
                        @endif
                    </span>
                </span>
            @endif
        </span>
    </a>
    <div class="cruise-offer-actions">
        <a class="cruise-offer-more" href="{{ route('cruises.show', $cruise['id']) }}">Подробнее</a>
        <button
            class="tour-order-btn is-compact"
            type="button"
            data-tour-order-open
            data-order-heading="Заказать круиз"
            data-tour-title="{{ $cruise['routeTitle'] ?: $cruise['title'] }}"
            data-order-url="{{ route('cruises.order', $cruise['id']) }}"
        >Заказать</button>
    </div>
</article>
