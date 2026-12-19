@php
    use App\Models\Article;
    use App\Models\Tour;
    use App\Support\BlogDestinationSeo;
    use App\Support\Seo;

    $destination = config('destinations.'.$slug);
    $destinationBlogPosts = app(BlogDestinationSeo::class)->postsForSiteSlug((string) $slug, 6);
    $destinationEntryGuide = app(BlogDestinationSeo::class)->entryGuideForSiteSlug((string) $slug);
    $destinationArticles = Article::query()
        ->published()
        ->forDestination((string) $slug)
        ->orderBy('sort_order')
        ->orderByDesc('published_at')
        ->limit(6)
        ->get();
    $fromPriceLabel = null;
    if ($destination) {
        $country = (string) ($destination['country'] ?? $destination['title'] ?? '');
        if ($country !== '') {
            $bestRub = null;
            $bestOffer = null;
            foreach (Tour::query()->with('prices')->where('country', 'like', '%'.$country.'%')->get() as $tour) {
                $offer = $tour->lowestOffer();
                if ($offer === null) {
                    continue;
                }
                $rubApprox = $offer['currency'] === 'RUB'
                    ? $offer['amount']
                    : (int) round($offer['amount'] * 90);
                if ($bestRub === null || $rubApprox < $bestRub) {
                    $bestRub = $rubApprox;
                    $bestOffer = $offer;
                }
            }
            if ($bestOffer !== null) {
                $fromPriceLabel = 'от '.Tour::formatMoney($bestOffer['amount'], $bestOffer['currency']);
            }
        }
    }
@endphp

