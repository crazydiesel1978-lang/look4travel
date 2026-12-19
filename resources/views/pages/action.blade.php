@extends('layouts.site')

@section('title', 'Акции — Look4travel')

@php
    use App\Models\ActionMedia;

    $souvenirs = [
        [
            'title' => 'Чехол на чемодан',
            'text' => 'Яркий брендированный чехол — чтобы багаж сразу узнавали на ленте выдачи.',
            'image' => '/images/action/souvenirs/cover.png',
        ],
        [
            'title' => 'Пляжная сумка',
            'text' => 'Вместительная сумка Look4travel для пляжа, прогулок и лёгких поездок.',
            'image' => '/images/action/souvenirs/bag.png',
        ],
        [
            'title' => 'Пляжный сейф',
            'text' => 'Компактный сейф для телефона, документов и мелочей, пока вы в воде.',
            'image' => '/images/action/souvenirs/safe.png',
        ],
    ];

    $clients = ActionMedia::query()
        ->active()
        ->photos()
        ->orderBy('sort_order')
        ->orderBy('id')
        ->get()
        ->map(fn (ActionMedia $item) => $item->url())
        ->filter()
        ->values();

    $videos = ActionMedia::query()
        ->active()
        ->videos()
        ->orderBy('sort_order')
        ->orderBy('id')
        ->get()
        ->map(fn (ActionMedia $item) => $item->url())
        ->filter()
        ->values();
@endphp

@section('content')
    <article class="action-page">
        <section class="action-hero">
            <div class="wrap action-hero-inner">
                <div class="action-hero-copy">
                    <p class="eyebrow">Look4travel</p>
                    <h1>Акции и <span>сувениры</span></h1>
                    <p class="action-hero-lead">Наша коллекция брендированных сувениров — приятный бонус к путешествию и способ сохранить настроение отпуска.</p>
                    <div class="action-hero-actions">
                        <a class="action-btn is-primary" href="#souvenirs">Смотреть коллекцию</a>
                        <a class="action-btn is-ghost" href="#clients">Фото и видео</a>
                    </div>
                </div>
                <div class="action-hero-mosaic" aria-hidden="true">
                    <img src="/images/action/souvenirs/cover.png" alt="">
                    <img src="/images/action/souvenirs/bag.png" alt="">
                    <img src="/images/action/souvenirs/safe.png" alt="">
                </div>
            </div>
        </section>

        <section class="action-souvenirs wrap" id="souvenirs">
            <div class="action-section-head">
                <p class="eyebrow">Коллекция</p>
                <h2>Брендированные сувениры</h2>
                <p>Три вещи, которые едут в отпуск вместе с вами — и остаются на память о поездке.</p>
            </div>
            <div class="action-souvenir-grid">
                @foreach ($souvenirs as $index => $item)
                    <article class="action-souvenir" style="--delay: {{ $index * 0.08 }}s">
                        <div class="action-souvenir-media">
                            <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">
                        </div>
                        <div class="action-souvenir-body">
                            <span class="action-souvenir-num">0{{ $index + 1 }}</span>
                            <h3>{{ $item['title'] }}</h3>
                            <p>{{ $item['text'] }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        @if ($clients->isNotEmpty())
            <section class="action-clients" id="clients">
                <div class="wrap">
                    <div class="action-section-head">
                        <p class="eyebrow">Галерея</p>
                        <h2>Наши довольные клиенты</h2>
                        <p>Листайте фото влево и вправо — живые кадры из поездок с Look4travel.</p>
                    </div>

                    <div class="action-slider" data-action-slider>
                        <div class="action-slider-viewport">
                            <div class="action-slider-track" data-action-track>
                                @foreach ($clients as $src)
                                    <figure class="action-slide">
                                        <img src="{{ $src }}" alt="Клиент Look4travel" @if (! $loop->first) loading="lazy" @endif>
                                    </figure>
                                @endforeach
                            </div>
                        </div>
                        @if ($clients->count() > 1)
                            <button type="button" class="action-slider-nav is-prev" data-action-prev aria-label="Предыдущее фото">‹</button>
                            <button type="button" class="action-slider-nav is-next" data-action-next aria-label="Следующее фото">›</button>
                            <div class="action-slider-meta">
                                <span data-action-counter>1 / {{ $clients->count() }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        @if ($videos->isNotEmpty())
            <section class="action-videos" id="videos">
                <div class="wrap">
                    <div class="action-section-head">
                        <p class="eyebrow">Видео</p>
                        <h2>Отзывы на видео</h2>
                        <p>Смотрите ролики клиентов — листайте влево и вправо, нажмите play.</p>
                    </div>

                    <div class="action-slider is-video" data-action-slider data-action-video>
                        <div class="action-slider-viewport">
                            <div class="action-slider-track" data-action-track>
                                @foreach ($videos as $src)
                                    <figure class="action-slide is-video">
                                        <video controls playsinline preload="{{ $loop->first ? 'metadata' : 'none' }}">
                                            <source src="{{ $src }}" type="video/mp4">
                                        </video>
                                    </figure>
                                @endforeach
                            </div>
                        </div>
                        @if ($videos->count() > 1)
                            <button type="button" class="action-slider-nav is-prev" data-action-prev aria-label="Предыдущее видео">‹</button>
                            <button type="button" class="action-slider-nav is-next" data-action-next aria-label="Следующее видео">›</button>
                            <div class="action-slider-meta">
                                <span data-action-counter>1 / {{ $videos->count() }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        <section class="action-cta">
            <div class="wrap action-cta-inner">
                <div>
                    <h2>Хотите сувенир или спецпредложение?</h2>
                    <p>Напишите менеджеру — подскажем, что актуально сейчас, и как получить подарок к поездке.</p>
                </div>
                <div class="action-cta-actions">
                    <a class="action-btn is-primary" href="tel:+79165518349">+7 916 551 83 49</a>
                    <a class="action-btn is-ghost" href="mailto:order@look4travel.ru">order@look4travel.ru</a>
                </div>
            </div>
        </section>
    </article>
@endsection

@push('scripts')
<script>
    (() => {
        document.querySelectorAll('[data-action-slider]').forEach((slider) => {
            const track = slider.querySelector('[data-action-track]');
            const slides = [...track.children];
            const counter = slider.querySelector('[data-action-counter]');
            const prev = slider.querySelector('[data-action-prev]');
            const next = slider.querySelector('[data-action-next]');
            const isVideo = slider.hasAttribute('data-action-video');
            if (!slides.length) return;

            let index = 0;

            const pauseAll = () => {
                slider.querySelectorAll('video').forEach((video) => {
                    video.pause();
                });
            };

            const paint = () => {
                track.style.transform = 'translateX(' + (-index * 100) + '%)';
                if (counter) counter.textContent = (index + 1) + ' / ' + slides.length;
                if (isVideo) {
                    pauseAll();
                    const active = slides[index]?.querySelector('video');
                    if (active && active.preload === 'none') active.preload = 'metadata';
                }
            };

            const go = (dir) => {
                index = (index + dir + slides.length) % slides.length;
                paint();
            };

            prev?.addEventListener('click', () => go(-1));
            next?.addEventListener('click', () => go(1));

            let startX = 0;
            track.addEventListener('touchstart', (event) => {
                startX = event.changedTouches[0].clientX;
            }, { passive: true });
            track.addEventListener('touchend', (event) => {
                const delta = event.changedTouches[0].clientX - startX;
                if (Math.abs(delta) < 40) return;
                go(delta < 0 ? 1 : -1);
            }, { passive: true });

            paint();
        });
    })();
</script>
@endpush
