@extends('layouts.site')

@php
    use App\Support\Seo;

    $seo = $post->seoInfographic();
    $pageUrl = route('blog.show', $post, false);
    $absoluteUrl = Seo::absolute($pageUrl);
    $image = Seo::absolute($post->seoImage());
    $published = optional($post->posted_at)->toAtomString();
    $modified = optional($post->updated_at ?? $post->posted_at)->toAtomString();
    $relatedPosts = app(\App\Support\BlogDestinationSeo::class)->relatedPosts($post, 3);
    $playableVideoForSchema = $post->playableVideoUrl();

    $faqs = [];
    if (! empty($seo['has_destination'])) {
        if ($seo['why_now'] !== []) {
            $faqs[] = [
                'question' => 'Почему стоит ехать в '.$seo['place'].' в '.$seo['season_label'].'?',
                'answer' => collect($seo['why_now'])->map(fn ($item) => $item['month'].': '.$item['text'])->implode(' '),
            ];
        }
        if ($seo['events'] !== []) {
            $faqs[] = [
                'question' => 'Какие праздники и события ждут в '.$seo['place'].' в '.$seo['season_label'].'?',
                'answer' => collect($seo['events'])->map(fn ($item) => $item['month'].' — '.$item['text'])->implode('; ').'.',
            ];
        }
        foreach ($seo['visit'] ?? [] as $item) {
            $placeName = trim((string) ($item['place'] ?? ''));
            if ($placeName === '') {
                continue;
            }
            $answer = trim((string) ($item['description'] ?? ''));
            if ($answer === '') {
                $answer = $placeName.' — '.trim((string) ($item['why'] ?? ''));
            }
            $faqs[] = [
                'question' => $placeName.' в '.$seo['place'].': что это и стоит ли ехать?',
                'answer' => $answer,
            ];
        }
    }

    $articleImages = array_values(array_unique(array_filter([
        $image,
        ...collect($seo['visit'] ?? [])
            ->pluck('image')
            ->filter()
            ->map(fn ($path) => Seo::absolute((string) $path))
            ->all(),
    ])));

    $keywordParts = array_values(array_filter([
        $seo['place'] ?? null,
        $seo['country'] ?? null,
        $seo['season_label'] ?? null,
        ...collect($seo['visit'] ?? [])->pluck('place')->all(),
        'что посетить',
        'туры',
        'Юлия Маркова',
        'Look4travel',
    ]));

    $articleSchema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        '@id' => $absoluteUrl.'#article',
        'mainEntityOfPage' => [
            '@type' => 'WebPage',
            '@id' => $absoluteUrl,
        ],
        'headline' => $post->seoPageTitle(),
        'description' => $post->seoPageDescription(),
        'image' => $articleImages !== [] ? $articleImages : [$image],
        'datePublished' => $published,
        'dateModified' => $modified,
        'inLanguage' => 'ru-RU',
        'isAccessibleForFree' => true,
        'author' => array_filter([
            '@type' => 'Person',
            'name' => $seo['author']['name'] ?? 'Юлия Маркова',
            'jobTitle' => $seo['author']['role'] ?? 'менеджер Look4travel',
            'description' => $seo['author']['about'] ?? null,
            'image' => Seo::absolute($seo['author']['photo'] ?? '/images/team/markova-yulia.jpg'),
            'worksFor' => [
                '@type' => 'Organization',
                'name' => 'Look4travel',
                'url' => Seo::baseUrl().'/',
            ],
        ], fn ($value) => $value !== null && $value !== ''),
        'publisher' => [
            '@type' => 'Organization',
            'name' => 'Look4travel',
            'logo' => [
                '@type' => 'ImageObject',
                'url' => Seo::absolute((string) config('seo.organization.logo', '/images/logo.png')),
            ],
        ],
        'articleSection' => $seo['place'] ?? 'Блог',
        'keywords' => implode(', ', $keywordParts),
        'about' => ! empty($seo['place'])
            ? [
                '@type' => 'Place',
                'name' => $seo['place'],
                'containedInPlace' => ! empty($seo['country'])
                    ? ['@type' => 'Country', 'name' => $seo['country']]
                    : null,
            ]
            : null,
        'offers' => ! empty($seo['price']['amount'])
            ? [
                '@type' => 'Offer',
                'price' => $seo['price']['amount'],
                'priceCurrency' => (($seo['price']['currency'] ?? '₽') === '$') ? 'USD' : 'RUB',
                'url' => Seo::absolute((string) ($seo['search_url'] ?: $pageUrl)),
                'availability' => 'https://schema.org/InStock',
            ]
            : null,
    ], fn ($value) => $value !== null && $value !== '' && $value !== []);

    if (isset($articleSchema['about']['containedInPlace']) && $articleSchema['about']['containedInPlace'] === null) {
        unset($articleSchema['about']['containedInPlace']);
    }

    $faqSchema = Seo::faqPage($faqs);

    $visitListSchema = null;
    if (! empty($seo['visit'])) {
        $elements = [];
        foreach (array_values($seo['visit']) as $index => $item) {
            $placeName = trim((string) ($item['place'] ?? ''));
            if ($placeName === '') {
                continue;
            }
            $slug = (string) ($item['slug'] ?? ('spot-'.($index + 1)));
            $attraction = array_filter([
                '@type' => 'TouristAttraction',
                '@id' => $absoluteUrl.'#visit-'.$slug,
                'name' => $placeName,
                'description' => trim((string) ($item['description'] ?? $item['why'] ?? '')),
                'image' => filled($item['image'] ?? null) ? Seo::absolute((string) $item['image']) : null,
                'url' => $absoluteUrl.'#visit-'.$slug,
                'touristType' => 'Sightseeing',
                'isAccessibleForFree' => false,
            ], fn ($value) => $value !== null && $value !== '');

            $elements[] = [
                '@type' => 'ListItem',
                'position' => count($elements) + 1,
                'item' => $attraction,
            ];
        }

        if ($elements !== []) {
            $visitListSchema = [
                '@context' => 'https://schema.org',
                '@type' => 'ItemList',
                '@id' => $absoluteUrl.'#visit-list',
                'name' => 'Что посетить в '.($seo['place'] ?? 'направлении'),
                'itemListOrder' => 'https://schema.org/ItemListOrderAscending',
                'numberOfItems' => count($elements),
                'itemListElement' => $elements,
            ];
        }
    }
