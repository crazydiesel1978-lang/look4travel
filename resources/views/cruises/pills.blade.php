@if (! empty($buttons))
    <nav class="cruise-pills" aria-label="Подборки круизов">
        @foreach ($buttons as $button)
            @php
                $link = $button['link'];
                $current = collect($filters ?? [])->except('page');
                $active = $current->count() === count($link)
                    && collect($link)->every(fn ($value, $key) => (string) $current->get($key) === (string) $value);
            @endphp
            <a href="{{ route('cruises.index', $link) }}" @class(['is-active' => $active])>
                {{ $button['title'] }}
                @if ($button['count'])
                    <span>{{ $button['count'] }}</span>
                @endif
            </a>
        @endforeach
    </nav>
@endif
