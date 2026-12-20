@extends('layouts.site')

@php
    $countryName = $guide['name'] ?? null;
    $destination = $selectedCountry !== '' ? ($countries[$selectedCountry]['destination'] ?? null) : null;
    $pageTitle = $destination
        ? 'Проверка срока загранпаспорта для поездки '.$destination.' — Look4travel'
        : 'Проверка срока загранпаспорта перед поездкой — Look4travel';
    $pageDescription = $destination
        ? 'Калькулятор срока загранпаспорта '.$destination.' для туристов РФ: дата въезда, число ночей и минимальная дата действия паспорта. Бесплатно, со ссылкой на гид въезда.'
        : 'Калькулятор для туристов из РФ: минимальный срок загранпаспорта по стране, дата вылета и длительность поездки. Бесплатно, с ссылкой на гид въезда.';
    $heroImage = $guide['cover'] ?? '/images/destinations/travel-memo.jpg';
    $accent = $guide['accent'] ?? '#16324a';
    $faqs = $meta['faqs'] ?? [];
    $formatDate = static fn ($date) => $date?->format('d.m.Y');
    $statusLabels = [
        'ok' => 'Срок паспорта подходит',
        'warn' => 'По правилу страны хватает, но запас лучше увеличить',
        'fail' => 'Срока паспорта не хватает',
    ];
@endphp

@section('title', $pageTitle)
@section('meta_description', $pageDescription)
@section('og_image', $heroImage)
@section('canonical', $pagePath)
@if ($calculating)
    @section('robots', 'noindex,follow')
@endif