@endphp

@section('title', $post->seoPageTitle())
@section('meta_description', $post->seoPageDescription())
@section('canonical', $pageUrl)
@section('og_type', 'article')
@section('og_image', $post->seoImage())
@section('robots', 'index,follow,max-image-preview:large,max-snippet:-1')

@section('content')
    @php
        $photos = $post->photos();
        $playableVideo = $post->playableVideoUrl();
        $hasSlider = count($photos) > 1;
    @endphp

    <section class="blog-page blog-show-page">
        <div class="wrap blog-show-wrap">
            <nav class="blog-show-nav" aria-label="Навигация блога">
                <a href="{{ route('blog.index') }}">← К блогу</a>
            </nav>

            <article
                class="blog-show"
                data-blog-post-id="{{ $post->id }}"
                data-blog-view-url="{{ route('blog.view', $post) }}"
                itemscope
                itemtype="https://schema.org/BlogPosting"
            >
                <meta itemprop="headline" content="{{ $post->seoPageTitle() }}">
                <meta itemprop="datePublished" content="{{ $published }}">
                @if ($modified)
                    <meta itemprop="dateModified" content="{{ $modified }}">
                @endif

                <div class="blog-show-grid">
                    <div class="blog-show-media">
                        @if ($playableVideo)
                            <video
                                class="blog-show-video"
                                controls
                                playsinline
                                preload="metadata"
                                @if ($post->video_poster) poster="{{ $post->video_poster }}" @endif
                                src="{{ $playableVideo }}"
                            ></video>
                        @elseif ($post->video_poster)
                            <img class="blog-show-photo" src="{{ $post->video_poster }}" alt="{{ $seo['place'] ?? $post->title() }}">
                        @elseif ($hasSlider)
                            <div class="blog-slider blog-show-slider" data-blog-slider>
                                <div class="blog-slider-track">
                                    @foreach ($photos as $photo)
                                        <img src="{{ $photo }}" alt="{{ $seo['place'] ?? $post->title() }}" @if (! $loop->first) loading="lazy" @endif>
                                    @endforeach
                                </div>
                                <button type="button" class="blog-slider-nav" data-blog-prev aria-label="Предыдущее фото">‹</button>
                                <button type="button" class="blog-slider-nav" data-blog-next aria-label="Следующее фото">›</button>
                                <div class="blog-slider-dots" data-blog-dots>
                                    @foreach ($photos as $photo)
                                        <button type="button" class="@if ($loop->first) is-active @endif" aria-label="Фото {{ $loop->iteration }}"></button>
                                    @endforeach
                                </div>
                                <span class="blog-slider-counter" data-blog-counter>1 / {{ count($photos) }}</span>
                            </div>
                        @elseif ($photos !== [])
                            <img class="blog-show-photo" src="{{ $photos[0] }}" alt="{{ $seo['place'] ?? $post->title() }}">
                        @else
                            <div class="blog-show-media-empty">Look4travel</div>
                        @endif
                    </div>

                    <div class="blog-show-body">
                        <div class="blog-card-meta">
                            @if ($post->postedLabel())
                                <time datetime="{{ optional($post->posted_at)->toIso8601String() }}">{{ $post->postedLabel() }}</time>
                            @endif
                            <span class="blog-card-views" data-blog-views aria-label="{{ $post->viewsLabel() }}">👁 {{ $post->viewsLabel() }}</span>
                        </div>

                        <h1 class="blog-show-title" itemprop="headline">{{ $post->title(120) }}</h1>

                        @if ($post->text)
                            <div class="blog-show-text" itemprop="articleBody">
                                {!! $post->displayHtml() !!}
                            </div>
                        @endif

                        @if ($post->max_url)
                            <a class="blog-card-link" href="{{ $post->max_url }}" target="_blank" rel="noopener">Смотреть в MAX</a>
                        @endif
                    </div>
                </div>

                <section class="blog-seo-infographic" aria-label="Комментарий менеджера Юлии Марковой">
                    <header class="blog-seo-head">
                        <div class="blog-seo-author">
                            <img src="{{ $seo['author']['photo'] }}" alt="{{ $seo['author']['name'] }}" width="72" height="72" loading="lazy">
                            <div>
                                <p class="blog-seo-kicker">Комментарий менеджера</p>
                                <h2>{{ $seo['author']['name'] }}</h2>
                                <p class="blog-seo-sub">{{ $seo['author']['role'] }}@if($seo['place']) · {{ $seo['place'] }}@endif</p>
                            </div>
                        </div>
                        <div class="blog-seo-head-aside">
                            <div class="blog-seo-season" aria-label="Ближайший сезон">
                                <span class="blog-seo-season-label">Ближайшие даты</span>
                                <strong>{{ $seo['season_label'] }}</strong>
                            </div>
                            @if (! empty($seo['price']['label']))
                                <a class="blog-seo-price" href="{{ $seo['search_url'] ?: '#' }}">
                                    <span>Сейчас по ссылке из поста</span>
                                    <strong>{{ $seo['price']['label'] }}</strong>
                                </a>
                            @endif
                        </div>
                    </header>

                    <p class="blog-seo-about">{{ $seo['about'] }}</p>

                    @if ($seo['has_destination'])
                        <div class="blog-seo-grid">
                            <article class="blog-seo-card is-why">
                                <div class="blog-seo-card-top">
                                    <span class="blog-seo-icon" aria-hidden="true">01</span>
                                    <h3>Почему ехать сейчас</h3>
                                </div>
                                @if ($seo['why_now'] !== [])
                                    <ul class="blog-seo-list">
                                        @foreach ($seo['why_now'] as $item)
                                            <li>
                                                <span class="blog-seo-chip">{{ $item['month'] }}</span>
                                                <p>{{ $item['text'] }}</p>
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <p class="blog-seo-fallback">Я советую фиксировать даты заранее — так проще взять хороший отель без спешки.</p>
                                @endif
                            </article>

                            <article class="blog-seo-card is-events">
                                <div class="blog-seo-card-top">
                                    <span class="blog-seo-icon" aria-hidden="true">02</span>
                                    <h3>Праздники и события</h3>
                                </div>
                                @if ($seo['events'] !== [])
                                    <ul class="blog-seo-list">
                                        @foreach ($seo['events'] as $item)
                                            <li>
                                                <span class="blog-seo-chip">{{ $item['month'] }}</span>
                                                <p>{{ $item['text'] }}</p>
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <p class="blog-seo-fallback">В эти месяцы можно спокойно строить поездку вокруг пляжа и лёгких экскурсий.</p>
                                @endif
                            </article>

                            <article class="blog-seo-card is-visit">
                                <div class="blog-seo-card-top">
                                    <span class="blog-seo-icon" aria-hidden="true">03</span>
                                    <h3>Что посетить</h3>
                                </div>
                                @if ($seo['visit'] !== [])
                                    <ol class="blog-seo-visit">
                                        @foreach ($seo['visit'] as $item)
                                            <li>
                                                <button
                                                    type="button"
                                                    id="visit-{{ $item['slug'] }}"
                                                    class="blog-seo-visit-trigger"
                                                    data-visit-open
                                                    data-visit-title="{{ $item['place'] }}"
                                                    data-visit-why="{{ $item['why'] }}"
                                                    data-visit-description="{{ $item['description'] }}"
                                                    data-visit-image="{{ $item['image'] ?? '' }}"
                                                    aria-haspopup="dialog"
                                                >
                                                    <strong>{{ $item['place'] }}</strong>
                                                    <span>{{ $item['why'] }}</span>
                                                </button>
                                            </li>
                                        @endforeach
                                    </ol>
                                @else
                                    <p class="blog-seo-fallback">Я обычно добавляю 1–2 must-see рядом с отелем — поездка получается насыщеннее.</p>
                                @endif
                            </article>
                        </div>

                        <div class="blog-seo-grid is-two">
                            <article class="blog-seo-card is-suits">
                                <div class="blog-seo-card-top">
                                    <span class="blog-seo-icon" aria-hidden="true">04</span>
                                    <h3>Кому подходит</h3>
                                </div>
                                <ul class="blog-seo-bullets">
                                    @foreach ($seo['suits'] as $item)
                                        <li>{{ $item }}</li>
                                    @endforeach
                                </ul>
                            </article>
                            <article class="blog-seo-card is-pitfalls">
                                <div class="blog-seo-card-top">
                                    <span class="blog-seo-icon" aria-hidden="true">05</span>
                                    <h3>На что смотреть</h3>
                                </div>
                                <ul class="blog-seo-bullets">
                                    @foreach ($seo['pitfalls'] as $item)
                                        <li>{{ $item }}</li>
                                    @endforeach
                                </ul>
                            </article>
                        </div>
                    @endif

                    <footer class="blog-seo-cta">
                        <div class="blog-seo-cta-author">
                            <img src="{{ $seo['author']['photo'] }}" alt="{{ $seo['author']['name'] ?? 'Юлия Маркова' }}" width="48" height="48" loading="lazy">
                            <p>{{ $seo['cta'] }}</p>
                        </div>
                        <a href="{{ $seo['cta_url'] ?? url('/') }}">{{ ! empty($seo['price']) ? 'Смотреть цены' : 'Подобрать тур' }}</a>
                    </footer>
                </section>

                @if (! empty($seo['page']) || ! empty($seo['entry_guide']) || $relatedPosts->isNotEmpty())
                    <nav class="blog-related" aria-label="Связанные материалы">
                        @if (! empty($seo['page']) || ! empty($seo['entry_guide']))
                            <div class="blog-related-links">
                                @if (! empty($seo['page']))
                                    <a class="blog-related-chip" href="{{ url($seo['page']) }}">Туры: {{ $seo['place'] ?? 'направление' }}</a>
                                @endif
                                @if (! empty($seo['entry_guide']))
                                    <a class="blog-related-chip" href="{{ url($seo['entry_guide']) }}">Въезд и документы</a>
                                @endif
                            </div>
                        @endif

                        @if ($relatedPosts->isNotEmpty())
                            <div class="blog-related-posts">
                                <h2>Похожие заметки</h2>
                                <ul>
                                    @foreach ($relatedPosts as $related)
                                        <li>
                                            <a href="{{ route('blog.show', $related) }}">{{ $related->title(90) }}</a>
                                            @if ($related->postedLabel())
                                                <time datetime="{{ optional($related->posted_at)->toIso8601String() }}">{{ $related->postedLabel() }}</time>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </nav>
                @endif

                <dialog class="blog-visit-modal" id="blog-visit-modal" aria-labelledby="blog-visit-modal-title">
                    <div class="blog-visit-modal-bar">
                        <p id="blog-visit-modal-title"></p>
                        <button type="button" data-visit-close aria-label="Закрыть">✕</button>
                    </div>
                    <div class="blog-visit-modal-media" data-visit-media hidden>
                        <img src="" alt="" data-visit-image width="960" height="640" loading="lazy">
                    </div>
                    <div class="blog-visit-modal-body">
                        <p class="blog-visit-modal-why" data-visit-why></p>
                        <p data-visit-description></p>
                    </div>
                </dialog>
            </article>
        </div>
    </section>
