@extends('layouts.site')

@section('title', 'Связь за рубежом — Just eSIM — Look4travel')

@section('content')
    @php
        $promoUrl = 'https://app.justesim.com/?promocode=LOOK4';
    @endphp

    <article class="esim-page">
        <section class="esim-hero" style="--esim-hero-image: url('/images/svyaz/hero.jpg')">
            <div class="esim-hero-photo" aria-hidden="true"></div>
            <div class="esim-hero-shade" aria-hidden="true"></div>
            <div class="wrap esim-hero-inner">
                <p class="eyebrow">Полезные ссылки · Связь</p>
                <h1>Интернет за рубежом <span>уже решён</span></h1>
                <p class="esim-hero-lead">Пока все планируют маршруты, мы уже позаботились о вашем интернете за рубежом.</p>
                <div class="esim-hero-actions">
                    <a class="esim-btn is-primary" href="{{ $promoUrl }}" target="_blank" rel="noopener noreferrer">Активировать LOOK4</a>
                    <a class="esim-btn is-ghost" href="{{ $promoUrl }}" target="_blank" rel="noopener noreferrer">Открыть Just eSIM</a>
                </div>
            </div>
        </section>

        <section class="esim-stats wrap" aria-label="Ключевые цифры Just eSIM">
            <article class="esim-stat">
                <strong>160+</strong>
                <span>стран без роуминга</span>
            </article>
            <article class="esim-stat">
                <strong>250 МБ</strong>
                <span>бесплатно по коду LOOK4</span>
            </article>
            <article class="esim-stat">
                <strong>−10%</strong>
                <span>на пакет по коду MAY10</span>
            </article>
            <article class="esim-stat">
                <strong>4G / 5G</strong>
                <span>там, где сеть доступна</span>
            </article>
        </section>

        <section class="wrap esim-intro">
            <div class="esim-intro-copy">
                <p class="eyebrow">Just eSIM</p>
                <h2>Одна eSIM — и вы на связи в поездке</h2>
                <p>Just eSIM работает в 160+ странах — без роуминга, без договоров, без лишних трат.</p>
                <p>Установите один раз и пополняйте для следующих поездок. Высокая скорость, режим модема и поддержка 24/7 — без неожиданных платежей.</p>
                <div class="esim-intro-actions">
                    <a class="esim-btn is-primary" href="{{ $promoUrl }}" target="_blank" rel="noopener noreferrer">Получить 250 МБ бесплатно</a>
                    <a class="esim-btn is-outline" href="{{ $promoUrl }}" target="_blank" rel="noopener noreferrer">Скидка MAY10 −10%</a>
                </div>
            </div>
            <figure class="esim-intro-visual">
                <img src="/images/svyaz/globe.jpg" alt="Карта покрытия eSIM по миру" width="720" height="540" loading="lazy">
            </figure>
        </section>

        <section class="esim-infographic" aria-label="Инфографика сервиса">
            <div class="wrap">
                <div class="esim-section-head">
                    <p class="eyebrow">Как это устроено</p>
                    <h2>Что даёт Just eSIM в поездке</h2>
                </div>

                <div class="esim-info-layout">
                    <figure class="esim-info-visual">
                        <img src="/images/svyaz/phone.jpg" alt="Смартфон с мобильным интернетом в путешествии" width="720" height="540" loading="lazy">
                    </figure>

                    <div class="esim-info-grid">
                        <article class="esim-info-card">
                            <strong>Весь мир</strong>
                            <p>Оставайтесь на связи в 140+ странах на одной eSIM.</p>
                        </article>
                        <article class="esim-info-card">
                            <strong>Высокая скорость</strong>
                            <p>Подключение к 4G/LTE и 5G там, где это доступно.</p>
                        </article>
                        <article class="esim-info-card">
                            <strong>Без роуминга</strong>
                            <p>Прозрачная цена без неожиданных платежей за границей.</p>
                        </article>
                        <article class="esim-info-card">
                            <strong>Режим модема</strong>
                            <p>Раздавайте интернет на другие устройства на всех тарифах.</p>
                        </article>
                        <article class="esim-info-card">
                            <strong>Поддержка 24/7</strong>
                            <p>Команда Just eSIM на связи в любое время суток.</p>
                        </article>
                        <article class="esim-info-card">
                            <strong>Запасной трафик</strong>
                            <p>50 МБ бесплатно, когда основной пакет закончится.</p>
                        </article>
                    </div>
                </div>
            </div>
        </section>

        <section class="esim-steps">
            <div class="wrap">
                <div class="esim-section-head">
                    <p class="eyebrow">3 шага</p>
                    <h2>Как подключиться</h2>
                </div>
                <ol class="esim-steps-list">
                    <li>
                        <strong>Зарегистрируйтесь</strong>
                        <span>Бесплатный промопакет LOOK4 появится в аккаунте автоматически.</span>
                    </li>
                    <li>
                        <strong>Установите eSIM</strong>
                        <span>Сервис подскажет, что делать на каждом этапе установки.</span>
                    </li>
                    <li>
                        <strong>Подключайтесь</strong>
                        <span>Пользуйтесь быстрым интернетом в поездке и при необходимости возьмите пакет со скидкой MAY10.</span>
                    </li>
                </ol>
                <div class="esim-steps-actions">
                    <a class="esim-btn is-primary" href="{{ $promoUrl }}" target="_blank" rel="noopener noreferrer">Активировать LOOK4</a>
                    <a class="esim-btn is-outline" href="{{ $promoUrl }}" target="_blank" rel="noopener noreferrer">Перейти к пакетам</a>
                </div>
            </div>
        </section>

        <section class="esim-cta">
            <div class="wrap esim-cta-inner">
                <div>
                    <h2>Активируйте бесплатно уже сейчас</h2>
                    <p>Откройте Just eSIM по партнёрской ссылке Look4travel и получите стартовый пакет LOOK4.</p>
                </div>
                <div class="esim-cta-actions">
                    <a class="esim-btn is-primary" href="{{ $promoUrl }}" target="_blank" rel="noopener noreferrer">Активировать LOOK4</a>
                    <a class="esim-btn is-ghost" href="{{ $promoUrl }}" target="_blank" rel="noopener noreferrer">Открыть Just eSIM</a>
                </div>
            </div>
        </section>
    </article>
@endsection
