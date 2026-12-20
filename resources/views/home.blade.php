@extends('layouts.site')

@section('title', 'Look4travel — туры и круизы из России')
@section('meta_description', 'Подбор туров и круизов онлайн: Турция, Китай, Египет, Вьетнам, Таиланд, Мальдивы и Россия. Актуальные даты, цены «от» и заявка менеджеру Look4travel.')
@section('canonical', '/')
@section('og_type', 'website')

@section('content')
    <h1 class="visually-hidden">Туры и круизы из России</h1>
    @php $slideOpen = false; @endphp
    <section class="hero" data-hero>
        <div class="hero-slides">
            @foreach ($upcomingTours as $tour)
                @php
                    $images = $tour->heroImages();
                    $image = $images[0] ?? '/images/banner-default.jpg';
                    $sides = array_slice($images, 1, 2);
                @endphp
                <div class="hero-slide @if (! $slideOpen) is-active @endif" data-hero-slide>
                    @php $slideOpen = true; @endphp
                    <div class="hero-collage" aria-hidden="true">
                        <span class="hero-tile hero-tile-main" style="background-image: url('{{ $image }}')"></span>
                        @foreach ($sides as $side)
                            <span class="hero-tile" style="background-image: url('{{ $side }}')"></span>
                        @endforeach
                    </div>
                    <div class="hero-shade">
                        <div class="wrap hero-copy hero-copy-tour">
                            @if ($tour->country)
                                <p class="eyebrow">{{ $tour->country }}</p>
                            @endif
                            <h2 @class(['is-long' => mb_strlen($tour->title) > 40])>{{ $tour->title }}</h2>
                            @if ($tour->route)
                                <p class="hero-route">{{ str_replace(' - ', ' — ', $tour->route) }}</p>
                            @endif
                            <p class="hero-meta">
                                @if ($tour->nextOffer('USD') || $tour->nextOffer('RUB'))
                                    <b class="money" data-usd="{{ $tour->nextOffer('USD') }}" data-rub="{{ $tour->nextOffer('RUB') }}">{{ $tour->nextOffer($tour->pricedIn()) ?: $tour->fromPriceLabel() }}</b>
                                @endif
                                @if ($departure = $tour->nextDeparture())
                                    <span>заезд {{ $departure->format('d.m.Y') }}</span>
                                @endif
                            </p>
                            <div class="hero-actions">
                                <a class="hero-link" href="{{ route('tours.show', $tour) }}">Подробнее</a>
                                <button
                                    class="hero-link is-order"
                                    type="button"
                                    data-tour-order-open
                                    data-order-heading="Заказать тур"
                                    data-tour-title="{{ $tour->title }}"
                                    data-order-url="{{ route('tours.order', $tour) }}"
                                >Заказать</button>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
            @forelse ($banners as $banner)
                @php
                    $image = $banner->imageUrl() ?: '/images/banner-default.jpg';
                    $sides = array_slice($banner->galleryUrls(), 0, 2);
                @endphp
                <div class="hero-slide @if (! $slideOpen) is-active @endif" data-hero-slide>
                    @php $slideOpen = true; @endphp
                    <div class="hero-collage" aria-hidden="true">
                        <span class="hero-tile hero-tile-main" style="background-image: url('{{ $image }}')"></span>
                        @foreach ($sides as $side)
                            <span class="hero-tile" style="background-image: url('{{ $side }}')"></span>
                        @endforeach
                    </div>
                    <div class="hero-shade">
                        <div class="wrap hero-copy">
                            @if ($banner->eyebrow)
                                <p class="eyebrow">{{ $banner->eyebrow }}</p>
                            @endif
                            <h2>{{ $banner->title ?: 'Ищем туры' }}</h2>
                            @if ($banner->subtitle)
                                <p class="lead">{{ $banner->subtitle }}</p>
                            @endif
                            @if ($banner->link_url)
                                <a class="hero-link" href="{{ $banner->link_url }}" target="_blank" rel="noopener">{{ $banner->link_label ?: 'Подробнее' }}</a>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                @if (! $slideOpen)
                    <div class="hero-slide is-active" data-hero-slide>
                        <div class="hero-collage" aria-hidden="true">
                            <span class="hero-tile hero-tile-main" style="background-image: url('/images/banner-default.jpg')"></span>
                        </div>
                        <div class="hero-shade">
                            <div class="wrap hero-copy">
                                <h2>Ищем туры</h2>
                            </div>
                        </div>
                    </div>
                @endif
            @endforelse
        </div>
        @if ($upcomingTours->count() + $banners->count() > 1)
            <div class="hero-dots">
                @foreach ($upcomingTours as $tour)
                    <button class="@if ($loop->first) is-active @endif" type="button" data-hero-dot aria-label="{{ $tour->title }}"></button>
                @endforeach
                @foreach ($banners as $banner)
                    <button class="@if ($upcomingTours->isEmpty() && $loop->first) is-active @endif" type="button" data-hero-dot aria-label="{{ $banner->title ?: 'Баннер' }}"></button>
                @endforeach
            </div>
        @endif
    </section>

    <section class="search-wrap">
        <div class="wrap">
            <div class="search-card">
                <h2>Поиск <span>тура</span></h2>
                @include('partials.live-pickers')
                <div class="tv-search-form tv-moduleid-9978619"></div>
                @include('partials.tourvisor-callback', ['context' => 'тура'])
            </div>
        </div>
    </section>

    @include('partials.destination-banners')

    @include('partials.tour-cards', [
        'tours' => $popularTours,
        'heading' => 'Популярные <span>туры</span>',
    ])

    @if (($seaCruises ?? []) !== [] || ($riverRuCruises ?? []) !== [] || ($riverWorldCruises ?? []) !== [])
        <section class="popular home-cruises">
            <div class="wrap">
                <div class="section-head">
                    <h2>Ближайшие <span>круизы</span></h2>
                    @include('partials.currency-switch')
                </div>

                @if (($seaCruises ?? []) !== [])
                    <div class="home-cruises-block">
                        <div class="home-cruises-head">
                            <h3>Морские круизы</h3>
                            <a href="{{ route('cruises.index', ['type' => 'sea']) }}">Все круизы</a>
                        </div>
                        <div class="cruise-list is-four">
                            @foreach ($seaCruises as $cruise)
                                @include('cruises.card', ['cruise' => $cruise])
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (($riverRuCruises ?? []) !== [])
                    <div class="home-cruises-block">
                        <div class="home-cruises-head">
                            <h3>Речные по России</h3>
                            <a href="{{ route('cruises.index', ['type' => 'river']) }}">Все круизы</a>
                        </div>
                        <div class="cruise-list is-four">
                            @foreach ($riverRuCruises as $cruise)
                                @include('cruises.card', ['cruise' => $cruise])
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (($riverWorldCruises ?? []) !== [])
                    <div class="home-cruises-block">
                        <div class="home-cruises-head">
                            <h3>Речные по миру</h3>
                            <a href="{{ route('cruises.index', ['type' => 'riverForeign']) }}">Все круизы</a>
                        </div>
                        <div class="cruise-list is-four">
                            @foreach ($riverWorldCruises as $cruise)
                                @include('cruises.card', ['cruise' => $cruise])
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </section>
    @endif

    @if (! empty($nearestConcerts))
        <section class="popular home-concerts">
            <div class="wrap">
                <div class="section-head">
                    <h2>Ближайшие <span>события</span></h2>
                    <a class="blog-channel" href="{{ route('concerts.index') }}">Все концерты и шоу</a>
                </div>
                <div class="concerts-grid concerts-grid--compact">
                    @foreach ($nearestConcerts as $event)
                        <a class="concert-card" href="{{ route('concerts.show', $event['slug']) }}">
                            <div class="concert-card__media">
                                <img
                                    src="{{ $event['hero_image'] ?: '/images/logo.png' }}"
                                    alt="{{ $event['title'] }}"
                                    loading="lazy"
                                    width="640"
                                    height="360"
                                >
                                @if (filled($event['category'] ?? null))
                                    <span class="concert-card__badge">{{ $event['category'] }}</span>
                                @endif
                            </div>
                            <div class="concert-card__body">
                                @php
                                    $homeDate = filled($event['dates'] ?? null)
                                        ? $event['dates']
                                        : (($start = \App\Support\ConcertCatalog::resolveStartDate($event))
                                            ? \Illuminate\Support\Carbon::parse($start)->locale('ru')->translatedFormat('j F Y')
                                            : null);
                                @endphp
                                @if (filled($homeDate))
                                    <p class="concert-card__dates">{{ $homeDate }}</p>
                                @endif
                                <h3>{{ $event['title'] }}</h3>
                                @if (filled($event['venue'] ?? null))
                                    <p class="concert-card__venue">{{ $event['venue'] }}</p>
                                @endif
                                <div class="concert-card__foot">
                                    <span class="concert-card__price">{{ $event['price_from'] ?: 'Цена по запросу' }}</span>
                                    <span class="concert-card__more">Подробнее →</span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($blogPosts->isNotEmpty())
        <section class="popular blog-home">
            <div class="wrap">
                <div class="section-head">
                    <h2>Блог</h2>
                    <a class="blog-channel" href="{{ route('blog.index') }}">Все записи</a>
                </div>
                <div class="blog-feed is-home">
                    @foreach ($blogPosts as $post)
                        @include('blog.card', ['post' => $post])
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection

