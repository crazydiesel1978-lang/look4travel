@extends('layouts.site')

@section('title', ($page->title ?? 'Туры по России').' — Look4travel')
@section('meta_description', \App\Support\Seo::pageDescription('russian'))
@section('canonical', '/russian')

@section('content')
    <article class="russian-page">
        <section class="russian-hero" style="--russian-hero-image: url('/images/russian/hero.jpg')">
            <div class="russian-hero-photo" aria-hidden="true"></div>
            <div class="russian-hero-shade" aria-hidden="true"></div>

            <div class="wrap russian-hero-inner">
                <p class="eyebrow">Look4travel · Туры по России</p>
                <h1>Россия рядом: <span>от Карелии до Байкала</span></h1>
                <p class="russian-hero-lead">Подберите тур по городам, природе и курортам — поиск прямо на странице.</p>
                <a class="russian-hero-cta" href="#search">Найти тур</a>
            </div>
        </section>

        <section class="russian-strip">
            <div class="wrap russian-strip-inner">
                <span>Золотое кольцо</span>
                <span>Карелия</span>
                <span>Сочи</span>
                <span>Алтай</span>
                <span>Байкал</span>
                <span>Камчатка</span>
            </div>
        </section>

        <section class="russian-search wrap" id="search">
            <div class="russian-search-panel">
                <div class="russian-search-head">
                    <h2>Поиск туров по России</h2>
                    <p>Выберите даты и направление — виджет покажет актуальные предложения.</p>
                </div>
                <div class="russian-widget">
                    <script type="text/javascript" charset="utf-8" src="https://stells.info/assets/js/partner.fire.js"></script>
                    <div class="s-partnership" style="display:none;">jpUBaiuSknMtZ%2ByhI5D3MXwz2xzyVkzyh7jeIYCcUlo%3D</div>
                </div>
                @include('partials.tourvisor-callback', ['context' => 'тура'])
            </div>
        </section>

        <section class="russian-benefits wrap">
            <div class="russian-benefit">
                <strong>Города и маршруты</strong>
                <span>Классика Золотого кольца, северные столицы и дальние края в одном поиске.</span>
            </div>
            <div class="russian-benefit">
                <strong>Природа и курорты</strong>
                <span>Озёра, горы, море и спа — подберём формат под ваш ритм отдыха.</span>
            </div>
            <div class="russian-benefit">
                <strong>Помощь менеджера</strong>
                <span>Если в виджете много вариантов — напишите нам, сузим выбор вместе.</span>
            </div>
        </section>

        <section class="russian-cta">
            <div class="wrap russian-cta-inner">
                <div>
                    <h2>Нужна помощь с туром по России?</h2>
                    <p>Напишите менеджеру Look4travel — подскажем по датам, отелям и логистике.</p>
                </div>
                <div class="russian-cta-actions">
                    <a class="russian-btn is-primary" href="tel:+79165518349">+7 916 551 83 49</a>
                    <a class="russian-btn is-ghost" href="{{ url('/contakt') }}">Связаться</a>
                </div>
            </div>
        </section>
    </article>
@endsection

@push('scripts')
    <script type="text/javascript" src="https://tourvisor.ru/module/init.js"></script>
@endpush
