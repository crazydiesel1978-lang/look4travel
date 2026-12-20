@extends('layouts.site')

@section('title', 'Въезд в '.$guide['name'].' для граждан РФ — Look4travel')
@section('meta_description', 'Правила въезда в '.$guide['name'].' для туристов РФ: виза, паспорт, таможня, климат и официальные ссылки. Краткий гид Look4travel.')
@section('og_image', $guide['cover'])

@section('content')
    <article class="entry-guide" style="--entry-accent: {{ $guide['accent'] }}">
        <section class="entry-hero" style="--entry-hero-image: url('{{ $guide['cover'] }}')">
            <div class="entry-hero-photo" aria-hidden="true"></div>
            <div class="entry-hero-shade" aria-hidden="true"></div>
            <div class="wrap entry-hero-inner">
                <p class="eyebrow">
                    <a href="{{ url('/poleznye-ssylki') }}">Полезные ссылки</a>
                    · Въезд
                </p>
                <h1>{{ $guide['name'] }} <span>для туристов РФ</span></h1>
                <p class="entry-hero-lead">{{ $guide['tagline'] }}</p>
            </div>
        </section>

        <section class="wrap entry-stats" aria-label="Кратко о въезде">
            @foreach ($guide['highlights'] as $item)
                <article class="entry-stat">
                    <span class="entry-stat-label">{{ $item['label'] }}</span>
                    <strong>{{ $item['value'] }}</strong>
                    <span>{{ $item['note'] }}</span>
                </article>
            @endforeach
        </section>

        @if (! empty($guide['callout']))
            <section class="wrap entry-callout" aria-label="{{ $guide['callout']['title'] }}">
                <article class="entry-callout-card">
                    <p class="eyebrow">Важно понять</p>
                    <h2>{{ $guide['callout']['title'] }}</h2>
                    @if (filled($guide['callout']['summary'] ?? null))
                        <p class="entry-callout-summary">{{ $guide['callout']['summary'] }}</p>
                    @endif
                    @if (! empty($guide['callout']['points']))
                        <ul>
                            @foreach ($guide['callout']['points'] as $point)
                                <li>{{ $point }}</li>
                            @endforeach
                        </ul>
                    @endif
                </article>
            </section>
        @endif

        <section class="wrap entry-grid">
            @foreach (['entry', 'passport', 'customs'] as $key)
                @php $block = $guide[$key]; @endphp
                <article class="entry-card">
                    <p class="eyebrow">{{ $block['title'] }}</p>
                    <p class="entry-card-summary">{{ $block['summary'] }}</p>
                    <ul>
                        @foreach ($block['points'] as $point)
                            <li>{{ $point }}</li>
                        @endforeach
                    </ul>
                    @if ($key === 'passport')
                        <p class="entry-card-cta">
                            <a href="{{ url('/poleznye-ssylki/proverka-pasporta/'.$guide['slug']) }}">Проверить срок паспорта</a>
                        </p>
                    @endif
                </article>
            @endforeach
        </section>

        <section class="wrap entry-split">
            <article class="entry-card">
                <p class="eyebrow">{{ $guide['tourist']['title'] }}</p>
                <ul>
                    @foreach ($guide['tourist']['points'] as $point)
                        <li>{{ $point }}</li>
                    @endforeach
                </ul>
            </article>
            <article class="entry-card is-weather">
                <p class="eyebrow">{{ $guide['weather']['title'] }}</p>
                <p class="entry-card-summary">{{ $guide['weather']['summary'] }}</p>
                <ul>
                    @foreach ($guide['weather']['points'] as $point)
                        <li>{{ $point }}</li>
                    @endforeach
                </ul>
            </article>
        </section>

        <section class="wrap entry-links" aria-label="Официальные ресурсы">
            <div class="entry-links-head">
                <p class="eyebrow">Проверьте перед поездкой</p>
                <h2>Важные ссылки</h2>
            </div>
            <div class="entry-links-grid">
                @foreach ($guide['links'] as $link)
                    <a class="entry-link" href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer">
                        <strong>{{ $link['label'] }}</strong>
                        <span>Открыть ресурс</span>
                    </a>
                @endforeach
            </div>
            <p class="entry-disclaimer">
                Правила въезда и таможни меняются. Сверяйте актуальную информацию по официальным ссылкам и справочнику МИД РФ перед бронированием и вылетом.
            </p>
        </section>

        <section class="wrap entry-more" aria-label="Другие страны">
            <div class="entry-links-head">
                <p class="eyebrow">Ещё гиды</p>
                <h2>Другие направления</h2>
            </div>
            <div class="entry-more-grid">
                @foreach ($guides as $other)
                    @continue($other['slug'] === $guide['slug'])
                    <a class="entry-more-card" href="{{ url('/poleznye-ssylki/'.$other['slug']) }}" style="--entry-accent: {{ $other['accent'] }}">
                        <span class="entry-more-photo" style="background-image: url('{{ $other['cover'] }}')"></span>
                        <strong>{{ $other['name'] }}</strong>
                    </a>
                @endforeach
            </div>
        </section>
    </article>
@endsection
