@extends('layouts.site')

@section('title', 'Как оплатить — Look4travel')

@section('content')
    <article class="pay-page">
        <section class="pay-hero">
            <div class="wrap">
                <p class="eyebrow">Бронирование</p>
                <h1>Как забронировать <span>и оплатить</span></h1>
                <p class="pay-hero-lead">Простая инструкция по подбору тура: от поиска до оплаты картой, через менеджера или в кредит.</p>
                <div class="pay-hero-notes">
                    <div class="pay-note is-price">
                        <strong>Покупайте туры без переплат</strong>
                        <span>На сайте — чистая цена от туроператора, без наценок и скрытых комиссий.</span>
                    </div>
                    <div class="pay-note is-time">
                        <strong>Цена актуальна прямо сейчас</strong>
                        <span>Если предложение нравится — лучше бронировать сразу: стоимость может измениться.</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="pay-steps wrap">
            <div class="pay-rail" aria-hidden="true"></div>

            <article class="pay-step">
                <div class="pay-step-num">1</div>
                <div class="pay-step-card">
                    <div class="pay-step-icon" aria-hidden="true">
                        <svg viewBox="0 0 48 48"><rect x="6" y="10" width="36" height="28" rx="4" fill="none" stroke="currentColor" stroke-width="2.4"/><circle cx="24" cy="24" r="7" fill="none" stroke="currentColor" stroke-width="2.4"/><circle cx="24" cy="24" r="2.5" fill="currentColor"/></svg>
                    </div>
                    <h2>Шаг № 1. Поиск тура</h2>
                    <ul>
                        <li>Выберите город вылета, страну и курорт, если он уже известен.</li>
                        <li>Укажите желаемые даты и продолжительность. Лучше задать несколько вариантов: например, 7, 9 и 10 ночей.</li>
                        <li>Укажите точное число взрослых и детей. Возраст детей — на момент поездки.</li>
                        <li>Рекомендуем рейтинг отеля не ниже 4 баллов — он собирается по отзывам Tripadvisor.</li>
                    </ul>
                </div>
            </article>

            <article class="pay-step">
                <div class="pay-step-num">2</div>
                <div class="pay-step-card">
                    <div class="pay-step-icon" aria-hidden="true">
                        <svg viewBox="0 0 48 48"><path d="M8 34V20l16-10 16 10v14H8Z" fill="none" stroke="currentColor" stroke-width="2.4"/><path d="M20 34v-8h8v8" fill="none" stroke="currentColor" stroke-width="2.4"/><path d="M24 8l2.2 4.4 4.8.7-3.5 3.4.8 4.8L24 19l-4.3 2.3.8-4.8-3.5-3.4 4.8-.7L24 8Z" fill="currentColor"/></svg>
                    </div>
                    <h2>Шаг № 2. Просмотр результатов и выбор отеля</h2>
                    <p>Система показывает цены от разных туроператоров. Стоимость зависит от факторов:</p>
                    <div class="pay-chips">
                        <span>Тип и категория номера</span>
                        <span>Питание</span>
                        <span>Чартер или регулярный рейс</span>
                        <span>Время вылета и авиакомпания</span>
                    </div>
                </div>
            </article>

            <article class="pay-step">
                <div class="pay-step-num">3</div>
                <div class="pay-step-card">
                    <div class="pay-step-icon" aria-hidden="true">
                        <svg viewBox="0 0 48 48"><circle cx="18" cy="18" r="7" fill="none" stroke="currentColor" stroke-width="2.4"/><circle cx="32" cy="20" r="6" fill="none" stroke="currentColor" stroke-width="2.4"/><path d="M6 38c2.5-6 7-9 12-9s9.5 3 12 9" fill="none" stroke="currentColor" stroke-width="2.4"/><path d="M26 36c1.8-4.2 5-6.5 9-6.5 2.2 0 4.2.6 6 1.8" fill="none" stroke="currentColor" stroke-width="2.4"/></svg>
                    </div>
                    <h2>Шаг № 3. Подбор и обсуждение отеля с семьёй</h2>
                    <p>Выбрав отель по цене, поделитесь ссылкой на описание и стоимость с участниками поездки — для этого есть кнопка «Поделиться».</p>
                    <p>Можно следить за изменением цены: нажмите «Следить за ценой», укажите e-mail — система сообщит, когда появится более выгодное предложение.</p>
                </div>
            </article>

            <article class="pay-step">
                <div class="pay-step-num">4</div>
                <div class="pay-step-card">
                    <div class="pay-step-icon" aria-hidden="true">
                        <svg viewBox="0 0 48 48"><path d="M6 30c8-10 14-14 18-14s10 4 18 14" fill="none" stroke="currentColor" stroke-width="2.4"/><path d="M10 30h28" stroke="currentColor" stroke-width="2.4"/><path d="M14 30l4 8h12l4-8" fill="none" stroke="currentColor" stroke-width="2.4"/><circle cx="18" cy="22" r="2" fill="currentColor"/><circle cx="30" cy="20" r="2" fill="currentColor"/></svg>
                    </div>
                    <h2>Шаг № 4. Выбор рейса</h2>
                    <p>В системе можно выбрать нужный рейс и заранее проверить наличие доплат.</p>
                </div>
            </article>

            <article class="pay-step">
                <div class="pay-step-num">5</div>
                <div class="pay-step-card">
                    <div class="pay-step-icon" aria-hidden="true">
                        <svg viewBox="0 0 48 48"><rect x="8" y="14" width="32" height="22" rx="4" fill="none" stroke="currentColor" stroke-width="2.4"/><path d="M8 22h32" stroke="currentColor" stroke-width="2.4"/><rect x="12" y="28" width="10" height="4" rx="1.5" fill="currentColor"/></svg>
                    </div>
                    <h2>Шаг № 5. Оформление заявки</h2>
                    <p>Вам доступны три варианта оплаты и бронирования:</p>
                    <div class="pay-ways">
                        <div class="pay-way">
                            <strong>Онлайн картой</strong>
                            <span>Оформите тур сразу на сайте и оплатите пластиковой картой. Важно корректно внести паспортные данные всех участников поездки.</span>
                        </div>
                        <div class="pay-way">
                            <strong>Через менеджера</strong>
                            <span>Отправьте заявку менеджеру — дальше забронируем тур вместе и подскажем по деталям.</span>
                        </div>
                        <div class="pay-way">
                            <strong>В кредит</strong>
                            <span>Оформите тур в кредит: система отправит запрос в банки и покажет моментальное подтверждение.</span>
                        </div>
                    </div>
                </div>
            </article>
        </section>

        <section class="pay-cta">
            <div class="wrap pay-cta-inner">
                <div>
                    <h2>Готовы подобрать тур?</h2>
                    <p>Начните с поиска на главной или напишите нам — поможем с бронированием и оплатой.</p>
                </div>
                <div class="pay-cta-actions">
                    <a class="pay-btn is-primary" href="{{ route('home') }}">Найти тур</a>
                    <a class="pay-btn is-ghost" href="{{ url('/contakt') }}">Связаться</a>
                </div>
            </div>
        </section>
    </article>
@endsection
