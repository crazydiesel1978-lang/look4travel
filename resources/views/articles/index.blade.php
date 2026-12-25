@extends('layouts.site')

@php
    $pageNum = max(1, (int) $articles->currentPage());
    $destMeta = match ($destination) {
        'turkey' => [
            'label' => 'про Турцию',
            'h1' => 'Статьи про Турцию',
            'title' => 'Статьи про Турцию: курорты, сезон, all inclusive — Look4travel',
            'description' => 'Гиды Юлии Марковой по Турции: какой курорт выбрать, сезон по месяцам, all inclusive, въезд, цены и практические советы.',
            'og' => '/images/destinations/turkey.jpg',
            'schema' => ['@type' => 'Country', 'name' => 'Турция'],
            'crumb' => ['name' => 'Турция', 'url' => '/stati?destination=turkey'],
        ],
        'vietnam' => [
            'label' => 'про Вьетнам',
            'h1' => 'Статьи про Вьетнам',
            'title' => 'Статьи про Вьетнам: Нячанг, Фукуок, Дананг, сезон — Look4travel',
            'description' => 'Гиды Юлии Марковой по Вьетнаму: курорты, сезон, виза, Нячанг, Фукуок, Дананг и Хойан, еда, цены и практические советы.',
            'og' => '/images/destinations/vietnam.jpg',
            'schema' => ['@type' => 'Country', 'name' => 'Вьетнам'],
            'crumb' => ['name' => 'Вьетнам', 'url' => '/stati?destination=vietnam'],
        ],
        'thailand' => [
            'label' => 'про Таиланд',
            'h1' => 'Статьи про Таиланд',
            'title' => 'Статьи про Таиланд: Пхукет, Паттайя, Самуи, сезон — Look4travel',
            'description' => 'Гиды Юлии Марковой по Таиланду: курорты, сезон, въезд и TDAC, Пхукет, Паттайя, Самуи, Краби, еда, цены и практические советы.',
            'og' => '/images/destinations/thailand.jpg',
            'schema' => ['@type' => 'Country', 'name' => 'Таиланд'],
            'crumb' => ['name' => 'Таиланд', 'url' => '/stati?destination=thailand'],
        ],
        'egypt' => [
            'label' => 'про Египет',
            'h1' => 'Статьи про Египет',
            'title' => 'Статьи про Египет: Хургада, Шарм, Марса-Алам, сезон — Look4travel',
            'description' => 'Гиды Юлии Марковой по Египту: курорты Красного моря, сезон, виза и Sinai stamp, Хургада, Шарм-эль-Шейх, Марса-Алам, Эль-Гуна, еда, цены и практические советы.',
            'og' => '/images/destinations/egypt.jpg',
            'schema' => ['@type' => 'Country', 'name' => 'Египет'],
            'crumb' => ['name' => 'Египет', 'url' => '/stati?destination=egypt'],
        ],
        default => [
            'label' => '',
            'h1' => 'Статьи',
            'title' => 'Статьи о турах и курортах — Look4travel',
            'description' => \App\Support\Seo::pageDescription('stati') ?: 'Статьи Look4travel о турах, курортах и подготовке к поездке.',
            'og' => '/images/destinations/vietnam.jpg',
            'schema' => null,
            'crumb' => null,
        ],
    };
    $title = $pageNum > 1
        ? 'Статьи '.trim($destMeta['label']).' — страница '.$pageNum.' — Look4travel'
        : $destMeta['title'];
    $description = $destMeta['description'];
    if ($pageNum > 1) {
        $description = 'Страница '.$pageNum.'. '.$description;
    }
    $canonical = '/stati'.($destination !== '' ? '?destination='.urlencode($destination) : '').($pageNum > 1 ? ($destination !== '' ? '&' : '?').'page='.$pageNum : '');
    $ogImage = $destMeta['og'];
@endphp

@section('title', trim(preg_replace('/\s+/', ' ', $title)))
@section('meta_description', $description)
@section('canonical', $canonical)
@section('og_image', $ogImage)
@section('robots', 'index,follow,max-image-preview:large,max-snippet:-1')

@section('content')
    <section class="articles-page">
        <div class="articles-hero">
            <div class="wrap articles-hero-inner">
                <p class="eyebrow">Look4travel · Статьи</p>
                <h1>{{ $destMeta['h1'] }}</h1>
                <p class="articles-hero-lead">
                    Гиды Юлии Марковой: курорты, сезон, отели и подготовка к поездке — простым языком, без лишней воды.
                </p>
                <div class="articles-hero-links">
                    <a href="{{ url('/stati') }}" @class(['is-active' => $destination === ''])>Все</a>
                    <a href="{{ url('/stati?destination=turkey') }}" @class(['is-active' => $destination === 'turkey'])>Турция</a>
                    <a href="{{ url('/stati?destination=vietnam') }}" @class(['is-active' => $destination === 'vietnam'])>Вьетнам</a>
                    <a href="{{ url('/stati?destination=thailand') }}" @class(['is-active' => $destination === 'thailand'])>Таиланд</a>
                    <a href="{{ url('/stati?destination=egypt') }}" @class(['is-active' => $destination === 'egypt'])>Египет</a>
                    @if ($destination === 'turkey')
                        <a href="{{ url('/turkey') }}">Страница Турции</a>
                    @elseif ($destination === 'vietnam')
                        <a href="{{ url('/vietnam') }}">Страница Вьетнама</a>
                    @elseif ($destination === 'thailand')
                        <a href="{{ url('/thailand') }}">Страница Таиланда</a>
                    @elseif ($destination === 'egypt')
                        <a href="{{ url('/egypt') }}">Страница Египта</a>
                    @endif
                </div>
            </div>
        </div>

        <div class="wrap articles-wrap">
            @if ($articles->isEmpty())
                <p class="articles-empty">Пока нет опубликованных статей.</p>
            @else
                <div class="articles-grid">
                    @foreach ($articles as $article)
                        <a class="article-card" href="{{ route('articles.show', $article) }}">
                            <span class="article-card-photo" style="background-image: url('{{ $article->seoImage() }}')" role="img" aria-label="{{ $article->title }}"></span>
                            <span class="article-card-copy">
                                <strong>{{ $article->title }}</strong>
                                @if ($article->excerpt)
                                    <em>{{ $article->excerpt }}</em>
                                @endif
                                <span class="article-card-meta">
                                    <span class="article-card-author">
                                        <img src="/images/team/yulia-markova-avatar.jpg?v=2" alt="" width="22" height="22">
                                        Юлия
                                    </span>
                                    @if ($article->published_at)
                                        <time datetime="{{ $article->published_at->toDateString() }}">{{ $article->published_at->translatedFormat('d M Y') }}</time>
                                    @endif
                                    <span>{{ $article->readingMinutes() }} мин</span>
                                </span>
                            </span>
                        </a>
                    @endforeach
                </div>

                @if ($articles->hasPages())
                    <nav class="articles-pager" aria-label="Страницы статей">
                        @if ($articles->onFirstPage())
                            <span class="is-disabled">Назад</span>
                        @else
                            <a href="{{ $articles->previousPageUrl() }}">Назад</a>
                        @endif
                        <span>{{ $articles->currentPage() }} из {{ $articles->lastPage() }}</span>
                        @if ($articles->hasMorePages())
                            <a href="{{ $articles->nextPageUrl() }}">Дальше</a>
                        @else
                            <span class="is-disabled">Дальше</span>
                        @endif
                    </nav>
                @endif
            @endif
        </div>
    </section>
@endsection

@push('jsonld')
    @include('partials.jsonld-breadcrumbs', ['items' => array_values(array_filter([
        ['name' => 'Главная', 'url' => '/'],
        ['name' => 'Статьи', 'url' => '/stati'],
        $destMeta['crumb'],
    ]))])
    @php
        $listItems = [];
        foreach ($articles->items() as $index => $articleItem) {
            $listItems[] = [
                '@type' => 'ListItem',
                'position' => (($articles->currentPage() - 1) * $articles->perPage()) + $index + 1,
                'url' => \App\Support\Seo::canonical('/stati/'.$articleItem->slug),
                'name' => $articleItem->title,
            ];
        }

        $collectionSchema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => trim(preg_replace('/\s+/', ' ', $title)),
            'description' => $description,
            'url' => \App\Support\Seo::canonical($canonical),
            'isPartOf' => [
                '@type' => 'WebSite',
                'name' => 'Look4travel',
                'url' => \App\Support\Seo::canonical('/'),
            ],
            'about' => $destMeta['schema'],
            'mainEntity' => $listItems !== []
                ? [
                    '@type' => 'ItemList',
                    'itemListElement' => $listItems,
                ]
                : null,
        ], fn ($value) => $value !== null && $value !== [] && $value !== '');
    @endphp
    <script type="application/ld+json">{!! json_encode($collectionSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
