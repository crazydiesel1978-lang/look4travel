@extends('layouts.site')

@php
    use App\Support\ConcertCatalog;
    use App\Support\Seo;

    $seoDescription = ConcertCatalog::description($event);
    $seoImage = (string) ($event['hero_image'] ?? '/images/logo.png');
    $eventPath = '/koncerty-i-shou/'.$event['slug'];
@endphp

@section('title', $event['title'].(filled($event['venue'] ?? null) ? ' — '.$event['venue'] : '').' | Look4travel')
@section('meta_description', $seoDescription)
@section('canonical', $eventPath)
@section('og_type', 'article')
@section('og_image', $seoImage)

@push('jsonld')
    @include('partials.jsonld-breadcrumbs', ['items' => [
        ['name' => 'Главная', 'url' => '/'],
        ['name' => 'Концерты и шоу', 'url' => '/koncerty-i-shou'],
        ['name' => $event['title'], 'url' => $eventPath],
    ]])
    @php
        $eventSchema = ConcertCatalog::eventSchema($event);
        $productSchema = ConcertCatalog::productSchema($event);
        $faqSchema = Seo::faqPage($event['faqs'] ?? []);
    @endphp
    <script type="application/ld+json">{!! json_encode($eventSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <script type="application/ld+json">{!! json_encode($productSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @if ($faqSchema)
        <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
@endpush

@section('content')
<article class="concert-event" itemscope itemtype="https://schema.org/Event">
    <meta itemprop="name" content="{{ $event['title'] }}">
    <meta itemprop="description" content="{{ $seoDescription }}">
    <meta itemprop="image" content="{{ Seo::absolute($seoImage) }}">
    <meta itemprop="url" content="{{ Seo::canonical($eventPath) }}">
    @if ($start = ConcertCatalog::resolveStartDate($event))
        <meta itemprop="startDate" content="{{ $start }}">
    @endif

    <section class="concert-event__hero" style="--concert-hero: url('{{ $event['hero_image'] }}')">
        <div class="wrap concert-event__hero-inner">
            <nav class="concert-event__crumbs" aria-label="Хлебные крошки">
                <a href="/">Главная</a>
                <span>/</span>
                <a href="{{ route('concerts.index') }}">Концерты и шоу</a>
                <span>/</span>
                <span>{{ $event['title'] }}</span>
            </nav>
            <h1 itemprop="name">{{ $event['title'] }}</h1>
            @if (filled($event['subtitle'] ?? null))
                <p class="concert-event__subtitle">{{ $event['subtitle'] }}</p>
            @endif
            <div class="concert-event__facts">
                @if (filled($event['dates'] ?? null))
                    <div><span>Даты</span><strong>{{ $event['dates'] }}</strong></div>
                @elseif ($start = ConcertCatalog::resolveStartDate($event))
                    <div><span>Дата</span><strong>{{ \Illuminate\Support\Carbon::parse($start)->locale('ru')->translatedFormat('j F Y') }}</strong></div>
                @endif
                @if (filled($event['venue'] ?? null))
                    <div itemprop="location" itemscope itemtype="https://schema.org/Place">
                        <span>Площадка</span>
                        <strong itemprop="name">{{ $event['venue'] }}</strong>
                    </div>
                @endif
                @if (filled($event['price_from'] ?? null))
                    <div><span>Цена</span><strong>{{ $event['price_from'] }}</strong></div>
                @endif
            </div>
            <div class="concert-event__actions">
                <button
                    class="btn btn-accent"
                    type="button"
                    data-tour-order-open
                    data-concert-order-btn
                    data-order-heading="Заказать билеты"
                    data-tour-title="{{ $event['title'] }}"
                    data-order-url="{{ route('concerts.order', $event['slug']) }}"
                >Оставить заявку</button>
                <a class="btn btn-ghost" href="tel:+79165518349">+7 916 551-83-49</a>
            </div>
        </div>
    </section>

    <div class="wrap concert-event__layout">
        <div class="concert-event__main">
            <section class="concert-panel">
                <h2>О событии</h2>
                <div class="concert-panel__text">
                    <p itemprop="description">{{ $event['about'] ?: $event['summary'] }}</p>
                </div>
                @if (! empty($event['included']))
                    <h3>Что входит</h3>
                    <ul class="concert-list">
                        @foreach ($event['included'] as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                @endif
            </section>

            @if (! empty($event['tickets']))
                <section class="concert-panel" data-concert-tickets>
                    <h2>Билеты и цены</h2>
                    <p class="concert-tickets__hint">Выберите сектор и оформите заявку — менеджер подтвердит наличие.</p>
                    <div class="concert-tickets" role="radiogroup" aria-label="Выбор билета">
                        @foreach ($event['tickets'] as $index => $ticket)
                            @php
                                $ticketValue = trim($ticket['name'].(filled($ticket['price'] ?? null) ? ' — '.$ticket['price'] : ''));
                            @endphp
                            <label class="concert-ticket{{ $index === 0 ? ' is-selected' : '' }}">
                                <input
                                    type="radio"
                                    name="concert_ticket_choice"
                                    value="{{ $ticketValue }}"
                                    @checked($index === 0)
                                >
                                <span class="concert-ticket__body">
                                    <span class="concert-ticket__name">{{ $ticket['name'] }}</span>
                                    <strong class="concert-ticket__price">{{ $ticket['price'] }}</strong>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <div class="concert-tickets__actions">
                        <button
                            class="btn btn-accent"
                            type="button"
                            data-tour-order-open
                            data-concert-order-btn
                            data-order-heading="Заказать билеты"
                            data-tour-title="{{ $event['title'] }}"
                            data-order-url="{{ route('concerts.order', $event['slug']) }}"
                        >Оформить выбранный билет</button>
                    </div>
                    <p class="concert-note">Цены ориентировочные и зависят от курса и наличия. Точную квоту подтвердим при заявке.</p>
                </section>
            @endif

            @if (filled($event['scheme_image'] ?? null))
                <section class="concert-panel">
                    <h2>Схема площадки</h2>
                    <figure class="concert-scheme">
                        <a href="{{ $event['scheme_image'] }}" target="_blank" rel="noopener">
                            <img src="{{ $event['scheme_image'] }}" alt="Схема зала: {{ $event['title'] }}{{ filled($event['venue'] ?? null) ? ' — '.$event['venue'] : '' }}" loading="lazy" width="1200" height="900">
                        </a>
                        @if (filled($event['venue_note'] ?? null))
                            <figcaption>{{ $event['venue_note'] }}</figcaption>
                        @endif
                    </figure>
                </section>
            @endif

            @if (! empty($event['faqs']))
                <section class="concert-panel">
                    <h2>Вопросы</h2>
                    <div class="concert-faq">
                        @foreach ($event['faqs'] as $faq)
                            <details>
                                <summary>{{ $faq['question'] }}</summary>
                                <p>{{ $faq['answer'] }}</p>
                            </details>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        <aside class="concert-event__aside">
            <div class="concert-aside-card">
                <p class="eyebrow">Бронирование</p>
                <h2>Поможем с билетами</h2>
                <p>Подберём сектор, проверим наличие и соберём поездку под ваши даты — от билета до отеля.</p>
                <button
                    class="btn btn-accent"
                    type="button"
                    data-tour-order-open
                    data-concert-order-btn
                    data-order-heading="Заказать билеты"
                    data-tour-title="{{ $event['title'] }}"
                    data-order-url="{{ route('concerts.order', $event['slug']) }}"
                >Запросить варианты</button>
                <p class="concert-aside-card__contacts">
                    <a href="tel:+79165518349">+7 916 551-83-49</a><br>
                    <a href="mailto:order@look4travel.ru">order@look4travel.ru</a>
                </p>
            </div>
        </aside>
    </div>

    @if (! empty($related))
        <section class="wrap concert-related">
            <h2>Похожие события</h2>
            <div class="concerts-grid concerts-grid--compact">
                @foreach ($related as $item)
                    <a class="concert-card" href="{{ route('concerts.show', $item['slug']) }}">
                        <div class="concert-card__media">
                            <img src="{{ $item['hero_image'] }}" alt="{{ $item['title'] }}" loading="lazy" width="640" height="360">
                        </div>
                        <div class="concert-card__body">
                            <h3>{{ $item['title'] }}</h3>
                            <span class="concert-card__price">{{ $item['price_from'] ?: 'Цена по запросу' }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</article>
@endsection

@push('scripts')
<script>
    (() => {
        const root = document.querySelector('[data-concert-tickets]');
        const orderButtons = document.querySelectorAll('[data-concert-order-btn]');
        if (! root || ! orderButtons.length) return;

        const syncTicket = () => {
            const selected = root.querySelector('input[name="concert_ticket_choice"]:checked');
            const ticket = selected ? selected.value.trim() : '';

            root.querySelectorAll('.concert-ticket').forEach((row) => {
                row.classList.toggle('is-selected', row.querySelector('input')?.checked === true);
            });

            orderButtons.forEach((button) => {
                button.dataset.ticket = ticket;
                button.dataset.prefillComment = ticket
                    ? ('Выбранный билет: ' + ticket)
                    : '';
            });
        };

        root.addEventListener('change', syncTicket);
        syncTicket();
    })();
</script>
@endpush
