@php
    $accent = $accent ?? '#1f8a70';
    $moduleId = $moduleId ?? null;
    $backUrl = $backUrl ?? url('/maldives');
    $eyebrow = $eyebrow ?? 'Мальдивы · Look4travel';
    $backLabel = $backLabel ?? 'Все про Мальдивы';
@endphp

<article class="destination-page reef-page" style="--dest-accent: {{ $accent }}">
    <section class="destination-hero" style="--destination-hero-image: url('{{ $image }}')">
        <div class="destination-hero-photo" aria-hidden="true"></div>
        <div class="destination-hero-shade" aria-hidden="true"></div>
        <div class="wrap destination-hero-inner">
            <p class="eyebrow">{{ $eyebrow }}</p>
            <h1>{!! $heading !!}</h1>
            <p class="destination-hero-lead">{{ $lead }}</p>
            <div class="destination-hero-actions">
                <a class="destination-btn is-primary" href="#search">Смотреть варианты</a>
                <a class="destination-btn is-ghost" href="{{ $backUrl }}">{{ $backLabel }}</a>
            </div>
        </div>
    </section>

    <section class="reef-search wrap" id="search">
        <div class="reef-search-panel">
            <div class="reef-search-head">
                <h2>{{ $searchTitle }}</h2>
                <p>{{ $searchLead }}</p>
            </div>
            @if ($moduleId)
                <div class="reef-widget">
                    <div class="tv-country tv-moduleid-{{ $moduleId }}"></div>
                </div>
            @endif
            @include('partials.tourvisor-callback', ['context' => $helpContext])
        </div>
    </section>
</article>
