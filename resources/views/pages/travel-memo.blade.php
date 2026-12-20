@extends('layouts.site')

@section('title', 'Памятка туриста перед поездкой — Look4travel')
@section('meta_description', 'Памятка туриста: когда ехать в аэропорт, что взять в ручную кладь и багаж, что делать при задержке рейса по плану Cover, документы и проверка выезда.')
@section('og_image', $memo['cover'])

@section('content')
    @php
        $riskCount = count($memo['before_buy']['items']);
        $checkCount = count($memo['before_trip']['items']);
    @endphp

    <article class="memo-page" style="--memo-accent: {{ $memo['accent'] }}">
        <section class="memo-hero" style="--memo-hero-image: url('{{ $memo['cover'] }}')">
            <div class="memo-hero-photo" aria-hidden="true"></div>
            <div class="memo-hero-shade" aria-hidden="true"></div>
            <div class="wrap memo-hero-inner">
                <p class="eyebrow">
                    <a href="{{ url('/poleznye-ssylki') }}">Полезные ссылки</a>
                    · Памятка
                </p>
                <h1>{{ $memo['title'] }} <span>перед поездкой</span></h1>
                <p class="memo-hero-lead">{{ $memo['tagline'] }}</p>
                <div class="memo-hero-actions">
                    <a class="memo-btn is-primary" href="#exit-check">Проверить выезд</a>
                    <a class="memo-btn is-ghost" href="#cancellation-insurance">Невыезд</a>
                    <a class="memo-btn is-ghost" href="#airport-timing">В аэропорт</a>
                    <a class="memo-btn is-ghost" href="#flight-delay-cover">Задержка рейса</a>
                </div>
            </div>
        </section>

        <section class="wrap memo-metrics" aria-label="Кратко по памятке">
            <article class="memo-metric">
                <strong>2</strong>
                <span>шага проверки</span>
            </article>
            <article class="memo-metric">
                <strong>{{ $riskCount }}</strong>
                <span>рисков до покупки</span>
            </article>
            <article class="memo-metric">
                <strong>{{ $checkCount }}</strong>
                <span>пунктов перед вылетом</span>
            </article>
            <article class="memo-metric is-accent">
                <strong>ФССП</strong>
                <span>проверка выезда</span>
            </article>
        </section>

        <section class="wrap memo-flow" aria-label="Схема действий">
            <article class="memo-flow-step">
                <em>01</em>
                <strong>До оплаты</strong>
                <span>Риски и запрет на выезд</span>
            </article>
            <span class="memo-flow-arrow" aria-hidden="true"></span>
            <article class="memo-flow-step">
                <em>02</em>
                <strong>Перед вылетом</strong>
                <span>Документы и чеклист</span>
            </article>
            <span class="memo-flow-arrow" aria-hidden="true"></span>
            <article class="memo-flow-step">
                <em>03</em>
                <strong>В полёте</strong>
                <span>Спокойно, всё проверено</span>
            </article>
        </section>

        <section class="wrap memo-exit" id="exit-check" aria-label="Проверка ограничения на выезд">
            <div class="memo-exit-card">
                <div class="memo-exit-copy">
                    <p class="eyebrow">Критично до оплаты</p>
                    <h2>{{ $memo['exit_check']['title'] }}</h2>
                    <p>{{ $memo['exit_check']['summary'] }}</p>
                    <div class="memo-exit-points">
                        @foreach ($memo['exit_check']['points'] as $index => $point)
                            <article>
                                <strong>{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</strong>
                                <span>{{ $point }}</span>
                            </article>
                        @endforeach
                    </div>
                </div>
                <div class="memo-exit-links">
                    <p class="memo-exit-links-label">Официальные проверки</p>
                    @foreach ($memo['exit_check']['links'] as $link)
                        <a class="memo-exit-link" href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer">
                            <span>{{ $link['note'] }}</span>
                            <strong>{{ $link['label'] }}</strong>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="wrap memo-block" id="before-buy">
            <div class="memo-block-head">
                <p class="eyebrow">Шаг 1 · инфографика рисков</p>
                <h2>{{ $memo['before_buy']['title'] }}</h2>
                <p>{{ $memo['before_buy']['lead'] }}</p>
            </div>
            <div class="memo-risk-grid">
                @foreach ($memo['before_buy']['items'] as $index => $item)
                    <article class="memo-risk">
                        <span class="memo-risk-num">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                        <strong>{{ $item['title'] }}</strong>
                        <p>{{ $item['text'] }}</p>
                        @if ($item['title'] === 'Документы и въезд')
                            <p class="memo-risk-link">
                                <a href="{{ url('/poleznye-ssylki/proverka-pasporta') }}">Проверить срок загранпаспорта</a>
                            </p>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>

        <section class="wrap memo-block" id="before-trip">
            <div class="memo-block-head">
                <p class="eyebrow">Шаг 2 · чеклист</p>
                <h2>{{ $memo['before_trip']['title'] }}</h2>
                <p>{{ $memo['before_trip']['lead'] }}</p>
            </div>
            <ol class="memo-checklist">
                @foreach ($memo['before_trip']['items'] as $item)
                    <li>
                        <span class="memo-check-mark" aria-hidden="true"></span>
                        <span>{{ $item }}</span>
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="wrap memo-block" id="airport-timing">
            <div class="memo-block-head">
                <p class="eyebrow">День вылета</p>
                <h2>{{ $memo['airport_timing']['title'] }}</h2>
                <p>{{ $memo['airport_timing']['lead'] }}</p>
            </div>
            <div class="memo-timing-grid">
                @foreach ($memo['airport_timing']['items'] as $item)
                    <article class="memo-timing-card">
                        <p class="memo-timing-value">{{ $item['value'] }}</p>
                        <strong>{{ $item['title'] }}</strong>
                        <p>{{ $item['text'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="wrap memo-block" id="packing">
            <div class="memo-block-head">
                <p class="eyebrow">Полезные советы</p>
                <h2>{{ $memo['packing']['title'] }}</h2>
                <p>{{ $memo['packing']['lead'] }}</p>
            </div>
            <div class="memo-packing-grid">
                <article class="memo-packing-card">
                    <h3>{{ $memo['packing']['cabin']['title'] }}</h3>
                    <ul>
                        @foreach ($memo['packing']['cabin']['items'] as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                </article>
                <article class="memo-packing-card is-hold">
                    <h3>{{ $memo['packing']['hold']['title'] }}</h3>
                    <ul>
                        @foreach ($memo['packing']['hold']['items'] as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                </article>
            </div>
            @if (! empty($memo['packing']['tips']))
                <ul class="memo-packing-tips">
                    @foreach ($memo['packing']['tips'] as $tip)
                        <li>{{ $tip }}</li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="wrap memo-block" id="cancellation-insurance">
            <div class="memo-block-head">
                <p class="eyebrow">Рекомендуем при бронировании</p>
                <h2>{{ $memo['cancellation_insurance']['title'] }}</h2>
                <p>{{ $memo['cancellation_insurance']['lead'] }}</p>
            </div>
            <div class="memo-insurance-grid">
                <article class="memo-insurance-card">
                    <h3>{{ $memo['cancellation_insurance']['why']['title'] }}</h3>
                    <ul>
                        @foreach ($memo['cancellation_insurance']['why']['items'] as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                </article>
                <article class="memo-insurance-card is-accent">
                    <h3>{{ $memo['cancellation_insurance']['recommend']['title'] }}</h3>
                    <ul>
                        @foreach ($memo['cancellation_insurance']['recommend']['items'] as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                </article>
            </div>
            @if (filled($memo['cancellation_insurance']['note'] ?? null))
                <p class="memo-delay-note">{{ $memo['cancellation_insurance']['note'] }}</p>
            @endif
        </section>

        <section class="wrap memo-block" id="flight-delay-cover">
            <div class="memo-block-head">
                <p class="eyebrow">Отдельный блок · страховка</p>
                <h2>{{ $memo['flight_delay_cover']['title'] }}</h2>
                <p>{{ $memo['flight_delay_cover']['lead'] }}</p>
            </div>
            <div class="memo-delay-grid">
                @foreach ($memo['flight_delay_cover']['steps'] as $index => $step)
                    <article class="memo-delay-step">
                        <span class="memo-delay-num">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                        <strong>{{ $step['title'] }}</strong>
                        <p>{{ $step['text'] }}</p>
                    </article>
                @endforeach
            </div>
            @if (filled($memo['flight_delay_cover']['note'] ?? null))
                <p class="memo-delay-note">{{ $memo['flight_delay_cover']['note'] }}</p>
            @endif
        </section>

        <section class="wrap memo-links" aria-label="Полезные ресурсы">
            <div class="memo-block-head">
                <p class="eyebrow">Дальше</p>
                <h2>Полезные ссылки</h2>
            </div>
            <div class="memo-links-grid">
                @foreach ($memo['links'] as $link)
                    @php
                        $external = str_starts_with($link['url'], 'http');
                    @endphp
                    <a
                        class="memo-link"
                        href="{{ $external ? $link['url'] : url($link['url']) }}"
                        @if ($external) target="_blank" rel="noopener noreferrer" @endif
                    >
                        <strong>{{ $link['label'] }}</strong>
                        <span>{{ $external ? 'Открыть' : 'На сайте' }}</span>
                    </a>
                @endforeach
            </div>

            @if ($countryGuides !== [])
                <div class="memo-countries">
                    <p class="eyebrow">Гиды по въезду</p>
                    <div class="memo-countries-grid">
                        @foreach ($countryGuides as $guide)
                            <a href="{{ url('/poleznye-ssylki/'.$guide['slug']) }}">{{ $guide['name'] }}</a>
                        @endforeach
                    </div>
                </div>
            @endif

            <p class="memo-disclaimer">{{ $memo['disclaimer'] }}</p>
        </section>
    </article>
@endsection
