@extends('layouts.site')

@section('title', 'Полезные ссылки — Look4travel')

@section('content')
    @php
        $countryGuides = config('country_entry_guides', []);
    @endphp

    <article class="links-page">
        <section class="dest-banners links-dest-banners">
            <div class="wrap">
                <div class="section-head">
                    <h1>Полезные <span>ссылки</span></h1>
                    <p class="dest-banners-lead">Сервисы для поездки и гиды по въезду — выберите баннер и откройте страницу.</p>
                </div>

                <div class="dest-banners-grid links-dest-grid links-services-grid">
                    <a class="dest-banner" href="{{ url('/poleznye-ssylki/pamyatka') }}" style="--dest-accent: #16324a">
                        <span class="dest-banner-photo" style="background-image: url('/images/destinations/travel-memo.jpg')"></span>
                        <span class="dest-banner-shade" aria-hidden="true"></span>
                        <span class="dest-banner-copy">
                            <strong>Памятка туриста</strong>
                            <em>До покупки и перед вылетом · проверка выезда</em>
                        </span>
                    </a>

                    <a class="dest-banner" href="{{ url('/svyaz') }}" style="--dest-accent: var(--orange)">
                        <span class="dest-banner-photo" style="background-image: url('/images/svyaz/hero.jpg')"></span>
                        <span class="dest-banner-shade" aria-hidden="true"></span>
                        <span class="dest-banner-copy">
                            <strong>Связь</strong>
                            <em>Интернет за рубежом · Just eSIM</em>
                        </span>
                    </a>

                    <a class="dest-banner" href="{{ url('/oplata-kartoy') }}" style="--dest-accent: var(--blue)">
                        <span class="dest-banner-photo" style="background-image: url('/images/oplata/hero.jpg')"></span>
                        <span class="dest-banner-shade" aria-hidden="true"></span>
                        <span class="dest-banner-copy">
                            <strong>Оплата картой</strong>
                            <em>Зарубежная карта · Плати по всему миру</em>
                        </span>
                    </a>

                    <a class="dest-banner" href="{{ url('/poleznye-ssylki/proverka-pasporta') }}" style="--dest-accent: #0b6e4f">
                        <span class="dest-banner-photo" style="background-image: url('/images/destinations/travel-memo.jpg')"></span>
                        <span class="dest-banner-shade" aria-hidden="true"></span>
                        <span class="dest-banner-copy">
                            <strong>Проверка паспорта</strong>
                            <em>Срок загранпаспорта · даты поездки · гид въезда</em>
                        </span>
                    </a>
                </div>

                <div class="section-head links-countries-head">
                    <h2>Въезд в <span>страны</span></h2>
                    <p class="dest-banners-lead">Виза, паспорт, таможня, климат и официальные ссылки — коротко для туристов РФ.</p>
                </div>

                <div class="dest-banners-grid links-countries-grid">
                    @foreach ($countryGuides as $guide)
                        <a class="dest-banner" href="{{ url('/poleznye-ssylki/'.$guide['slug']) }}" style="--dest-accent: {{ $guide['accent'] }}">
                            <span class="dest-banner-photo" style="background-image: url('{{ $guide['cover'] }}')"></span>
                            <span class="dest-banner-shade" aria-hidden="true"></span>
                            <span class="dest-banner-copy">
                                <strong>{{ $guide['name'] }}</strong>
                                <em>{{ $guide['tagline'] }}</em>
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    </article>
@endsection
