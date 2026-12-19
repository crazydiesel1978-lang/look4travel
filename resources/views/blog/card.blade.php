@php
    $photos = $post->photos();
    $playableVideo = $post->playableVideoUrl();
    $hasSlider = count($photos) > 1;
    $hasVideo = filled($playableVideo);
    $hasMedia = $photos !== [] || $hasVideo || filled($post->video_poster);
    $showUrl = route('blog.show', $post);
@endphp
<article
    @class(['blog-card', 'has-video' => $hasVideo, 'has-media' => $hasMedia])
    data-blog-post-id="{{ $post->id }}"
    data-blog-view-url="{{ route('blog.view', $post) }}"
>
    @if ($hasMedia)
        <div class="blog-card-media">
            @if ($playableVideo)
                <a class="blog-card-media-link" href="{{ $showUrl }}" aria-label="{{ $post->title() }}">
                    <video
                        class="blog-card-video"
                        muted
                        playsinline
                        preload="metadata"
                        @if ($post->video_poster) poster="{{ $post->video_poster }}" @endif
                        src="{{ $playableVideo }}"
                    ></video>
                </a>
            @elseif ($post->video_poster)
                <a class="blog-card-media-link" href="{{ $showUrl }}" aria-label="{{ $post->title() }}">
                    <img class="blog-card-photo" src="{{ $post->video_poster }}" alt="{{ $post->title(80) }}" loading="lazy">
                </a>
            @elseif ($hasSlider)
                <div class="blog-slider" data-blog-slider>
                    <div class="blog-slider-track">
                        @foreach ($photos as $photo)
                            <a href="{{ $showUrl }}" aria-label="{{ $post->title() }}">
                                <img src="{{ $photo }}" alt="{{ $post->title(80) }} — фото {{ $loop->iteration }}" @if (! $loop->first) loading="lazy" @endif>
                            </a>
                        @endforeach
                    </div>
                    <button type="button" class="blog-slider-nav" data-blog-prev aria-label="Предыдущее фото">‹</button>
                    <button type="button" class="blog-slider-nav" data-blog-next aria-label="Следующее фото">›</button>
                    <div class="blog-slider-dots" data-blog-dots>
                        @foreach ($photos as $photo)
                            <button type="button" class="@if ($loop->first) is-active @endif" aria-label="Фото {{ $loop->iteration }}"></button>
                        @endforeach
                    </div>
                    <span class="blog-slider-counter" data-blog-counter>1 / {{ count($photos) }}</span>
                </div>
            @elseif ($photos !== [])
                <a class="blog-card-media-link" href="{{ $showUrl }}" aria-label="{{ $post->title() }}">
                    <img class="blog-card-photo" src="{{ $photos[0] }}" alt="{{ $post->title(80) }}" loading="lazy">
                </a>
            @endif
        </div>
    @endif

    <div class="blog-card-body">
        <div class="blog-card-meta">
            @if ($post->postedLabel())
                <time datetime="{{ optional($post->posted_at)->toIso8601String() }}">{{ $post->postedLabel() }}</time>
            @endif
            <span class="blog-card-views" data-blog-views aria-label="{{ $post->viewsLabel() }}">👁 {{ $post->viewsLabel() }}</span>
        </div>
        @if ($post->text)
            <div class="blog-card-text is-clamped" data-blog-text>
                {!! $post->displayHtml(220) !!}
            </div>
        @endif
        <a class="blog-card-more" href="{{ $showUrl }}">Читать далее</a>
        @if ($post->max_url)
            <a class="blog-card-link" href="{{ $post->max_url }}" target="_blank" rel="noopener">В MAX</a>
        @endif
    </div>
</article>