@endsection

@push('head')
    @if ($published)
        <meta property="article:published_time" content="{{ $published }}">
    @endif
    @if ($modified)
        <meta property="article:modified_time" content="{{ $modified }}">
    @endif
    <meta property="article:section" content="{{ $seo['place'] ?? 'Блог' }}">
    @if (! empty($seo['place']))
        <meta property="article:tag" content="{{ $seo['place'] }}">
    @endif
    @if (! empty($seo['country']) && ($seo['country'] ?? null) !== ($seo['place'] ?? null))
        <meta property="article:tag" content="{{ $seo['country'] }}">
    @endif
    @foreach (($seo['visit'] ?? []) as $visitTag)
        @if (! empty($visitTag['place']))
            <meta property="article:tag" content="{{ $visitTag['place'] }}">
        @endif
    @endforeach
@endpush

@push('jsonld')
    @include('partials.jsonld-breadcrumbs', ['items' => [
        ['name' => 'Главная', 'url' => '/'],
        ['name' => 'Блог', 'url' => '/blog'],
        ['name' => $seo['place'] ?? $post->title(60), 'url' => $pageUrl],
    ]])
    <script type="application/ld+json">{!! json_encode($articleSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @if ($faqSchema)
        <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
    @if ($visitListSchema)
        <script type="application/ld+json">{!! json_encode($visitListSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
    @if ($playableVideoForSchema)
        @php
            $videoSchema = array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'VideoObject',
                '@id' => $absoluteUrl.'#video',
                'name' => $post->seoPageTitle(),
                'description' => $post->seoPageDescription(),
                'thumbnailUrl' => array_values(array_filter([
                    filled($post->video_poster) ? Seo::absolute((string) $post->video_poster) : null,
                    $image,
                ])),
                'contentUrl' => Seo::absolute($playableVideoForSchema),
                'uploadDate' => $published,
                'inLanguage' => 'ru-RU',
            ], fn ($value) => $value !== null && $value !== '' && $value !== []);
        @endphp
        <script type="application/ld+json">{!! json_encode($videoSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
@endpush

@push('scripts')
    @include('blog.slider-script')
    <script>
        (() => {
            const dialog = document.querySelector('#blog-visit-modal');
            if (!dialog) return;

            const titleEl = dialog.querySelector('#blog-visit-modal-title');
            const whyEl = dialog.querySelector('[data-visit-why]');
            const descEl = dialog.querySelector('[data-visit-description]');
            const mediaEl = dialog.querySelector('[data-visit-media]');
            const imgEl = dialog.querySelector('[data-visit-image]');
            const closeBtn = dialog.querySelector('[data-visit-close]');

            const open = (btn) => {
                const title = btn.getAttribute('data-visit-title') || '';
                const why = btn.getAttribute('data-visit-why') || '';
                const description = btn.getAttribute('data-visit-description') || why;
                const image = btn.getAttribute('data-visit-image') || '';

                titleEl.textContent = title;
                whyEl.textContent = why;
                descEl.textContent = description;

                if (image) {
                    imgEl.src = image;
                    imgEl.alt = title;
                    mediaEl.hidden = false;
                } else {
                    imgEl.removeAttribute('src');
                    imgEl.alt = '';
                    mediaEl.hidden = true;
                }

                if (typeof dialog.showModal === 'function') {
                    dialog.showModal();
                } else {
                    dialog.setAttribute('open', '');
                }
            };

            const close = () => {
                if (typeof dialog.close === 'function') {
                    dialog.close();
                } else {
                    dialog.removeAttribute('open');
                }
            };

            document.querySelectorAll('[data-visit-open]').forEach((btn) => {
                btn.addEventListener('click', () => open(btn));
            });

            closeBtn?.addEventListener('click', close);
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) close();
            });

            const hash = window.location.hash.replace(/^#/, '');
            if (hash.startsWith('visit-')) {
                const target = document.getElementById(hash);
                if (target) {
                    open(target);
                }
            }
        })();
    </script>
@endpush
