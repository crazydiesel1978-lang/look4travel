@extends('layouts.site')

@php
    use App\Support\Seo;
    $seoTourDescription = Seo::truncate($tour->marketingSummary(), 180);
    $seoTourImage = $tour->coverUrl() ?: '/images/logo.png';
@endphp

@section('title', $tour->title.' — Look4travel')
@section('meta_description', $seoTourDescription)
@section('canonical', route('tours.show', $tour, false))
@section('og_type', 'article')
@section('og_image', $seoTourImage)

@push('jsonld')
    @php
        $tourUrl = Seo::absolute(route('tours.show', $tour, false));
        $tourSchema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'TouristTrip',
            'name' => $tour->title,
            'description' => $seoTourDescription,
            'url' => $tourUrl,
            'image' => Seo::absolute($seoTourImage),
            'touristType' => 'Leisure',
            'itinerary' => $tour->route ?: null,
            'provider' => [
                '@type' => 'TravelAgency',
                'name' => 'Look4travel',
                'url' => Seo::baseUrl().'/',
            ],
        ], fn ($value) => $value !== null && $value !== '');

        $lowestOffer = $tour->lowestOffer();

        $productSchema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $tour->title,
            'description' => $seoTourDescription,
            'url' => $tourUrl,
            'image' => Seo::absolute($seoTourImage),
            'brand' => [
                '@type' => 'Brand',
                'name' => 'Look4travel',
            ],
            'offers' => $lowestOffer ? [
                '@type' => 'Offer',
                'url' => $tourUrl,
                'priceCurrency' => $lowestOffer['currency'],
                'price' => number_format($lowestOffer['amount'], 2, '.', ''),
                'availability' => 'https://schema.org/InStock',
                'seller' => [
                    '@type' => 'TravelAgency',
                    'name' => 'Look4travel',
                    'url' => Seo::baseUrl().'/',
                ],
            ] : null,
        ], fn ($value) => $value !== null && $value !== '');

        $countryPath = match (mb_strtolower(trim((string) $tour->country))) {
            'китай' => '/kitaj',
            'египет' => '/egypt',
            'вьетнам' => '/vietnam',
            'таиланд', 'тайланд' => '/thailand',
            'мальдивы' => '/maldives',
            'турция' => '/turkey',
            'россия' => '/russian',
            default => null,
        };
        $breadcrumbSchema = Seo::breadcrumbList(array_values(array_filter([
            ['name' => 'Главная', 'url' => '/'],
            $countryPath ? ['name' => $tour->country, 'url' => $countryPath] : ['name' => 'Туры', 'url' => '/'],
            ['name' => $tour->title, 'url' => route('tours.show', $tour, false)],
        ])));
    @endphp
    <script type="application/ld+json">{!! json_encode($tourSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <script type="application/ld+json">{!! json_encode($productSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush

@section('content')
    @php
        $fromPrice = $tour->offer($tour->pricedIn()) ?: $tour->fromPriceLabel();
        $priceIsFrom = ! $tour->showsPriceDirectory();
        $stripFrom = static fn (?string $value): ?string => $value
            ? trim((string) preg_replace('/^от\s+/ui', '', $value))
            : null;
        $fromPriceDisplay = $priceIsFrom ? $stripFrom($fromPrice) : $fromPrice;
        $fromPriceUsd = $priceIsFrom ? $stripFrom($tour->offer('USD')) : $tour->offer('USD');
        $fromPriceRub = $priceIsFrom ? $stripFrom($tour->offer('RUB')) : $tour->offer('RUB');
        $nextDate = $tour->nextDeparture();
        $programDays = $programDays ?? $tour->days;
        $covers = [];
        foreach ($programDays as $day) {
            if (str_contains(mb_strtolower((string) $day->cities), 'вылет')) {
                continue;
            }
            if ($day->imageUrl()) {
                $covers[] = $day->imageUrl();
            }
            foreach ($day->attractions as $sight) {
                if ($sight->type === 'hotel') {
                    continue;
                }
                $photo = $sight->photoUrls()[0] ?? null;
                if ($photo) {
                    $covers[] = $photo;
                }
            }
        }
        $covers = array_slice(array_values(array_unique($covers)), 0, 7);
        $includedItems = collect(preg_split('/\R/u', (string) $tour->included))
            ->map(fn ($line) => trim(ltrim(trim($line), '•')))
            ->filter(fn ($line) => $line !== '' && ! str_contains($line, '|'))
            ->values();
        $excludedItems = collect(preg_split('/\R/u', (string) $tour->excluded))
            ->map(fn ($line) => trim(ltrim(trim($line), '•')))
            ->filter(fn ($line) => $line !== '' && ! str_contains($line, '|'))
            ->values();
        $hotelItems = collect(preg_split('/\R/u', (string) $tour->hotels))
            ->map(fn ($line) => trim(ltrim(trim($line), '•')))
            ->filter(fn ($line) => $line !== '')
            ->values();
        $noteItems = collect(preg_split('/\R/u', (string) $tour->notes))
            ->map(fn ($line) => trim(ltrim(trim($line), '•')))
            ->filter(fn ($line) => $line !== '')
            ->values();
        $money = fn ($usd, $rub) => [
            'usd' => \App\Models\Tour::formatMoney($usd, 'USD'),
            'rub' => \App\Models\Tour::formatMoney($rub, 'RUB'),
            'shown' => $tour->pricedIn() === 'USD' && $usd
                ? \App\Models\Tour::formatMoney($usd, 'USD')
                : \App\Models\Tour::formatMoney($rub ?: $usd, $rub ? 'RUB' : 'USD'),
        ];
    @endphp

    <article class="tour">
        <header class="tour-head">
            @if ($covers !== [])
                <div class="tour-collage" aria-hidden="true">
                    @foreach ($covers as $cover)
                        <span style="background-image: url('{{ $cover }}')"></span>
                    @endforeach
                </div>
            @endif
            <div class="wrap tour-head-grid">
                <div>
                    <a class="back-link" href="{{ route('home') }}">← Все туры</a>
                    <p class="eyebrow">{{ $tour->country ?: 'Тур' }}</p>
                    <h1>{{ $tour->title }}</h1>
                    <p class="tour-summary">{{ $tour->marketingSummary() }}</p>
                    @if ($tour->route)
                        <p class="tour-route">{{ $tour->route }}</p>
                    @endif
                    <ul class="tour-facts">
                        @if ($tour->nights)
                            <li>{{ $tour->nights }} ночей</li>
                        @endif
                        @if ($tour->hasProgramVariants())
                            <li>{{ $tour->programVariants->count() }} варианта программы</li>
                        @elseif ($programDays->isNotEmpty())
                            <li>{{ $programDays->count() }} дней в программе</li>
                        @endif
                        @if ($tour->visa)
                            <li title="{{ $tour->visa }}">Виза: {{ \Illuminate\Support\Str::limit($tour->visa, 34) }}</li>
                        @endif
                    </ul>
                </div>

                <aside class="price-card">
                    @if ($fromPrice)
                        <div class="price-card-line">
                            <span>{{ $priceIsFrom ? 'Цена от' : 'Стоимость' }}</span>
                            @include('partials.currency-switch')
                        </div>
                        <strong class="money" data-usd="{{ $fromPriceUsd }}" data-rub="{{ $fromPriceRub }}">{{ $fromPriceDisplay }}</strong>
                        <small>за человека при двухместном размещении</small>
                    @elseif ($priceIsFrom)
                        <div class="price-card-line">
                            <span>Цена от</span>
                        </div>
                        <strong>по запросу</strong>
                        <small>актуальную стоимость уточнит менеджер</small>
                    @endif
                    @if ($nextDate)
                        <p>Ближайший заезд <b>{{ $nextDate->format('d.m.Y') }}</b></p>
                    @endif
                    @if ($tour->flight)
                        <p>{{ \Illuminate\Support\Str::ucfirst($tour->flight) }}</p>
                    @endif
                    @if ($tour->upcomingPrices()->isNotEmpty())
                        <a class="price-card-link" href="#dates">
                            {{ $tour->showsPriceDirectory() ? 'Все даты' : 'Даты заездов' }}
                            · {{ $tour->upcomingPrices()->count() }}
                        </a>
                    @endif
                    <button
                        class="tour-order-btn"
                        type="button"
                        data-tour-order-open
                        data-order-heading="Заказать тур"
                        data-tour-title="{{ $tour->title }}"
                        data-order-url="{{ route('tours.order', $tour) }}"
                    >Заказать</button>
                </aside>
            </div>
        </header>

        <div class="wrap tour-body">
            @if ($tour->hasProgramVariants())
                <section class="tour-section" id="program">
                    <div class="section-head">
                        <h2>Программа тура</h2>
                        <button class="text-button" type="button" data-toggle-days>Раскрыть всё</button>
                    </div>
                    <div class="program-variants">
                        @foreach ($tour->programVariants as $variant)
                            <details class="program-variant" @if ($loop->first) open @endif>
                                <summary>
                                    <span class="program-variant-copy">
                                        <b>{{ $variant->title }}</b>
                                        <span>{{ $variant->summary() }}</span>
                                    </span>
                                    <span class="program-variant-chevron" aria-hidden="true"></span>
                                </summary>
                                <div class="days">
                                    @foreach ($variant->days as $day)
                                        @include('partials.tour-day', ['day' => $day, 'cities' => $cities, 'open' => $loop->first])
                                    @endforeach
                                </div>
                            </details>
                        @endforeach
                    </div>
                </section>
            @elseif ($programDays->isNotEmpty())
                <section class="tour-section" id="program">
                    <div class="section-head">
                        <h2>Программа по дням</h2>
                        <button class="text-button" type="button" data-toggle-days>Раскрыть все</button>
                    </div>
                    <div class="days">
                        @foreach ($programDays as $day)
                            @include('partials.tour-day', ['day' => $day, 'cities' => $cities, 'open' => $loop->first])
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($includedItems->isNotEmpty() || $excludedItems->isNotEmpty())
                <section class="tour-section include-grid">
                    @if ($includedItems->isNotEmpty())
                        <details class="info-card info-yes">
                            <summary>Включено <span>{{ $includedItems->count() }}</span></summary>
                            <ul>
                                @foreach ($includedItems as $item)
                                    <li>{{ $item }}</li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                    @if ($excludedItems->isNotEmpty())
                        <details class="info-card info-no">
                            <summary>Не включено <span>{{ $excludedItems->count() }}</span></summary>
                            <ul>
                                @foreach ($excludedItems as $item)
                                    <li>{{ $item }}</li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </section>
            @endif

            @if ($hotelItems->isNotEmpty())
                <section class="tour-section">
                    <div class="section-head">
                        <h2>Размещение по программе</h2>
                    </div>
                    <ul class="tour-list">
                        @foreach ($hotelItems as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($noteItems->isNotEmpty())
                <section class="tour-section">
                    <div class="section-head">
                        <h2>Дополнительно</h2>
                    </div>
                    <ul class="tour-list">
                        @foreach ($noteItems as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @php
                $datedPrices = $tour->upcomingPrices();
            @endphp
            @if ($tour->showsPriceDirectory() && $datedPrices->isNotEmpty())
                <section class="tour-section" id="dates">
                    <div class="section-head">
                        <h2>Даты и цены</h2>
                        @include('partials.currency-switch')
                    </div>
                    <div class="price-scroll">
                        <table class="price-table">
                            <thead>
                                <tr>
                                    <th>Заезд</th>
                                    <th>Ночей</th>
                                    <th>1/2 DBL</th>
                                    <th>SNGL</th>
                                    <th>TRPL</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($datedPrices as $price)
                                    @php
                                        $dbl = $money($price->price_dbl_usd, $price->price_dbl_rub);
                                        $sngl = $money($price->price_sngl_usd, $price->price_sngl_rub);
                                        $trpl = $money($price->price_trpl_usd, $price->price_trpl_rub);
                                    @endphp
                                    <tr @class(['is-new-year' => $price->isNewYearDeparture()])>
                                        <td>
                                            <b>{{ $price->depart_on?->format('d.m.Y') ?: '—' }}</b>
                                            @if ($price->isNewYearDeparture())
                                                <span class="tour-date-ny" title="Новогодний заезд" aria-label="Новогодний заезд">🎄</span>
                                            @endif
                                        </td>
                                        <td>{{ $price->nights ?: '—' }}</td>
                                        <td><span class="money" data-usd="{{ $dbl['usd'] }}" data-rub="{{ $dbl['rub'] }}">{{ $dbl['shown'] }}</span></td>
                                        <td><span class="money" data-usd="{{ $sngl['usd'] }}" data-rub="{{ $sngl['rub'] }}">{{ $sngl['shown'] }}</span></td>
                                        <td><span class="money" data-usd="{{ $trpl['usd'] }}" data-rub="{{ $trpl['rub'] }}">{{ $trpl['shown'] }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($room = $datedPrices->pluck('room')->filter()->first())
                        <p class="muted">Номер и питание: {{ $room }}</p>
                    @endif
                </section>
            @elseif ($datedPrices->isNotEmpty())
                <section class="tour-section" id="dates">
                    <div class="section-head">
                        <h2>Даты заездов</h2>
                    </div>
                    @php
                        $months = $datedPrices
                            ->filter(fn ($price) => $price->depart_on !== null)
                            ->groupBy(fn ($price) => $price->depart_on->format('Y-m'));
                        $weekdays = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'];
                    @endphp
                    @if ($months->count() >= 1 && $datedPrices->count() >= 4)
                        <div class="depart-calendar" data-depart-calendar>
                            @foreach ($months as $ym => $monthPrices)
                                @php
                                    $monthStart = \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $ym.'-01')->startOfMonth();
                                    $available = $monthPrices->keyBy(fn ($price) => $price->depart_on->format('Y-m-d'));
                                    $pad = ($monthStart->dayOfWeekIso + 6) % 7; // Monday-first
                                    $daysInMonth = $monthStart->daysInMonth;
                                @endphp
                                <div class="depart-month">
                                    @php
                                        $ruMonths = [1=>'Январь',2=>'Февраль',3=>'Март',4=>'Апрель',5=>'Май',6=>'Июнь',7=>'Июль',8=>'Август',9=>'Сентябрь',10=>'Октябрь',11=>'Ноябрь',12=>'Декабрь'];
                                    @endphp
                                    <h3>{{ $ruMonths[(int) $monthStart->month] }} {{ $monthStart->year }}</h3>
                                    <div class="depart-weekdays">
                                        @foreach ($weekdays as $label)
                                            <span>{{ $label }}</span>
                                        @endforeach
                                    </div>
                                    <div class="depart-grid">
                                        @for ($i = 0; $i < $pad; $i++)
                                            <span class="depart-cell is-empty"></span>
                                        @endfor
                                        @for ($day = 1; $day <= $daysInMonth; $day++)
                                            @php
                                                $date = $monthStart->copy()->day($day);
                                                $key = $date->toDateString();
                                                $price = $available->get($key);
                                            @endphp
                                            @if ($price)
                                                <button
                                                    type="button"
                                                    class="depart-cell is-available @if ($price->isNewYearDeparture()) is-new-year @endif"
                                                    data-depart-date="{{ $key }}"
                                                    data-depart-nights="{{ $price->nights }}"
                                                    data-depart-variant="{{ $price->tour_program_variant_id }}"
                                                    title="Забронировать {{ $date->format('d.m.Y') }}"
                                                >{{ $day }}</button>
                                            @else
                                                <span class="depart-cell">{{ $day }}</span>
                                            @endif
                                        @endfor
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <p class="depart-hint muted">Нажмите на выделенную дату, чтобы оставить заявку на этот заезд.</p>
                    @else
                        <ul class="tour-dates">
                            @foreach ($datedPrices as $price)
                                <li @class(['is-new-year' => $price->isNewYearDeparture()])>
                                    <b>
                                        {{ $price->depart_on?->format('d.m.Y') }}
                                        @if ($price->isNewYearDeparture())
                                            <span class="tour-date-ny" title="Новогодний заезд" aria-label="Новогодний заезд">🎄</span>
                                        @endif
                                    </b>
                                    @if ($price->nights)
                                        <span>{{ $price->nights }} ночей</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($fromPrice)
                        <p class="muted">Цена от — {{ $fromPriceDisplay ?: $fromPrice }} за человека</p>
                    @else
                        <p class="muted">Цена от — по запросу, уточнит менеджер</p>
                    @endif
                </section>
            @endif
        </div>
    </article>

    @foreach ($sights as $sight)
        <template id="sight-{{ $sight->id }}">
            @include('partials.gallery', [
                'slides' => array_map(fn ($src) => ['src' => $src], $sight->photoUrls()),
                'class' => 'dialog-gallery',
            ])
            <p class="sight-place">{{ collect([$sight->type === 'hotel' ? 'Отель' : null, $sight->city !== $sight->name ? $sight->city : null, $sight->country])->filter()->implode(' · ') }}</p>
            <h2>{{ $sight->name }}</h2>
            @foreach ($sight->paragraphs() as $paragraph)
                <p>{{ $paragraph }}</p>
            @endforeach
        </template>
    @endforeach

    <dialog class="sight-dialog" id="sight-dialog" aria-label="Описание">
        <button class="dialog-close" type="button" data-close-dialog aria-label="Закрыть">×</button>
        <div class="sight-dialog-body" data-dialog-body></div>
    </dialog>
@endsection

@push('scripts')
    <script>
        (() => {
            const dialog = document.getElementById('sight-dialog');
            const body = dialog?.querySelector('[data-dialog-body]');

            document.addEventListener('click', (event) => {
                const trigger = event.target.closest('[data-sight]');
                if (trigger && dialog && body) {
                    const template = document.getElementById('sight-' + trigger.dataset.sight);
                    if (!template) return;
                    body.replaceChildren(template.content.cloneNode(true));
                    if (trigger.dataset.image && !body.querySelector('[data-gallery]')) {
                        const cover = document.createElement('img');
                        cover.className = 'sight-dialog-cover';
                        cover.src = trigger.dataset.image;
                        cover.alt = '';
                        body.prepend(cover);
                    }
                    dialog.showModal();
                    body.scrollTop = 0;
                    return;
                }

                const step = event.target.closest('[data-gallery-step]');
                if (step) {
                    const track = step.closest('[data-gallery]').querySelector('[data-gallery-track]');
                    const count = track.children.length;
                    const current = Math.round(track.scrollLeft / track.clientWidth);
                    const next = (current + Number(step.dataset.galleryStep) + count) % count;
                    track.scrollTo({ left: next * track.clientWidth, behavior: 'smooth' });
                    return;
                }

                if (event.target.closest('[data-close-dialog]') || event.target === dialog) {
                    dialog.close();
                }

                const toggle = event.target.closest('[data-toggle-days]');
                if (toggle) {
                    const days = [...document.querySelectorAll('.day, .program-variant')];
                    const open = days.some((day) => !day.open);
                    days.forEach((day) => { day.open = open; });
                    toggle.textContent = open ? 'Свернуть всё' : 'Раскрыть всё';
                }

                const depart = event.target.closest('[data-depart-date]');
                if (depart) {
                    const orderBtn = document.querySelector('[data-tour-order-open]');
                    if (orderBtn) {
                        const date = depart.getAttribute('data-depart-date');
                        const nights = depart.getAttribute('data-depart-nights');
                        const label = [date, nights ? (nights + ' ночей') : null].filter(Boolean).join(', ');
                        orderBtn.setAttribute('data-order-heading', 'Заказать тур на ' + date);
                        orderBtn.dataset.prefillComment = 'Интересует заезд ' + label;
                        orderBtn.click();
                    }
                }
            });

            document.addEventListener('scroll', (event) => {
                const track = event.target instanceof Element && event.target.matches('[data-gallery-track]') ? event.target : null;
                const counter = track?.closest('[data-gallery]').querySelector('[data-gallery-count]');
                if (counter) {
                    counter.textContent = (Math.round(track.scrollLeft / track.clientWidth) + 1) + ' / ' + track.children.length;
                }
            }, true);
        })();
    </script>
@endpush
