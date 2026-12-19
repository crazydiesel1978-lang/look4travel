@extends('layouts.site')

@php
    use App\Support\ConcertCatalog;
    use App\Support\Seo;

    $seoTitle = 'Концерты и шоу за рубежом — билеты и событийные туры | Look4travel';
    $seoDescription = Seo::pageDescription('koncerty-i-shou')
        ?: 'Концерты, шоу, Формула-1 и спортивные события за рубежом: билеты, даты, схемы зала и цены. Подбор и оформление с Look4travel.';
    $seoImage = collect($events)->pluck('hero_image')->filter()->first() ?: '/images/logo.png';
@endphp

@section('title', $seoTitle)
@section('meta_description', $seoDescription)
@section('canonical', '/koncerty-i-shou')
@section('og_type', 'website')
@section('og_image', $seoImage)

@push('jsonld')
    @include('partials.jsonld-breadcrumbs', ['items' => [
        ['name' => 'Главная', 'url' => '/'],
        ['name' => 'Концерты и шоу', 'url' => '/koncerty-i-shou'],
    ]])
    @php
        $collectionSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => 'Концерты и шоу',
            'description' => Seo::truncate($seoDescription, 180),
            'url' => Seo::canonical('/koncerty-i-shou'),
            'isPartOf' => [
                '@type' => 'WebSite',
                'name' => 'Look4travel',
                'url' => Seo::baseUrl().'/',
            ],
            'about' => [
                '@type' => 'Thing',
                'name' => 'Событийный туризм',
            ],
        ];
        $itemListSchema = ConcertCatalog::itemListSchema($events);
    @endphp
    <script type="application/ld+json">{!! json_encode($collectionSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <script type="application/ld+json">{!! json_encode($itemListSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush

@section('content')
<section class="concerts-hub">
    <div class="wrap concerts-hub__intro">
        <nav class="concert-breadcrumbs" aria-label="Хлебные крошки">
            <a href="/">Главная</a>
            <span>/</span>
            <span>Концерты и шоу</span>
        </nav>
        <p class="eyebrow">Событийный туризм</p>
        <h1>Концерты и шоу</h1>
        <p class="concerts-hub__lead">
            Билеты и пакеты на концерты, шоу, гонки и матчи за границей. Ниже — актуальные события с датами, площадками, схемами и ценами по секторам.
            Нужен перелёт, отель или VIP — добавим к заявке.
        </p>
    </div>

    <div class="wrap concerts-grid">
        @foreach ($events as $event)
            <a class="concert-card" href="{{ route('concerts.show', $event['slug']) }}">
                <div class="concert-card__media">
                    <img
                        src="{{ $event['hero_image'] }}"
                        alt="{{ $event['title'] }} — {{ $event['dates'] ?: 'событие' }}{{ filled($event['venue'] ?? null) ? ', '.$event['venue'] : '' }}"
                        loading="lazy"
                        width="640"
                        height="360"
                    >
                    @if (filled($event['category'] ?? null))
                        <span class="concert-card__badge">{{ $event['category'] }}</span>
                    @endif
                </div>
                <div class="concert-card__body">
                    @if (filled($event['dates'] ?? null))
                        <p class="concert-card__dates">{{ $event['dates'] }}</p>
                    @endif
                    <h2>{{ $event['title'] }}</h2>
                    @if (filled($event['venue'] ?? null))
                        <p class="concert-card__venue">{{ $event['venue'] }}</p>
                    @elseif (filled($event['location'] ?? null))
                        <p class="concert-card__venue">{{ $event['location'] }}</p>
                    @endif
                    <p class="concert-card__summary">{{ \Illuminate\Support\Str::limit(strip_tags((string) ($event['summary'] ?: $event['about'])), 140) }}</p>
                    <div class="concert-card__foot">
                        <span class="concert-card__price">{{ $event['price_from'] ?: 'Цена по запросу' }}</span>
                        <span class="concert-card__more">Подробнее →</span>
                    </div>
                </div>
            </a>
        @endforeach
    </div>
</section>
@endsection