@push('scripts')
    <script type="text/javascript" src="https://tourvisor.ru/module/init.js"></script>
    @include('blog.slider-script')
    <script>
        (() => {
            const hero = document.querySelector('[data-hero]');
            const slides = [...document.querySelectorAll('[data-hero-slide]')];
            const dots = [...document.querySelectorAll('[data-hero-dot]')];
            if (!hero || slides.length < 2) return;

            let index = 0;
            let timer;

            const show = (next) => {
                slides[index].classList.remove('is-active');
                dots[index]?.classList.remove('is-active');
                index = (next + slides.length) % slides.length;
                slides[index].classList.add('is-active');
                dots[index]?.classList.add('is-active');
            };

            const start = () => {
                clearInterval(timer);
                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                timer = setInterval(() => show(index + 1), 8000);
            };

            dots.forEach((dot, dotIndex) => {
                dot.addEventListener('click', () => {
                    show(dotIndex);
                    start();
                });
            });
            hero.addEventListener('mouseenter', () => clearInterval(timer));
            hero.addEventListener('mouseleave', start);
            start();
        })();
    </script>
    <script>
        (() => {
            // MAG AI TourQual — только десктопная вёрстка главной
            if (! window.matchMedia('(min-width: 900px)').matches) {
                return;
            }

            const script = document.createElement('script');
            script.src = 'https://mag-ai.ru/widget/tourqual.js?v=20260624a';
            script.async = true;
            script.dataset.tenant = 'de75df30394c462c89d86aa555c40b61';
            script.dataset.name = 'Юлия';
            document.body.appendChild(script);
        })();
    </script>
@endpush
