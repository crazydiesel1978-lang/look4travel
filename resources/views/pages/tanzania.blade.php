@extends('layouts.site')

@section('title', 'Туры на Занзибар — Look4travel')
@section('meta_description', \App\Support\Seo::pageDescription('tanzania'))
@section('canonical', '/tanzania')

@push('jsonld')
    @include('partials.jsonld-breadcrumbs', ['items' => [
        ['name' => 'Главная', 'url' => '/'],
        ['name' => 'Туры на Занзибар', 'url' => '/tanzania'],
    ]])
    @php
        $faqSchema = \App\Support\Seo::faqPage(config('destinations.tanzania.faqs', []));
    @endphp
    @if ($faqSchema)
        <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
@endpush

@section('content')
    @include('pages.partials.destination-page', ['slug' => 'tanzania'])
@endsection
