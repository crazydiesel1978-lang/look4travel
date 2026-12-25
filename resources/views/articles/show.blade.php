@extends('layouts.site')

@php
    $pagePath = '/stati/'.$article->slug;
    $pageTitle = $article->seoPageTitle();
    $pageDescription = $article->seoPageDescription();
    $pageImage = $article->seoImage();
    $published = optional($article->published_at)->toAtomString();
    $modified = optional($article->updated_at ?? $article->published_at)->toAtomString();
    $sectionLabel = match ($article->destination) {
        'turkey' => 'Турция',
        'vietnam' => 'Вьетнам',
        'thailand' => 'Таиланд',
        'egypt' => 'Египет',
        default => 'Статьи',
    };
    $destinationHref = filled($article->destination) ? '/'.ltrim((string) $article->destination, '/') : null;
    $destinationFilter = filled($article->destination) ? '/stati?destination='.urlencode((string) $article->destination) : null;
    $entryGuideHref = filled($article->destination) ? '/poleznye-ssylki/'.ltrim((string) $article->destination, '/') : null;
    $keywords = $article->seoKeywords();
    $faqs = $article->faqItems();
@endphp

@section('title', $pageTitle)
@section('meta_description', $pageDescription)
@section('canonical', $pagePath)
@section('og_type', 'article')
@section('og_image', $pageImage)
@section('robots', 'index,follow,max-image-preview:large,max-snippet:-1')

@section('content')
    <article class="article-show" itemscope itemtype="https://schema.org/Article">
        <meta itemprop="headline" content="{{ $pageTitle }}">
        <meta itemprop="description" content="{{ $pageDescription }}">
        <meta itemprop="image" content="{{ \App\Support\Seo::absolute($pageImage) }}">
        <meta itemprop="mainEntityOfPage" content="{{ \App\Support\Seo::canonical($pagePath) }}">
        @if ($published)
            <meta itemprop="datePublished" content="{{ $published }}">
        @endif
        @if ($modified)
            <meta itemprop="dateModified" content="{{ $modified }}">
        @endif

        <header class="article-show-hero" @if($article->cover) style="--article-hero-image: url('{{ $article->cover }}')" @endif>
            <div class="article-show-hero-photo" aria-hidden="true"></div>
            <div class="article-show-hero-shade" aria-hidden="true"></div>
            <div class="wrap article-show-hero-inner">
                <p class="eyebrow">
                    <a href="{{ url('/stati') }}">Статьи</a>
                    @if ($destinationFilter && $sectionLabel !== 'Статьи')
                        · <a href="{{ url($destinationFilter) }}">{{ $sectionLabel }}</a>
                    @endif
                </p>
                <h1 itemprop="name">{{ $article->title }}</h1>
                @if ($article->excerpt)
                    <p class="article-show-lead">{{ $article->excerpt }}</p>
                @endif
                <div class="article-show-meta">
                    <span class="article-show-author" itemprop="author" itemscope itemtype="https://schema.org/Person">
                        <img src="/images/team/yulia-markova-avatar.jpg?v=2" alt="Юлия Маркова" width="40" height="40" itemprop="image">
                        <span itemprop="name">Юлия Маркова</span>
                    </span>
                    @if ($article->published_at)
                        <time datetime="{{ $article->published_at->toIso8601String() }}">{{ $article->published_at->translatedFormat('d M Y') }}</time>
                    @endif
                    <span>{{ $article->readingMinutes() }} мин чтения</span>
                </div>
            </div>
        </header>

        <div class="wrap article-show-layout">
            <div class="article-show-body" itemprop="articleBody">
                {!! $article->htmlBody() !!}
            </div>

            <aside class="article-show-aside">
                <div class="article-aside-author">
                    <img src="/images/team/yulia-markova-avatar.jpg?v=2" alt="Юлия Маркова" width="72" height="72">
                    <div>
                        <strong>Юлия Маркова</strong>
                        <span>Менеджер Look4travel. Пишу как есть — с поездок, из отелей и из переписки с туристами.</span>
                    </div>
                </div>
                @if ($destinationHref && $sectionLabel !== 'Статьи')
                    <a class="article-aside-card" href="{{ url($destinationHref) }}">
                        <strong>Туры: {{ $sectionLabel }}</strong>
                        <span>Курорты, поиск и подбор с менеджером Look4travel</span>
                    </a>
                @endif
                @if ($entryGuideHref && $sectionLabel !== 'Статьи')
                    <a class="article-aside-card" href="{{ url($entryGuideHref) }}">
                        <strong>Въезд: {{ $sectionLabel }}</strong>
                        <span>Сроки, паспорт и чеклист для граждан РФ</span>
                    </a>
                @endif
                <a class="article-aside-card is-cta" href="{{ url(($destinationHref ?: '/').'#help') }}">
                    <strong>Подобрать тур</strong>
                    <span>Напишите даты и состав — предложим варианты</span>
                </a>
            </aside>
        </div>

        @if ($related->isNotEmpty())
            <section class="wrap article-related">
                <h2>Читайте также</h2>
                <div class="articles-grid is-compact">
                    @foreach ($related as $item)
                        <a class="article-card" href="{{ route('articles.show', $item) }}">
                            <span class="article-card-photo" style="background-image: url('{{ $item->seoImage() }}')"></span>
                            <span class="article-card-copy">
                                <strong>{{ $item->title }}</strong>
                                @if ($item->excerpt)
                                    <em>{{ \Illuminate\Support\Str::limit($item->excerpt, 110) }}</em>
                                @endif
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </article>
@endsection

@push('head')
    @if ($published)
        <meta property="article:published_time" content="{{ $published }}">
    @endif
    @if ($modified)
        <meta property="article:modified_time" content="{{ $modified }}">
    @endif
    <meta property="article:section" content="{{ $sectionLabel }}">
    <meta property="article:author" content="Юлия Маркова">
    @foreach ($keywords as $tag)
        <meta property="article:tag" content="{{ $tag }}">
    @endforeach
@endpush

@push('jsonld')
    @include('partials.jsonld-breadcrumbs', ['items' => array_values(array_filter([
        ['name' => 'Главная', 'url' => '/'],
        ['name' => 'Статьи', 'url' => '/stati'],
        ($destinationFilter && $sectionLabel !== 'Статьи')
            ? ['name' => $sectionLabel, 'url' => $destinationFilter]
            : null,
        ['name' => $article->title, 'url' => $pagePath],
    ]))])
    @php
        $articleSchema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $article->title,
            'description' => $pageDescription,
            'inLanguage' => 'ru-RU',
            'datePublished' => $published,
            'dateModified' => $modified,
            'wordCount' => max(1, (int) round(mb_strlen(strip_tags($article->htmlBody())) / 6)),
            'keywords' => implode(', ', $keywords),
            'articleSection' => $sectionLabel,
            'author' => [
                '@type' => 'Person',
                'name' => 'Юлия Маркова',
                'jobTitle' => 'менеджер Look4travel',
                'image' => \App\Support\Seo::absolute('/images/team/markova-yulia.jpg'),
                'url' => \App\Support\Seo::canonical('/about'),
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => 'Look4travel',
                'url' => \App\Support\Seo::canonical('/'),
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => \App\Support\Seo::absolute((string) config('seo.organization.logo', '/images/logo.png')),
                ],
            ],
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => \App\Support\Seo::canonical($pagePath),
            ],
            'image' => [
                '@type' => 'ImageObject',
                'url' => \App\Support\Seo::absolute($pageImage),
            ],
            'about' => in_array($article->destination, ['turkey', 'vietnam', 'thailand', 'egypt'], true)
                ? [
                    '@type' => 'TouristDestination',
                    'name' => $sectionLabel,
                    'containedInPlace' => ['@type' => 'Country', 'name' => $sectionLabel],
                ]
                : null,
        ], fn ($value) => $value !== null && $value !== '' && $value !== []);

        $faqSchema = \App\Support\Seo::faqPage($faqs);
    @endphp
    <script type="application/ld+json">{!! json_encode($articleSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @if ($faqSchema)
        <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
@endpush
