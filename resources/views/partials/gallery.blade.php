@php
    /** @var list<array{src: string, caption?: ?string, sight?: ?int}> $slides */
    $slides = array_values($slides);
@endphp

@if ($slides !== [])
    <div class="gallery {{ $class ?? '' }}" data-gallery>
        <div class="gallery-track" data-gallery-track>
            @foreach ($slides as $slide)
                <figure class="gallery-slide">
                    <img src="{{ $slide['src'] }}" alt="{{ $slide['caption'] ?? '' }}" @if (! $loop->first) loading="lazy" @endif>
                    @if (! empty($slide['caption']))
                        <figcaption>
                            @if (! empty($slide['sight']))
                                <button type="button" data-sight="{{ $slide['sight'] }}" data-image="{{ $slide['src'] }}">{{ $slide['caption'] }}</button>
                            @else
                                {{ $slide['caption'] }}
                            @endif
                        </figcaption>
                    @endif
                </figure>
            @endforeach
        </div>
        @if (count($slides) > 1)
            <button class="gallery-nav gallery-prev" type="button" data-gallery-step="-1" aria-label="Предыдущее фото">‹</button>
            <button class="gallery-nav gallery-next" type="button" data-gallery-step="1" aria-label="Следующее фото">›</button>
            <span class="gallery-count" data-gallery-count>1 / {{ count($slides) }}</span>
        @endif
    </div>
@endif