@push('jsonld')
    @include('partials.jsonld-breadcrumbs', ['items' => array_values(array_filter([
        ['name' => 'Главная', 'url' => '/'],
        ['name' => 'Полезные ссылки', 'url' => '/poleznye-ssylki'],
        ['name' => 'Проверка паспорта', 'url' => '/poleznye-ssylki/proverka-pasporta'],
        $destination ? ['name' => $countryName, 'url' => $pagePath] : null,
    ]))])
    @php
        $faqSchema = \App\Support\Seo::faqPage($faqs);
        $appSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'WebApplication',
            'name' => 'Проверка срока загранпаспорта Look4travel',
            'url' => \App\Support\Seo::canonical($pagePath),
            'applicationCategory' => 'TravelApplication',
            'operatingSystem' => 'Any',
            'inLanguage' => 'ru-RU',
            'offers' => [
                '@type' => 'Offer',
                'price' => '0',
                'priceCurrency' => 'RUB',
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($appSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @if ($faqSchema)
        <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
@endpush

@section('content')
    <article class="passport-check" style="--passport-accent: {{ $accent }}">
        <section class="passport-hero" style="--passport-hero-image: url('{{ $heroImage }}')">
            <div class="passport-hero-photo" aria-hidden="true"></div>
            <div class="passport-hero-shade" aria-hidden="true"></div>
            <div class="wrap passport-hero-inner">
                <p class="eyebrow">
                    <a href="{{ url('/poleznye-ssylki') }}">Полезные ссылки</a>
                    · Проверка паспорта
                </p>
                <h1>
                    @if ($destination)
                        Проверка паспорта <span>для поездки {{ $destination }}</span>
                    @else
                        Проверка срока <span>загранпаспорта</span>
                    @endif
                </h1>
                <p class="passport-hero-lead">
                    Для граждан РФ: выберите страну, даты поездки и срок паспорта — сервис покажет минимальную дату действия и ссылку на гид въезда.
                </p>
            </div>
        </section>

        <section class="wrap passport-panel" aria-label="Калькулятор срока паспорта">
            <form class="passport-form" method="get" action="{{ url($pagePath) }}" novalidate>
                <div class="passport-form-grid">
                    <label class="passport-field" for="passport-country">
                        <span>Страна поездки</span>
                        <select id="passport-country" name="country" required>
                            <option value="">Выберите страну</option>
                            @foreach ($guides as $item)
                                <option value="{{ $item['slug'] }}" @selected($input['country'] === $item['slug'])>
                                    {{ $item['name'] }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <label class="passport-field" for="passport-trip-start">
                        <span>Дата начала поездки</span>
                        <input id="passport-trip-start" type="date" name="trip_start" value="{{ $input['trip_start'] }}" required>
                    </label>

                    <label class="passport-field" for="passport-nights">
                        <span>Число ночей</span>
                        <input id="passport-nights" type="number" name="nights" min="1" max="365" inputmode="numeric" value="{{ $input['nights'] }}" required>
                    </label>

                    <label class="passport-field" for="passport-expires">
                        <span>Дата окончания паспорта</span>
                        <input id="passport-expires" type="date" name="passport_expires_on" value="{{ $input['passport_expires_on'] }}">
                        <em>Необязательно: если указать, сервис сравнит срок с правилом страны</em>
                    </label>
                </div>

                @if ($errors->any())
                    <div class="passport-errors" role="alert">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <div class="passport-form-actions">
                    <button class="passport-btn" type="submit">Рассчитать</button>
                    <a class="passport-btn is-ghost" href="{{ url('/poleznye-ssylki/pamyatka') }}">Памятка туриста</a>
                    @if ($guide)
                        <a class="passport-btn is-ghost" href="{{ url('/poleznye-ssylki/'.$guide['slug']) }}">Гид въезда: {{ $guide['name'] }}</a>
                    @endif
                </div>
            </form>

            @if ($result)
                <article class="passport-result is-{{ $result['status'] ?? 'info' }}" aria-live="polite">
                    <p class="eyebrow">Результат</p>
                    <h2>
                        @if ($result['status'])
                            {{ $statusLabels[$result['status']] }}
                        @else
                            Минимальный срок для этой поездки
                        @endif
                    </h2>
                    <p class="passport-result-summary">{{ $result['rule']['summary'] }}</p>

                    <div class="passport-result-grid">
                        <div>
                            <span>Поездка</span>
                            <strong>{{ $formatDate($result['trip_start']) }} — {{ $formatDate($result['return_date']) }}</strong>
                            <em>{{ $result['nights'] }} {{ $result['nights'] === 1 ? 'ночь' : ($result['nights'] < 5 ? 'ночи' : 'ночей') }}</em>
                        </div>
                        <div>
                            <span>Паспорт должен действовать минимум до</span>
                            <strong>{{ $formatDate($result['required_valid_through']) }}</strong>
                            <em>по правилу страны</em>
                        </div>
                        <div>
                            <span>Рекомендуемый запас</span>
                            <strong>{{ $formatDate($result['recommended_valid_through']) }}</strong>
                            <em>с учётом частых требований авиакомпаний</em>
                        </div>
                        @if ($result['passport_expires_on'])
                            <div>
                                <span>Ваш паспорт действует до</span>
                                <strong>{{ $formatDate($result['passport_expires_on']) }}</strong>
                                <em>
                                    @if (($result['days_margin'] ?? 0) >= 0)
                                        запас {{ $result['days_margin'] }} дн. к правилу страны
                                    @else
                                        не хватает {{ abs((int) $result['days_margin']) }} дн. до правила страны
                                    @endif
                                </em>
                            </div>
                        @endif
                    </div>

                    @if (! empty($result['rule']['points']))
                        <ul class="passport-result-points">
                            @foreach ($result['rule']['points'] as $point)
                                <li>{{ $point }}</li>
                            @endforeach
                        </ul>
                    @endif

                    <p class="passport-airline-note">{{ $meta['airline_note'] ?? '' }}</p>

                    <div class="passport-result-links">
                        @if ($guide)
                            <a class="passport-btn" href="{{ url('/poleznye-ssylki/'.$guide['slug']) }}">Гид въезда: {{ $guide['name'] }}</a>
                        @endif
                        <a class="passport-btn is-ghost" href="https://www.mid.ru/ru/useful_information/information/entrance_mode/" target="_blank" rel="noopener noreferrer">МИД РФ — режим въезда</a>
                    </div>
                </article>
            @endif
        </section>

        <section class="wrap passport-copy">
            <div class="passport-copy-card">
                <p class="eyebrow">Как пользоваться</p>
                <h2>Что считает сервис</h2>
                <p>Сначала берём дату начала поездки и число ночей, затем применяем правило выбранной страны из гидов въезда Look4travel. Если указать дату окончания паспорта, появится статус: хватает срока, нужен запас или срока недостаточно.</p>
                <p>Сейчас в калькуляторе 13 направлений из раздела полезных ссылок. Правила могут меняться, поэтому перед вылетом откройте официальные ссылки в гиде страны.</p>
            </div>
        </section>

        @if ($faqs !== [])
            <section class="wrap passport-faq" aria-labelledby="passport-faq-title">
                <div class="passport-copy-card">
                    <p class="eyebrow">Вопросы</p>
                    <h2 id="passport-faq-title">Частые вопросы про срок паспорта</h2>
                    <div class="gift-faq-list">
                        @foreach ($faqs as $faq)
                            <details>
                                <summary>{{ $faq['question'] }}</summary>
                                <p>{{ $faq['answer'] }}</p>
                            </details>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <section class="wrap passport-countries" aria-label="Проверка по странам">
            <div class="passport-copy-card">
                <p class="eyebrow">Направления</p>
                <h2>Проверить паспорт по стране</h2>
                <div class="passport-countries-grid">
                    @foreach ($guides as $item)
                        <a href="{{ url('/poleznye-ssylki/proverka-pasporta/'.$item['slug']) }}">{{ $item['name'] }}</a>
                    @endforeach
                </div>
                <p class="passport-disclaimer">{{ $meta['disclaimer'] ?? '' }}</p>
                @if (! empty($meta['last_reviewed_at']))
                    <p class="passport-reviewed">Правила сверены с гидами въезда {{ \Carbon\CarbonImmutable::parse($meta['last_reviewed_at'])->format('d.m.Y') }}.</p>
                @endif
            </div>
        </section>
    </article>
@endsection
