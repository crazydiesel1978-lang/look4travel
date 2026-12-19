@extends('layouts.site')

@section('title', 'Круизы из Китая, по Нилу и из Турции — Look4travel')
@section('meta_description', \App\Support\Seo::pageDescription('landingcruise') ?: 'Круизы Look4travel: даты, цены и заявка менеджеру.')
@section('canonical', '/landingcruise')

@section('content')
    <section class="cruise-hero" @if (count($banners) > 1) data-hero @endif>
        <div class="hero-slides">
            @forelse ($banners as $banner)
                <div class="hero-slide @if ($loop->first) is-active @endif" data-hero-slide>
                    <div class="cruise-hero-photo" @if ($banner['photo']) style="background-image: url('{{ $banner['photo'] }}')" @endif></div>
                    <div class="hero-shade">
                        <div class="wrap">
                            <div class="cruise-hero-card">
                                @if ($banner['type'])
                                    <p class="eyebrow">{{ $banner['type'] }}</p>
                                @endif
                                <h1>{{ $banner['title'] }}</h1>
                                @if ($banner['route'])
                                    <p class="cruise-hero-route" title="{{ $banner['route'] }}">{{ $banner['route'] }}</p>
                                @endif
                                <p class="cruise-hero-facts">
                                    @if ($banner['price'])
                                        <b class="money" data-rub="от {{ number_format($banner['price'], 0, ',', ' ') }} ₽" data-usd="{{ $banner['priceUsd'] ? 'от '.number_format($banner['priceUsd'], 0, ',', ' ').' $' : '' }}">от {{ number_format($banner['price'], 0, ',', ' ') }} ₽</b>
                                    @endif
                                    @if ($banner['discount'])
                                        <span>−{{ $banner['discount'] }}%</span>
                                    @endif
                                    @if ($banner['start'])
                                        <span>{{ $banner['start'] }}</span>
                                    @endif
                                    @if ($banner['nights'])
                                        <span>{{ $banner['nights'] }} {{ trans_choice('ночь|ночи|ночей', (int) $banner['nights']) }}</span>
                                    @endif
                                    @if ($banner['city'])
                                        <span>{{ $banner['city'] }}</span>
                                    @endif
                                </p>
                                <a class="hero-link" href="{{ route('cruises.show', $banner['id']) }}">Подробнее</a>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="hero-slide is-active">
                    <div class="cruise-hero-photo" style="background-image: url('/images/cruise-hero-fallback.jpg')"></div>
                    <div class="hero-shade">
                        <div class="wrap hero-copy">
                            <p class="eyebrow">Круизы</p>
                            <h1>Реки и моря</h1>
                            <p class="lead">Подберите маршрут, даты и теплоход.</p>
                        </div>
                    </div>
                </div>
            @endforelse
        </div>
        @if (count($banners) > 1)
            <div class="hero-dots">
                @foreach ($banners as $banner)
                    <button class="@if ($loop->first) is-active @endif" type="button" data-hero-dot aria-label="{{ $banner['title'] }}"></button>
                @endforeach
            </div>
        @endif
    </section>

    <section class="search-wrap">
        <div class="wrap">
            @include('partials.cruise-search', ['filters' => $filters ?? [], 'cities' => $cities ?? [], 'ships' => $ships ?? []])
        </div>
    </section>

    <div class="wrap">
        @if (! empty($error))
            <p class="cruise-note">{{ $error }}</p>
        @endif

        @if (! $results && ! empty($promos))
            <section class="cruise-promos">
                <div class="section-head">
                    <h2>Акции</h2>
                    @if (count($promos) > 3)
                        <a href="{{ route('cruises.promos') }}">Смотреть все акции</a>
                    @endif
                </div>
                @include('cruises.promo-cards', ['promos' => array_slice($promos, 0, 3)])
            </section>
        @endif

        @if ($results)
            <section class="cruise-results">
                @include('cruises.pills')
                <div class="section-head">
                    <h2>
                        @if (! empty($promoTitle))
                            {{ $promoTitle }}
                            <span>{{ number_format($results['total'], 0, ',', ' ') }}</span>
                        @else
                            Найдено <span>{{ number_format($results['total'], 0, ',', ' ') }}</span>
                        @endif
                    </h2>
                    @include('partials.currency-switch')
                </div>
                @if (! empty($promoTitle))
                    <p class="cruise-promo-back"><a href="{{ route('cruises.index') }}">Все акции</a></p>
                @endif
                @if ($results['items'] === [])
                    <p class="cruise-note">По этим условиям круизов нет. Измените даты или город.</p>
                @else
                    <div class="cruise-list">
                        @foreach ($results['items'] as $cruise)
                            @include('cruises.card', ['cruise' => $cruise])
                        @endforeach
                    </div>
                    @if ($results['pages'] > 1)
                        <div class="cruise-pager">
                            @if ($results['page'] > 1)
                                <a href="{{ route('cruises.index', array_merge($filters, ['page' => $results['page'] - 1])) }}">Назад</a>
                            @endif
                            <span>{{ $results['page'] }} из {{ $results['pages'] }}</span>
                            @if ($results['page'] < $results['pages'])
                                <a href="{{ route('cruises.index', array_merge($filters, ['page' => $results['page'] + 1])) }}">Дальше</a>
                            @endif
                        </div>
                    @endif
                @endif
            </section>
        @elseif (! empty($collections))
            <section class="popular cruise-collections">
                <div class="section-head">
                    <h2>Популярные <span>направления</span></h2>
                    @include('partials.currency-switch')
                </div>
                @include('cruises.pills')
                @foreach ($collections as $collection)
                    @if ($collection['items'] === [])
                        @continue
                    @endif
                    <div class="home-cruises-block">
                        <div class="home-cruises-head">
                            <h3>{{ $collection['title'] }}</h3>
                            <a href="{{ route('cruises.index', $collection['link']) }}">Все круизы</a>
                        </div>
                        <div class="cruise-list is-four">
                            @foreach ($collection['items'] as $cruise)
                                @include('cruises.card', ['cruise' => $cruise])
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </section>
        @endif
    </div>
@endsection

@push('scripts')
    <script type="text/javascript" src="https://tourvisor.ru/module/init.js"></script>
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
            dots.forEach((dot, dotIndex) => dot.addEventListener('click', () => { show(dotIndex); start(); }));
            hero.addEventListener('mouseenter', () => clearInterval(timer));
            hero.addEventListener('mouseleave', start);
            start();
        })();
    </script>
@endpush
