@if ($tours->isNotEmpty())
    @php
        $covers = \App\Models\Tour::uniqueCovers($tours);
        $sortable = ! empty($sortable);
        $currentSort = \App\Support\TourListSorter::normalize($sort ?? null);
    @endphp
    <section class="popular destination-tours" id="tours">
        <div class="wrap">
            <div class="section-head">
                <h2>{!! $heading ?? 'Туры' !!}</h2>
                <div class="tour-list-tools">
                    @if ($sortable)
                        <form class="tour-sort" method="get" action="{{ url()->current() }}#tours">
                            <label class="tour-sort-label" for="tour-sort">Сортировка</label>
                            <select class="tour-sort-select" id="tour-sort" name="sort" onchange="this.form.submit()">
                                @foreach (\App\Support\TourListSorter::options() as $value => $label)
                                    <option value="{{ $value }}" @selected($currentSort === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </form>
                    @endif
                    @include('partials.currency-switch')
                </div>
            </div>
            <div class="tour-grid">
                @foreach ($tours as $tour)
                    @php $cover = $covers[$tour->id] ?? null; @endphp
                    <article class="tour-card">
                        <a class="tour-card-link" href="{{ route('tours.show', $tour) }}">
                            <div class="tour-card-media">
                                <span class="tour-card-photo" @if ($cover) style="background-image: url('{{ $cover }}')" @endif></span>
                                <div class="tour-card-badges">
                                    <span class="tour-card-badge">{{ $tour->country ?: 'Тур' }}</span>
                                    @if ($tour->nights)
                                        <span class="tour-card-badge is-dark">{{ $tour->nights }} ночей</span>
                                    @endif
                                </div>
                            </div>
                            <div class="tour-card-body">
                                <h3>{{ $tour->title }}</h3>
                                @if ($tour->route)
                                    <p class="tour-card-route">{{ $tour->route }}</p>
                                @endif
                                <div class="tour-card-meta">
                                    @if ($tour->offer('USD') || $tour->offer('RUB'))
                                        <b class="money" data-usd="{{ $tour->offer('USD') }}" data-rub="{{ $tour->offer('RUB') }}">{{ $tour->offer($tour->pricedIn()) ?: $tour->fromPriceLabel() }}</b>
                                    @endif
                                    @if ($date = $tour->nextDeparture())
                                        <span class="tour-card-date">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                                <path d="M7 3v3M17 3v3M4 9h16M6 5h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                            {{ $date->format('d.m.Y') }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </a>
                        <div class="tour-card-actions">
                            <a class="tour-card-more" href="{{ route('tours.show', $tour) }}">Подробнее</a>
                            <button
                                class="tour-order-btn is-compact"
                                type="button"
                                data-tour-order-open
                                data-order-heading="Заказать тур"
                                data-tour-title="{{ $tour->title }}"
                                data-order-url="{{ route('tours.order', $tour) }}"
                            >Заказать</button>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif
