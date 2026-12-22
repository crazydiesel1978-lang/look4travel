@php
    $thumb = $day->imageUrl()
        ?: ($day->attractions->first(fn ($sight) => $sight->type !== 'hotel' && $sight->photoUrls())?->photoUrls()[0]
        ?? $day->attractions->first(fn ($sight) => $sight->photoUrls())?->photoUrls()[0]);
@endphp
<details class="day" @if (! empty($open)) open @endif>
    <summary>
        @if ($thumb)
            <img class="day-thumb" src="{{ $thumb }}" alt="" loading="lazy" width="72" height="54">
        @else
            <span class="day-thumb day-thumb-empty"></span>
        @endif
        <span class="day-title">
            <b>{{ $day->day_label }}</b>
            <span>{{ $day->cities ?: 'Программа дня' }}</span>
        </span>
        @php
            $highlights = $day->attractions
                ->reject(fn ($sight) => $sight->type === 'hotel' || in_array($sight->name, $day->cityNames(), true))
                ->pluck('name')
                ->map(fn ($name) => \App\Support\TourCopy::line($name) ?: $name);
        @endphp
        <span class="day-teaser">{{ $highlights->isNotEmpty() ? $highlights->take(3)->implode(' · ').($highlights->count() > 3 ? ' +'.($highlights->count() - 3) : '') : $day->teaser() }}</span>
        <span class="day-chevron" aria-hidden="true"></span>
    </summary>

    <div class="day-content">
        @php
            $slides = [];
            if ($day->imageUrl()) {
                $slides[] = ['src' => $day->imageUrl(), 'caption' => trim($day->day_label.' · '.$day->cities, ' ·')];
            }
            $dayPlaces = $day->attractions
                ->merge($day->links->pluck('attraction')->filter())
                ->unique('id')
                ->sortBy(fn ($sight) => $sight->type === 'hotel' ? 1 : 0);
            foreach ($dayPlaces as $place) {
                foreach ($place->photoUrls() as $photo) {
                    $slides[] = ['src' => $photo, 'caption' => \App\Support\TourCopy::line($place->name) ?: $place->name, 'sight' => filled($place->description) ? $place->id : null];
                }
            }
        @endphp
        @if ($slides !== [])
            @include('partials.gallery', ['slides' => $slides, 'class' => 'day-gallery'])
        @endif
        <div class="day-text">
            @foreach ($day->linkedBlocks($day->imageUrl()) as $block)
                @if ($block['type'] === 'ul')
                    <ul>
                        @foreach ($block['items'] as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                @else
                    <p>{{ $block['items'][0] }}</p>
                @endif
            @endforeach

            @php
                $dayCities = collect($day->cityNames())->map(fn ($name) => $cities->get($name))->filter();
                $daySights = $day->attractions->reject(fn ($sight) => $dayCities->contains('id', $sight->id));
            @endphp

            @if ($dayCities->isNotEmpty() || $daySights->isNotEmpty())
                <div class="chips">
                    @foreach ($dayCities as $city)
                        <button class="chip chip-city" type="button" data-sight="{{ $city->id }}" data-image="{{ $day->imageUrl() }}">{{ \App\Support\TourCopy::line($city->name) ?: $city->name }}</button>
                    @endforeach
                    @foreach ($daySights as $sight)
                        @if (filled($sight->description))
                            <button class="chip @if ($sight->type === 'hotel') chip-hotel @endif" type="button" data-sight="{{ $sight->id }}" data-image="{{ $day->imageUrl() }}">{{ \App\Support\TourCopy::line($sight->name) ?: $sight->name }}</button>
                        @else
                            <span class="chip chip-plain">{{ \App\Support\TourCopy::line($sight->name) ?: $sight->name }}</span>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</details>
