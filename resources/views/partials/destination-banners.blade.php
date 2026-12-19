<section class="dest-banners">
    <div class="wrap">
        <div class="section-head">
            <h2>Куда <span>лететь</span></h2>
            <p class="dest-banners-lead">Популярные направления — от фо бо до Бали, Занзибара, Шри-Ланки, Сейшел, Маврикия и Катара. Выберите баннер и откройте страницу.</p>
        </div>

        <div class="dest-banners-grid">
            @foreach (config('destinations') as $slug => $destination)
                <a class="dest-banner" href="{{ url('/'.$slug) }}" style="--dest-accent: {{ $destination['accent'] }}">
                    <span class="dest-banner-photo" style="background-image: url('{{ $destination['image'] }}')"></span>
                    <span class="dest-banner-shade" aria-hidden="true"></span>
                    <span class="dest-banner-copy">
                        <strong>{{ $destination['title'] }}</strong>
                        <em>{{ $destination['tagline'] }}</em>
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</section>
