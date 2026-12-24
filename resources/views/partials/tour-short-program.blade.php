@if ($days->isNotEmpty())
    <details class="tour-short-block">
        <summary>
            <span>Краткая программа</span>
            <span class="tour-short-count">{{ $days->count() }} {{ $days->count() === 1 ? 'день' : ($days->count() < 5 ? 'дня' : 'дней') }}</span>
        </summary>
        <ol class="tour-short-program">
            @foreach ($days as $day)
                <li>
                    <b>{{ $day->day_label }}</b>
                    <span class="tour-short-place">{!! $day->linkedCities($day->imageUrl()) !!}</span>
                    <span class="tour-short-text">{!! $day->linkedBrief($day->imageUrl()) !!}</span>
                </li>
            @endforeach
        </ol>
    </details>
@endif
