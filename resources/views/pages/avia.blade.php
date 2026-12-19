@extends('layouts.site')

@section('title', 'Авиабилеты — Look4travel')

@section('content')
    <article class="avia-page">
        <section class="avia-hero">
            <div class="avia-hero-sky" aria-hidden="true">
                <span class="avia-cloud is-a"></span>
                <span class="avia-cloud is-b"></span>
                <span class="avia-cloud is-c"></span>
                <span class="avia-plane">
                    <svg viewBox="0 0 64 64" aria-hidden="true"><path d="M8 34l48-18-12 28-10-6-8 8-2-10 20-14-28 10Z" fill="currentColor"/></svg>
                </span>
            </div>
            <div class="wrap avia-hero-inner">
                <p class="eyebrow">Авиабилеты</p>
                <h1>Летите туда, <span>куда зовёт маршрут</span></h1>
                <p class="avia-hero-lead">Сравните рейсы и цены в одном поиске — без лишних вкладок и суеты.</p>
                <div class="avia-points">
                    <div class="avia-point">
                        <strong>Сравнение рейсов</strong>
                        <span>Варианты по времени, пересадкам и стоимости в одной форме.</span>
                    </div>
                    <div class="avia-point">
                        <strong>Быстрый подбор</strong>
                        <span>Укажите города и даты — система покажет актуальные предложения.</span>
                    </div>
                    <div class="avia-point">
                        <strong>Помощь менеджера</strong>
                        <span>Если нужно уточнить детали — напишите нам, подскажем.</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="avia-search wrap" id="search">
            <div class="avia-search-panel">
                <div class="avia-search-head">
                    <h2>Поиск дешёвых авиабилетов</h2>
                    <p>Выберите направление и даты — дальше всё в виджете ниже.</p>
                </div>
                <div class="avia-widget">
                    <!-- Aviakassa.Partner -->
                    <div id="ak-app-1636"></div>
                    <script defer id="ak-app-script-1636" charset="utf-8" src="https://widgets.aviakassa.com/partner.js" type="text/javascript"></script>
                    <script charset="utf-8" type="text/javascript">
                        document.getElementById('ak-app-script-1636').addEventListener('load', function () {
                            new Aviakassa.Partner('ak-app-1636', {
                                showAvia: true,
                                showRail: false,
                                showHotel: false,
                                showAviaTitle: false,
                                showRailTitle: false,
                                showHotelTitle: false,
                                aviaTitle: 'Поиск дешевых авиабилетов',
                                railTitle: '',
                                hotelTitle: '',
                                showAviakassaLogo: false,
                                showLocaleSelect: false,
                                aviaShowComplexRoute: false,
                                paddingLeft: 8,
                                paddingRight: 8,
                                showAviaAirlinesPrefilter: false,
                                channelToken: '188be0f1aa4df01a48839d0a1b842c496df54cb7',
                                id: 1636
                            });
                        });
                    </script>
                    <!-- Aviakassa.Partner -->
                </div>
            </div>
        </section>

        <section class="avia-cta">
            <div class="wrap avia-cta-inner">
                <div>
                    <h2>Нужна помощь с перелётом?</h2>
                    <p>Напишите менеджеру — подскажем по рейсам, стыковкам и удобным вариантам.</p>
                </div>
                <div class="avia-cta-actions">
                    <a class="avia-btn is-primary" href="tel:+79165518349">+7 916 551 83 49</a>
                    <a class="avia-btn is-ghost" href="{{ url('/contakt') }}">Связаться</a>
                </div>
            </div>
        </section>
    </article>
@endsection
