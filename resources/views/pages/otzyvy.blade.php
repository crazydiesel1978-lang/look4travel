@extends('layouts.site')

@section('title', 'Отзывы — Look4travel')
@section('meta_description', \App\Support\Seo::pageDescription('otzyvy') ?: 'Отзывы клиентов Look4travel о турах и круизах.')
@section('canonical', '/otzyvy')

@push('jsonld')
    @php
        use App\Support\Seo;
        $ratingValue = config('seo.reviews.rating_value');
        $reviewCount = config('seo.reviews.review_count');
        $reviewSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'TravelAgency',
            'name' => 'Look4travel',
            'url' => Seo::baseUrl().'/',
            'image' => Seo::defaultImage(),
        ];
        if (filled($ratingValue) && filled($reviewCount) && (float) $reviewCount > 0) {
            $reviewSchema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => (string) $ratingValue,
                'reviewCount' => (string) $reviewCount,
                'bestRating' => (string) (config('seo.reviews.best_rating') ?: 5),
            ];
        }
        $breadcrumbSchema = Seo::breadcrumbList([
            ['name' => 'Главная', 'url' => '/'],
            ['name' => 'Отзывы', 'url' => '/otzyvy'],
        ]);
    @endphp
    <script type="application/ld+json">{!! json_encode($reviewSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush

@section('content')
    <article class="page reviews-page">
        <div class="wrap">
            <h1>Отзывы</h1>
            <p class="reviews-lead">Реальные отзывы клиентов Look4travel о поездках и работе менеджеров.</p>
            <div class="reviews-form">
                <div id="proofwall-form" data-form="3e172f8a-1e90-4946-82e8-e794312a9bde"></div>
                <script src="https://proofwall.ru/w.js"></script>
            </div>
            <div class="reviews-widget">
                <script src="https://proofwall.ru/w.js" data-widget="a2e8c5b9-fb90-44cf-90aa-b3dc259859eb" async></script>
            </div>
        </div>
    </article>
@endsection
