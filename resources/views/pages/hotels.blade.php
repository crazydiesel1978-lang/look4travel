@extends('layouts.site')

@section('title', 'Отели — Look4travel')

@section('content')
    <article class="hotels-page">
        <section class="hotels-hero" style="--hotels-hero-image: url('/images/hotels/hero.jpg')">
            <div class="hotels-hero-photo" aria-hidden="true"></div>
            <div class="hotels-hero-shade" aria-hidden="true"></div>

            <div class="wrap hotels-hero-inner">
                <p class="eyebrow">Look4travel · Отели</p>
                <h1>Ночь там, <span>где хочется остаться</span></h1>
                <p class="hotels-hero-lead">Подберите отель под даты, город и бюджет — поиск прямо на странице.</p>
                <a class="hotels-hero-cta" href="#search">Найти отель</a>
            </div>
        </section>

        <section class="hotels-strip">
            <div class="wrap hotels-strip-inner">
                <span>Городские отели</span>
                <span>Курорты</span>
                <span>All inclusive</span>
                <span>Семейный отдых</span>
                <span>Люкс</span>
            </div>
        </section>

        <section class="hotels-search wrap" id="search">
            <div class="hotels-search-panel">
                <div class="hotels-search-head">
                    <h2>Поиск отелей</h2>
                    <p>Укажите направление и даты — виджет покажет актуальные варианты.</p>
                </div>
                <div class="hotels-widget">
                    <div class="tv-search-form tv-moduleid-9978731"></div>
                </div>
                @include('partials.tourvisor-callback', ['context' => 'отеля'])
            </div>
        </section>

        <section class="hotels-benefits wrap">
            <div class="hotels-benefit">
                <strong>Под даты и бюджет</strong>
                <span>Сравнивайте цены и расположение без лишних вкладок и таблиц.</span>
            </div>
            <div class="hotels-benefit">
                <strong>Разные форматы</strong>
                <span>От городских отелей до курортов all inclusive и люксовых вилл.</span>
            </div>
            <div class="hotels-benefit">
                <strong>Помощь менеджера</strong>
                <span>Если вариантов много — напишите нам, сузим выбор вместе.</span>
            </div>
        </section>

        <section class="hotels-cta">
            <div class="wrap hotels-cta-inner">
                <div>
                    <h2>Нужна помощь с отелем?</h2>
                    <p>Напишите менеджеру Look4travel — подскажем по району, питанию и удобным датам.</p>
                </div>
                <div class="hotels-cta-actions">
                    <a class="hotels-btn is-primary" href="tel:+79165518349">+7 916 551 83 49</a>
                    <a class="hotels-btn is-ghost" href="{{ url('/contakt') }}">Связаться</a>
                </div>
            </div>
        </section>
    </article>
@endsection

@push('scripts')
    <script type="text/javascript" src="https://tourvisor.ru/module/init.js"></script>
@endpush