@if ($destination)
    <article class="destination-page" style="--dest-accent: {{ $destination['accent'] }}">
        <section class="destination-hero" style="--destination-hero-image: url('{{ $destination['image'] }}')">
            <div class="destination-hero-photo" aria-hidden="true"></div>
            <div class="destination-hero-shade" aria-hidden="true"></div>
            <div class="wrap destination-hero-inner">
                <p class="eyebrow">Look4travel · Направления</p>
                <h1>{{ $destination['h1'] ?? ($destination['title'].': '.$destination['tagline']) }}</h1>
                <p class="destination-hero-tagline">{{ $destination['tagline'] }}</p>
                <p class="destination-hero-lead">{{ $destination['lead'] }}</p>
                @if (! empty($destination['intro']))
                    <div class="destination-intro">
                        <p><strong>Кому подходит.</strong> {{ $destination['intro']['who'] ?? '' }}</p>
                        <p><strong>Когда ехать.</strong> {{ $destination['intro']['when'] ?? '' }}</p>
                        <p>
                            <strong>Цена.</strong>
                            @if ($fromPriceLabel)
                                Актуальные предложения {{ $fromPriceLabel }}.
                            @endif
                            {{ $destination['intro']['price'] ?? '' }}
                        </p>
                    </div>
                @endif
                <div class="destination-hero-actions">
                    <a class="destination-btn is-primary" href="#help">Подобрать тур</a>
                    <a class="destination-btn is-ghost" href="{{ url('/contakt') }}">Связаться</a>
                </div>
            </div>
        </section>

        <section class="destination-highlights wrap">
            @foreach ($destination['highlights'] as $item)
                <div class="destination-highlight">
                    <strong>{{ $item['title'] }}</strong>
                    <span>{{ $item['text'] }}</span>
                </div>
            @endforeach
        </section>

        @if ($slug === 'kitaj')
            @include('partials.tour-cards', [
                'tours' => $chinaTours ?? collect(),
                'heading' => 'Туры по Китаю',
                'sortable' => true,
                'sort' => $tourSort ?? \App\Support\TourListSorter::DEFAULT,
            ])
        @endif

        @if (! empty($destination['promos']))
            <section class="destination-promos wrap">
                @foreach ($destination['promos'] as $promo)
                    <a class="destination-promo" href="{{ url($promo['url']) }}">
                        <span class="destination-promo-photo" style="background-image: url('{{ $promo['image'] }}')"></span>
                        <span class="destination-promo-shade" aria-hidden="true"></span>
                        <span class="destination-promo-copy">
                            <strong>{{ $promo['title'] }}</strong>
                            <em>{{ $promo['text'] }}</em>
                            <span class="destination-promo-cta">{{ $promo['cta'] ?? 'Открыть' }}</span>
                        </span>
                    </a>
                @endforeach
            </section>
        @endif

        @if (! empty($destination['faqs']))
            <section class="destination-faq wrap" aria-labelledby="destination-faq-title">
                <div class="destination-faq-head">
                    <p class="eyebrow">Вопросы</p>
                    <h2 id="destination-faq-title">Частые вопросы про {{ $destination['title'] }}</h2>
                </div>
                <div class="gift-faq-list">
                    @foreach ($destination['faqs'] as $faq)
                        <details>
                            <summary>{{ $faq['question'] }}</summary>
                            <p>{{ $faq['answer'] }}</p>
                        </details>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="destination-help wrap" id="help">
            <div class="destination-help-panel">
                @if (! empty($destination['tv_module']))
                    <div class="destination-search-head">
                        <h2>Поиск {{ $destination['help'] ?? ('туров: '.$destination['title']) }}</h2>
                        <p>Укажите даты и параметры — виджет покажет актуальные предложения.</p>
                    </div>
                    <div class="destination-widget">
                        <div class="tv-search-form tv-moduleid-{{ $destination['tv_module'] }}"></div>
                    </div>
                @endif
                @include('partials.live-pickers')
                @include('partials.tourvisor-callback', ['context' => $destination['help']])
            </div>
        </section>

        @if ($destinationArticles->isNotEmpty())
            @php
                $destinationAbout = $destination['title_about'] ?? $destination['title'];
            @endphp
            <section class="destination-articles wrap" aria-labelledby="destination-articles-title">
                <div class="destination-articles-head">
                    <p class="eyebrow">Статьи</p>
                    <h2 id="destination-articles-title">Гиды и статьи про {{ $destinationAbout }}</h2>
                    <p>
                        <a href="{{ url('/stati?destination='.$slug) }}">Все статьи про {{ $destinationAbout }}</a>
                    </p>
                </div>
                <div class="articles-grid is-compact">
                    @foreach ($destinationArticles as $article)
                        <a class="article-card" href="{{ route('articles.show', $article) }}">
                            <span class="article-card-photo" style="background-image: url('{{ $article->cover ?: $destination['image'] }}')"></span>
                            <span class="article-card-copy">
                                <strong>{{ $article->title }}</strong>
                                @if ($article->excerpt)
                                    <em>{{ \Illuminate\Support\Str::limit($article->excerpt, 120) }}</em>
                                @endif
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($destinationEntryGuide || $destinationBlogPosts->isNotEmpty())
            <section class="destination-blog wrap" aria-labelledby="destination-blog-title">
                <div class="destination-blog-head">
                    <p class="eyebrow">Блог</p>
                    <h2 id="destination-blog-title">Читать в блоге про {{ $destination['title'] }}</h2>
                    @if ($destinationEntryGuide)
                        <p class="destination-blog-guide">
                            <a href="{{ url($destinationEntryGuide) }}">Въезд и документы для граждан РФ</a>
                        </p>
                    @endif
                </div>
                @if ($destinationBlogPosts->isNotEmpty())
                    <ul class="destination-blog-list">
                        @foreach ($destinationBlogPosts as $blogPost)
                            <li>
                                <a href="{{ route('blog.show', $blogPost) }}">{{ $blogPost->title(100) }}</a>
                                @if ($blogPost->postedLabel())
                                    <time datetime="{{ optional($blogPost->posted_at)->toIso8601String() }}">{{ $blogPost->postedLabel() }}</time>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    <p class="destination-blog-more">
                        <a href="{{ url('/blog') }}">Весь блог Look4travel</a>
                    </p>
                @endif
            </section>
        @endif

        <section class="destination-more wrap">
            <h2>Другие направления</h2>
            <div class="destination-more-list">
                @foreach (config('destinations') as $otherSlug => $other)
                    @if ($otherSlug !== $slug)
                        <a href="{{ url('/'.$otherSlug) }}">{{ $other['title'] }}</a>
                    @endif
                @endforeach
            </div>
        </section>

        @if ($slug === 'egypt')
            @include('pages.partials.egypt-seo')
        @endif

        @if ($slug === 'maldives')
            @include('pages.partials.maldives-seo')
        @endif

        @if ($slug === 'vietnam')
            @include('pages.partials.vietnam-seo')
        @endif

        @if ($slug === 'thailand')
            @include('pages.partials.thailand-seo')
        @endif

        @if ($slug === 'kitaj')
            @include('pages.partials.china-seo')
        @endif

        @if ($slug === 'tanzania')
            @include('pages.partials.tanzania-seo')
        @endif

        @if ($slug === 'indonesia')
            @include('pages.partials.indonesia-seo')
        @endif

        @if ($slug === 'sri-lanka')
            @include('pages.partials.sri-lanka-seo')
        @endif

        @if ($slug === 'seychelles')
            @include('pages.partials.seychelles-seo')
        @endif

        @if ($slug === 'mauritius')
            @include('pages.partials.mauritius-seo')
        @endif

        @if ($slug === 'qatar')
            @include('pages.partials.qatar-seo')
        @endif

        @if ($slug === 'turkey')
            @include('pages.partials.turkey-seo')
        @endif
    </article>
@endif
