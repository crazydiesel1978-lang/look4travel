@extends('layouts.site')

@section('title', 'Оплата картой за рубежом — Плати по всему миру — Look4travel')

@section('content')
    @php
        $promoUrl = 'https://platipomiru.com/?utm_source=look4travel&utm_medium=cpa';
    @endphp

    <article class="esim-page pay-page">
        <section class="esim-hero" style="--esim-hero-image: url('/images/oplata/hero.jpg')">
            <div class="esim-hero-photo" aria-hidden="true"></div>
            <div class="esim-hero-shade" aria-hidden="true"></div>
            <div class="wrap esim-hero-inner">
                <p class="eyebrow">Полезные ссылки · Оплата</p>
                <h1>Зарубежная карта <span>за 2 минуты</span></h1>
                <p class="esim-hero-lead">Оплачивайте подписки в интернете и покупки в путешествиях офлайн — с пополнением в рублях через СБП.</p>
                <div class="esim-hero-actions">
                    <a class="esim-btn is-primary" href="{{ $promoUrl }}" target="_blank" rel="noopener noreferrer">Оформить карту</a>
                    <a class="esim-btn is-ghost" href="{{ $promoUrl }}" target="_blank" rel="noopener noreferrer">Выпустить зарубежную карту</a>
                </div>
            </div>
        </section>

        <section class="esim-stats wrap" aria-label="Ключевые факты сервиса">
            <article class="esim-stat">
                <strong>2 мин</strong>
                <span>выпуск виртуальной карты</span>
            </article>
            <article class="esim-stat">
                <strong>190</strong>
                <span>стран для оплаты</span>
            </article>
            <article class="esim-stat">
                <strong>СБП</strong>
                <span>пополнение в рублях</span>
            </article>
            <article class="esim-stat">
                <strong>1 мин</strong>
                <span>привязка к Apple / Google Pay</span>
            </article>
        </section>

        <section class="wrap esim-intro">
            <div class="esim-intro-copy">
                <p class="eyebrow">Плати по всему миру</p>
                <h2>Новый уровень свободы в поездке</h2>
                <p>Карта зарубежного банка открывается за 2 минуты. Пополняйте рублями через СБП — средства конвертируются в валюту карты.</p>
                <p>Подходит для оплаты зарубежных сервисов и покупок в любой точке мира: Booking, подписки, магазины, кафе и терминалы.</p>
                <div class="esim-intro-actions">
                    <a class="esim-btn is-primary" href="{{ $promoUrl }}" target="_blank" rel="noopener noreferrer">Оформить карту</a>
                    <a class="esim-btn is-outline" href="{{ $promoUrl }}" target="_blank" rel="noopener noreferrer">Открыть сервис</a>
                </div>
            </div>
            <figure class="esim-intro-visual">
                <img src="/images/oplata/world.jpg" alt="Виртуальная карта для оплаты по всему миру" width="720" height="540" loading="lazy">
            </figure>
        </section>

        <section class="esim-infographic" aria-label="Возможности карты">
            <div class="wrap">
                <div class="esim-section-head">
                    <p class="eyebrow">Возможности</p>
                    <h2>Что даёт зарубежная карта</h2>
                </div>

                <div class="esim-info-layout">
                    <figure class="esim-info-visual">
                        <img src="/images/oplata/phone.jpg" alt="Бесконтактная оплата смартфоном в путешествии" width="720" height="540" loading="lazy">
                    </figure>

                    <div class="esim-info-grid">
                        <article class="esim-info-card">
                            <strong>Оплата по миру</strong>
                            <p>Действует в 190 странах — онлайн и офлайн.</p>
                        </article>
                        <article class="esim-info-card">
                            <strong>Пополнение СБП</strong>
                            <p>Кидайте рубли с любой карты РФ — конвертация в $.</p>
                        </article>
                        <article class="esim-info-card">
                            <strong>Apple / Google Pay</strong>
                            <p>Привязка к Apple Pay, Google Pay, Alipay и WeChat за 1 минуту.</p>
                        </article>
                        <article class="esim-info-card">
                            <strong>Подписки и AI</strong>
                            <p>Оплачивайте зарубежные сервисы, подписки и рабочие инструменты.</p>
                        </article>
                        <article class="esim-info-card">
                            <strong>Путешествия</strong>
                            <p>Карта для поездок: отели, билеты, кафе и терминалы.</p>
                        </article>
                        <article class="esim-info-card">
                            <strong>Поддержка 24/7</strong>
                            <p>Управление в Telegram и быстрые ответы отдела заботы.</p>
                        </article>
                    </div>
                </div>
            </div>
        </section>

        <section class="wrap pay-cards">
            <div class="esim-section-head">
                <p class="eyebrow">Карты под задачу</p>
                <h2>Выберите формат под ваш сценарий</h2>
            </div>
            <div class="pay-cards-grid">
                <article class="pay-card">
                    <strong>Для подписок</strong>
                    <p>AI-сервисы, стриминг, зарубежные подписки без лишних отказов.</p>
                    <a class="esim-btn is-outline" href="{{ $promoUrl }}" target="_blank" rel="noopener noreferrer">Выпустить карту для подписок</a>
                </article>
                <article class="pay-card is-accent">
                    <strong>Для путешествий</strong>
                    <p>Офлайн-оплата по миру, удобно в поездках и на курортах.</p>
                    <a class="esim-btn is-primary" href="{{ $promoUrl }}" target="_blank" rel="noopener noreferrer">Выпустить карту для путешествий</a>
                </article>
                <article class="pay-card">
                    <strong>Премиум пластик</strong>
                    <p>Премиальная пластиковая карта с доставкой от 1 дня.</p>
                    <a class="esim-btn is-outline" href="{{ $promoUrl }}" target="_blank" rel="noopener noreferrer">Выпустить премиальную карту</a>
                </article>
            </div>
        </section>

        <section class="esim-steps">
            <div class="wrap">
                <div class="esim-section-head">
                    <p class="eyebrow">3 шага</p>
                    <h2>Как начать пользоваться</h2>
                </div>
                <ol class="esim-steps-list">
                    <li>
                        <strong>Откройте карту</strong>
                        <span>Выпуск виртуальной карты занимает около 2 минут.</span>
                    </li>
                    <li>
                        <strong>Пополните через СБП</strong>
                        <span>Пополнение рублями с карты РФ — быстро и удобно.</span>
                    </li>
                    <li>
                        <strong>Платите где угодно</strong>
                        <span>Привяжите к Apple Pay / Google Pay и оплачивайте сервисы и покупки.</span>
                    </li>
                </ol>
                <div class="esim-steps-actions">
                    <a class="esim-btn is-primary" href="{{ $promoUrl }}" target="_blank" rel="noopener noreferrer">Оформить карту</a>
                    <a class="esim-btn is-outline" href="{{ $promoUrl }}" target="_blank" rel="noopener noreferrer">Перейти на Плати по всему миру</a>
                </div>
            </div>
        </section>

        <section class="esim-cta">
            <div class="wrap esim-cta-inner">
                <div>
                    <h2>Оформите зарубежную карту уже сейчас</h2>
                    <p>Откройте сервис «Плати по всему миру» по партнёрской ссылке Look4travel и выпустите карту за пару минут.</p>
                </div>
                <div class="esim-cta-actions">
                    <a class="esim-btn is-primary" href="{{ $promoUrl }}" target="_blank" rel="noopener noreferrer">Оформить карту</a>
                    <a class="esim-btn is-ghost" href="{{ $promoUrl }}" target="_blank" rel="noopener noreferrer">Открыть platipomiru.com</a>
                </div>
            </div>
        </section>
    </article>
@endsection
