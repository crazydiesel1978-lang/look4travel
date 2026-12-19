@extends('layouts.site')

@php
    use App\Support\Seo;
    $cruiseTitle = $cruise['routeTitle'] ?: $cruise['title'];
    $cruiseDescription = Seo::truncate(collect([
        $cruiseTitle,
        $cruise['route'] ?? null,
        isset($cruise['price']) ? 'от '.$cruise['price'] : null,
        'Круиз от Look4travel — даты, маршрут и заявка менеджеру.',
    ])->filter()->implode('. '), 180);
@endphp

@section('title', $cruiseTitle.' — Look4travel')
@section('meta_description', $cruiseDescription)
@section('og_type', 'article')
@section('og_image', $cruise['photo'] ?? '/images/logo.png')

@section('content')
    <article class="cruise-page">
        <div class="wrap">
            <a class="cruise-back" href="{{ route('cruises.index') }}">Все круизы</a>
            <section class="cruise-sheet">
                <div class="cruise-sheet-photo" @if ($cruise['photo']) style="background-image: url('{{ $cruise['photo'] }}')" @endif></div>
                <div class="cruise-sheet-card">
                    @if ($cruise['type'])
                        <p class="eyebrow">{{ $cruise['type'] }}</p>
                    @endif
                    @if ($cruise['title'] && $cruise['title'] !== ($cruise['routeTitle'] ?: ''))
                        <p class="cruise-sheet-name">{{ $cruise['title'] }}</p>
                    @endif
                    <h1>{{ $cruise['routeTitle'] ?: $cruise['title'] }}</h1>
                    @if ($cruise['routeNote'])
                        <p class="cruise-sheet-note">{{ $cruise['routeNote'] }}</p>
                    @elseif ($cruise['routeFull'])
                        <p class="cruise-sheet-note">{{ $cruise['routeFull'] }}</p>
                    @endif
                    <div class="cruise-sheet-dates">
                        <div>
                            <small>Отправление</small>
                            <b>{{ $cruise['start'] ?: '—' }}</b>
                        </div>
                        @if ($cruise['nightsLabel'])
                            <span>{{ $cruise['nightsLabel'] }}</span>
                        @endif
                        <div>
                            <small>Прибытие</small>
                            <b>{{ $cruise['end'] ?: '—' }}</b>
                        </div>
                    </div>
                    <dl class="cruise-sheet-facts">
                        @if ($cruise['city'])
                            <div><dt>Порт</dt><dd>{{ $cruise['city'] }}</dd></div>
                        @endif
                        @if ($cruise['daysCount'] || $cruise['nightsLabel'])
                            <div>
                                <dt>Длительность</dt>
                                <dd>{{ collect([$cruise['daysCount'] ? $cruise['daysCount'].' дн.' : null, $cruise['nightsLabel']])->filter()->implode(', ') }}</dd>
                            </div>
                        @endif
                        @if ($cruise['ship'])
                            <div><dt>Лайнер</dt><dd>{{ $cruise['ship'] }}</dd></div>
                        @endif
                    </dl>
                    @if ($cruise['price'])
                        <p class="cruise-sheet-price">
                            <small>от, за человека</small>
                            <b class="money" data-rub="{{ number_format($cruise['price'], 0, ',', ' ') }} ₽" data-usd="{{ $cruise['priceUsd'] ? number_format($cruise['priceUsd'], 0, ',', ' ').' $' : '' }}">{{ number_format($cruise['price'], 0, ',', ' ') }} ₽</b>
                        </p>
                    @endif
                    @if ($cruise['freeCabins'])
                        <p class="cruise-sheet-free">Свободных кают: {{ number_format($cruise['freeCabins'], 0, ',', ' ') }}</p>
                    @endif
                    <div class="cruise-sheet-actions">
                        @include('partials.currency-switch')
                        <button
                            class="cruise-sheet-order"
                            type="button"
                            data-tour-order-open
                            data-order-heading="Заказать круиз"
                            data-tour-title="{{ $cruise['routeTitle'] ?: $cruise['title'] }}"
                            data-order-url="{{ route('cruises.order', $cruise['id']) }}"
                        >Заказать</button>
                    </div>
                </div>
            </section>

            <nav class="cruise-page-tabs">
                @if ($cruise['stops'] !== [])
                    <a href="#route">Маршрут</a>
                @endif
                @if ($cruise['included'] !== [] || $cruise['include'])
                    <a href="#include">Что включено</a>
                @endif
                @if ($cruise['ship'])
                    <a href="#ship">О лайнере</a>
                @endif
                @if ($cruise['schemes'] !== [])
                    <a href="#scheme">Схема</a>
                @endif
                @if ($cruise['cabins'] !== [])
                    <a href="#cabins">Каюты и цены</a>
                @endif
            </nav>

            @if ($cruise['stops'] !== [])
                <section class="cruise-block" id="route">
                    <h2>Маршрут и программа</h2>
                    @if ($cruise['routeFull'])
                        <p class="cruise-block-lead">{{ $cruise['routeFull'] }}</p>
                    @endif
                    <ol class="cruise-days">
                        @foreach ($cruise['stops'] as $stop)
                            @php
                                $dayMeta = trim(implode(' ', array_filter([
                                    $stop['date'],
                                    $stop['arrival'] && $stop['departure'] && $stop['arrival'] !== $stop['departure']
                                        ? '· прибытие '.$stop['arrival'].', отправление '.$stop['departure']
                                        : ($stop['departure'] ? '· отправление '.$stop['departure'] : ($stop['arrival'] ? '· прибытие '.$stop['arrival'] : null)),
                                ])));
                                $dayOpen = $stop['text'] !== '' || $stop['excursions'] !== [] || $stop['photos'] !== [];
                            @endphp
                            <li class="cruise-day">
                                @if ($dayOpen)
                                    <details @if ($loop->first) open @endif>
                                        <summary>
                                            <span class="cruise-day-index">День {{ $stop['day'] }}</span>
                                            <span class="cruise-day-main">
                                                <strong>{{ $stop['place'] }}</strong>
                                                @if ($dayMeta !== '')
                                                    <small>{{ $dayMeta }}</small>
                                                @endif
                                            </span>
                                        </summary>
                                        <div class="cruise-day-body">
                                            @if ($stop['text'])
                                                <p>{{ $stop['text'] }}</p>
                                            @endif
                                            @if ($stop['excursions'] !== [])
                                                <ul class="cruise-day-excursions">
                                                    @foreach ($stop['excursions'] as $excursion)
                                                        <li>{{ $excursion['name'] }}@if ($excursion['text']) — {{ $excursion['text'] }}@endif</li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                            @if ($stop['photos'] !== [])
                                                <span class="cruise-day-photos">
                                                    @foreach ($stop['photos'] as $photo)
                                                        <img src="{{ $photo }}" alt="{{ $stop['place'] }}">
                                                    @endforeach
                                                </span>
                                            @endif
                                        </div>
                                    </details>
                                @else
                                    <div class="cruise-day-summary">
                                        <span class="cruise-day-index">День {{ $stop['day'] }}</span>
                                        <span class="cruise-day-main">
                                            <strong>{{ $stop['place'] }}</strong>
                                            @if ($dayMeta !== '')
                                                <small>{{ $dayMeta }}</small>
                                            @endif
                                        </span>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            @if ($cruise['included'] !== [] || $cruise['excluded'] !== [] || $cruise['include'] || $cruise['description'])
                <section class="cruise-block" id="include">
                    <h2>Что включено</h2>
                    <div class="cruise-split">
                        <div>
                            <h3>Входит в стоимость</h3>
                            @if ($cruise['included'] !== [])
                                <ul>
                                    @foreach ($cruise['included'] as $item)
                                        <li>{{ $item }}</li>
                                    @endforeach
                                </ul>
                            @elseif ($cruise['include'])
                                <p>{{ $cruise['include'] }}</p>
                            @endif
                        </div>
                        @if ($cruise['excluded'] !== [])
                            <div>
                                <h3>Оплачивается отдельно</h3>
                                <ul>
                                    @foreach ($cruise['excluded'] as $item)
                                        <li>{{ $item }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                    @if ($cruise['description'])
                        <p class="cruise-block-lead">{{ $cruise['description'] }}</p>
                    @endif
                </section>
            @endif

            @if ($cruise['ship'])
                <section class="cruise-block" id="ship">
                    <h2>О лайнере</h2>
                    <p class="cruise-ship-name">{{ $cruise['ship'] }}</p>
                    @if ($cruise['shipType'] || $cruise['shipBrand'] || $cruise['shipOperator'])
                        <p class="cruise-block-lead">{{ collect([$cruise['shipType'], $cruise['shipBrand'] ?: $cruise['shipOperator']])->filter()->implode(' · ') }}</p>
                    @endif
                    @if ($cruise['shipSpecs'] !== [])
                        <dl class="cruise-ship-specs">
                            @foreach ($cruise['shipSpecs'] as $spec)
                                <div>
                                    <dt>{{ $spec['label'] }}</dt>
                                    <dd>{{ $spec['value'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif
                    @if ($cruise['shipText'])
                        <div class="cruise-ship-text">
                            @foreach ($cruise['shipText']['lead'] as $paragraph)
                                <p>{{ $paragraph }}</p>
                            @endforeach
                            @foreach ($cruise['shipText']['sections'] as $section)
                                <section class="cruise-ship-section">
                                    <h3>{{ $section['title'] }}</h3>
                                    @foreach ($section['paragraphs'] as $paragraph)
                                        <p>{{ $paragraph }}</p>
                                    @endforeach
                                </section>
                            @endforeach
                        </div>
                    @endif
                    @if ($cruise['decks'] !== [])
                        <div class="cruise-decks">
                            @foreach ($cruise['decks'] as $deck)
                                <span>{{ $deck }}</span>
                            @endforeach
                        </div>
                    @endif
                    @if ($cruise['shipPhotos'] !== [])
                        <div
                            class="cruise-ship-photos"
                            data-ship-photos='@json(collect($cruise['shipPhotos'])->pluck('url')->values(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)'
                            data-ship-captions='@json(collect($cruise['shipPhotos'])->pluck('text')->values(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)'
                        >
                            @foreach ($cruise['shipPhotos'] as $index => $photo)
                                <button type="button" class="cruise-ship-photo" data-ship-photo-open data-index="{{ $index }}">
                                    <img src="{{ $photo['url'] }}" alt="{{ $photo['text'] ?: $cruise['ship'] }}">
                                    @if ($photo['text'])
                                        <span>{{ $photo['text'] }}</span>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                        <dialog class="cabin-modal" id="ship-photo-modal">
                            <div class="cabin-modal-bar">
                                <p data-ship-photo-title>{{ $cruise['ship'] }}</p>
                                <button type="button" data-ship-photo-close aria-label="Закрыть">×</button>
                            </div>
                            <div class="cabin-modal-gallery">
                                <button type="button" class="cabin-modal-nav" data-ship-photo-prev aria-label="Предыдущее фото">‹</button>
                                <img data-ship-photo-image alt="{{ $cruise['ship'] }}">
                                <button type="button" class="cabin-modal-nav" data-ship-photo-next aria-label="Следующее фото">›</button>
                                <div class="cabin-modal-dots" data-ship-photo-dots></div>
                                <p class="cabin-modal-counter" data-ship-photo-counter></p>
                            </div>
                            <div class="cabin-modal-body">
                                <p data-ship-photo-caption></p>
                            </div>
                        </dialog>
                    @endif
                </section>
            @endif

            @if ($cruise['schemes'] !== [])
                <section class="cruise-block" id="scheme">
                    <h2>Схема корабля</h2>
                    <div class="cruise-schemes">
                        @foreach ($cruise['schemes'] as $scheme)
                            <button type="button" class="cruise-scheme" data-scheme-open="{{ $scheme }}">
                                <img src="{{ $scheme }}" alt="Схема {{ $cruise['ship'] }}">
                                <span>Увеличить</span>
                            </button>
                        @endforeach
                    </div>
                    <dialog class="scheme-modal" id="scheme-modal">
                        <div class="scheme-modal-bar">
                            <p>Схема {{ $cruise['ship'] }}</p>
                            <div>
                                <button type="button" data-scheme-zoom="out" aria-label="Уменьшить">−</button>
                                <button type="button" data-scheme-zoom="reset">100%</button>
                                <button type="button" data-scheme-zoom="in" aria-label="Увеличить схему">+</button>
                                <button type="button" data-scheme-close aria-label="Закрыть">×</button>
                            </div>
                        </div>
                        <div class="scheme-modal-stage">
                            <img alt="Схема {{ $cruise['ship'] }}">
                        </div>
                    </dialog>
                </section>
            @endif

            @if ($cruise['cabins'] !== [])
                <section class="cruise-block" id="cabins">
                    <h2>Каюты и цены</h2>
                    <div class="cruise-cabins">
                        @foreach ($cruise['cabins'] as $cabin)
                            <button
                                type="button"
                                class="cruise-cabin"
                                data-cabin-open
                                data-name="{{ $cabin['name'] }}"
                                data-text="{{ $cabin['text'] }}"
                                data-price="{{ $cabin['price'] ? 'от '.number_format($cabin['price'], 0, ',', ' ').' ₽' : 'Цену уточняйте' }}"
                                data-photos='@json($cabin['photos'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)'
                                data-services='@json($cabin['services'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)'
                            >
                                @if ($cabin['photo'])
                                    <img src="{{ $cabin['photo'] }}" alt="{{ $cabin['name'] }}">
                                @endif
                                <span class="cruise-cabin-copy">
                                    <strong>{{ $cabin['name'] }}</strong>
                                    @if ($cabin['text'])
                                        <span>{{ $cabin['text'] }}</span>
                                    @endif
                                </span>
                                <b>{{ $cabin['price'] ? 'от '.number_format($cabin['price'], 0, ',', ' ').' ₽' : 'Цену уточняйте' }}</b>
                            </button>
                        @endforeach
                    </div>
                    <dialog class="cabin-modal" id="cabin-modal">
                        <div class="cabin-modal-bar">
                            <p data-cabin-title></p>
                            <button type="button" data-cabin-close aria-label="Закрыть">×</button>
                        </div>
                        <div class="cabin-modal-gallery" hidden>
                            <button type="button" class="cabin-modal-nav" data-cabin-prev aria-label="Предыдущее фото">‹</button>
                            <img data-cabin-photo alt="">
                            <button type="button" class="cabin-modal-nav" data-cabin-next aria-label="Следующее фото">›</button>
                            <div class="cabin-modal-dots" data-cabin-dots></div>
                            <p class="cabin-modal-counter" data-cabin-counter></p>
                        </div>
                        <div class="cabin-modal-body">
                            <p data-cabin-text></p>
                            <ul data-cabin-services></ul>
                            <b data-cabin-price></b>
                        </div>
                    </dialog>
                </section>
            @endif
        </div>
    </article>
@endsection

@push('scripts')
    <script>
        (() => {
            const dialog = document.querySelector('#scheme-modal');
            if (dialog) {
                const stage = dialog.querySelector('.scheme-modal-stage');
                const image = stage.querySelector('img');
                const label = dialog.querySelector('[data-scheme-zoom="reset"]');
                let scale = 1;
                let drag = null;

                const paint = () => {
                    image.style.width = Math.round(stage.clientWidth * scale) + 'px';
                    label.textContent = Math.round(scale * 100) + '%';
                };

                document.querySelectorAll('[data-scheme-open]').forEach((button) => {
                    button.addEventListener('click', () => {
                        image.src = button.dataset.schemeOpen;
                        scale = 1;
                        dialog.showModal();
                        paint();
                    });
                });

                dialog.querySelector('[data-scheme-close]').addEventListener('click', () => dialog.close());
                dialog.addEventListener('click', (event) => {
                    if (event.target === dialog) dialog.close();
                });
                dialog.querySelector('[data-scheme-zoom="in"]').addEventListener('click', () => {
                    scale = Math.min(5, Math.round((scale + 0.5) * 10) / 10);
                    paint();
                });
                dialog.querySelector('[data-scheme-zoom="out"]').addEventListener('click', () => {
                    scale = Math.max(1, Math.round((scale - 0.5) * 10) / 10);
                    paint();
                });
                label.addEventListener('click', () => {
                    scale = 1;
                    stage.scrollLeft = 0;
                    stage.scrollTop = 0;
                    paint();
                });

                stage.addEventListener('wheel', (event) => {
                    event.preventDefault();
                    const next = Math.min(5, Math.max(1, scale * (event.deltaY < 0 ? 1.15 : 0.87)));
                    const rect = stage.getBoundingClientRect();
                    const offsetX = stage.scrollLeft + (event.clientX - rect.left);
                    const offsetY = stage.scrollTop + (event.clientY - rect.top);
                    const ratio = next / scale;
                    scale = next;
                    paint();
                    stage.scrollLeft = offsetX * ratio - (event.clientX - rect.left);
                    stage.scrollTop = offsetY * ratio - (event.clientY - rect.top);
                }, { passive: false });

                stage.addEventListener('pointerdown', (event) => {
                    if (event.button !== 0) return;
                    drag = { x: event.clientX, y: event.clientY, left: stage.scrollLeft, top: stage.scrollTop };
                    stage.setPointerCapture(event.pointerId);
                });
                stage.addEventListener('pointermove', (event) => {
                    if (! drag) return;
                    stage.scrollLeft = drag.left - (event.clientX - drag.x);
                    stage.scrollTop = drag.top - (event.clientY - drag.y);
                });
                const stopDrag = () => { drag = null; };
                stage.addEventListener('pointerup', stopDrag);
                stage.addEventListener('pointercancel', stopDrag);
            }
        })();

        (() => {
            const dialog = document.querySelector('#cabin-modal');
            if (! dialog) return;

            const title = dialog.querySelector('[data-cabin-title]');
            const text = dialog.querySelector('[data-cabin-text]');
            const price = dialog.querySelector('[data-cabin-price]');
            const services = dialog.querySelector('[data-cabin-services]');
            const gallery = dialog.querySelector('.cabin-modal-gallery');
            const photo = dialog.querySelector('[data-cabin-photo]');
            const dots = dialog.querySelector('[data-cabin-dots]');
            const counter = dialog.querySelector('[data-cabin-counter]');
            const prev = dialog.querySelector('[data-cabin-prev]');
            const next = dialog.querySelector('[data-cabin-next]');
            let photos = [];
            let index = 0;

            const parseList = (value) => {
                try {
                    const list = JSON.parse(value || '[]');
                    return Array.isArray(list) ? list.filter((item) => typeof item === 'string' && item !== '') : [];
                } catch (_) {
                    return [];
                }
            };

            const paint = () => {
                if (photos.length === 0) {
                    gallery.hidden = true;
                    photo.removeAttribute('src');
                    photo.alt = '';
                    return;
                }

                gallery.hidden = false;
                photo.src = photos[index];
                photo.alt = title.textContent || '';
                counter.textContent = (index + 1) + ' / ' + photos.length;
                dots.querySelectorAll('button').forEach((dot, dotIndex) => {
                    dot.classList.toggle('is-active', dotIndex === index);
                });
                const many = photos.length > 1;
                prev.hidden = ! many;
                next.hidden = ! many;
                counter.hidden = ! many;
                dots.hidden = ! many;
            };

            const open = (button) => {
                title.textContent = button.dataset.name || '';
                text.textContent = button.dataset.text || '';
                text.hidden = ! button.dataset.text;
                price.textContent = button.dataset.price || '';
                services.replaceChildren();
                parseList(button.dataset.services).forEach((item) => {
                    const li = document.createElement('li');
                    li.textContent = item;
                    services.append(li);
                });
                services.hidden = services.children.length === 0;
                photos = parseList(button.dataset.photos);
                index = 0;
                dots.replaceChildren();
                photos.forEach((_, photoIndex) => {
                    const dot = document.createElement('button');
                    dot.type = 'button';
                    dot.setAttribute('aria-label', 'Фото ' + (photoIndex + 1));
                    dot.addEventListener('click', () => {
                        index = photoIndex;
                        paint();
                    });
                    dots.append(dot);
                });
                paint();
                dialog.showModal();
            };

            document.querySelectorAll('[data-cabin-open]').forEach((button) => {
                button.addEventListener('click', () => open(button));
            });
            dialog.querySelector('[data-cabin-close]').addEventListener('click', () => dialog.close());
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) dialog.close();
            });
            prev.addEventListener('click', () => {
                if (photos.length < 2) return;
                index = (index - 1 + photos.length) % photos.length;
                paint();
            });
            next.addEventListener('click', () => {
                if (photos.length < 2) return;
                index = (index + 1) % photos.length;
                paint();
            });
            dialog.addEventListener('keydown', (event) => {
                if (! dialog.open || photos.length < 2) return;
                if (event.key === 'ArrowLeft') {
                    event.preventDefault();
                    prev.click();
                }
                if (event.key === 'ArrowRight') {
                    event.preventDefault();
                    next.click();
                }
            });
        })();

        (() => {
            const grid = document.querySelector('.cruise-ship-photos');
            const dialog = document.querySelector('#ship-photo-modal');
            if (! grid || ! dialog) return;

            const parseList = (value) => {
                try {
                    const list = JSON.parse(value || '[]');
                    return Array.isArray(list) ? list.map((item) => typeof item === 'string' ? item : '') : [];
                } catch (_) {
                    return [];
                }
            };

            const photos = parseList(grid.dataset.shipPhotos);
            const captions = parseList(grid.dataset.shipCaptions);
            const title = dialog.querySelector('[data-ship-photo-title]');
            const image = dialog.querySelector('[data-ship-photo-image]');
            const caption = dialog.querySelector('[data-ship-photo-caption]');
            const dots = dialog.querySelector('[data-ship-photo-dots]');
            const counter = dialog.querySelector('[data-ship-photo-counter]');
            const prev = dialog.querySelector('[data-ship-photo-prev]');
            const next = dialog.querySelector('[data-ship-photo-next]');
            let index = 0;

            const paint = () => {
                if (photos.length === 0) return;
                const text = captions[index] || '';
                image.src = photos[index];
                image.alt = text || title.textContent || '';
                caption.textContent = text;
                caption.hidden = text === '';
                counter.textContent = (index + 1) + ' / ' + photos.length;
                dots.querySelectorAll('button').forEach((dot, dotIndex) => {
                    dot.classList.toggle('is-active', dotIndex === index);
                });
                const many = photos.length > 1;
                prev.hidden = ! many;
                next.hidden = ! many;
                counter.hidden = ! many;
                dots.hidden = ! many || photos.length > 12;
            };

            const open = (start) => {
                index = Math.max(0, Math.min(start, photos.length - 1));
                if (dots.children.length === 0 && photos.length <= 12) {
                    photos.forEach((_, photoIndex) => {
                        const dot = document.createElement('button');
                        dot.type = 'button';
                        dot.setAttribute('aria-label', 'Фото ' + (photoIndex + 1));
                        dot.addEventListener('click', () => {
                            index = photoIndex;
                            paint();
                        });
                        dots.append(dot);
                    });
                }
                paint();
                dialog.showModal();
            };

            grid.querySelectorAll('[data-ship-photo-open]').forEach((button) => {
                button.addEventListener('click', () => open(Number(button.dataset.index || 0)));
            });
            dialog.querySelector('[data-ship-photo-close]').addEventListener('click', () => dialog.close());
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) dialog.close();
            });
            prev.addEventListener('click', () => {
                if (photos.length < 2) return;
                index = (index - 1 + photos.length) % photos.length;
                paint();
            });
            next.addEventListener('click', () => {
                if (photos.length < 2) return;
                index = (index + 1) % photos.length;
                paint();
            });
            dialog.addEventListener('keydown', (event) => {
                if (! dialog.open || photos.length < 2) return;
                if (event.key === 'ArrowLeft') {
                    event.preventDefault();
                    prev.click();
                }
                if (event.key === 'ArrowRight') {
                    event.preventDefault();
                    next.click();
                }
            });
        })();
    </script>
@endpush
