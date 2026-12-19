@extends('layouts.site')

@section('title', 'Туры на Шри-Ланку — Look4travel')
@section('meta_description', \App\Support\Seo::pageDescription('sri-lanka'))
@section('canonical', '/sri-lanka')

@push('jsonld')
    @include('partials.jsonld-breadcrumbs', ['items' => [
        ['name' => 'Главная', 'url' => '/'],
        ['name' => 'Туры на Шри-Ланку', 'url' => '/sri-lanka'],
    ]])
    @php
        $faqSchema = \App\Support\Seo::faqPage(config('destinations.sri-lanka.faqs', []));
    @endphp
    @if ($faqSchema)
        <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
@endpush

@section('content')
    @include('pages.partials.destination-page', ['slug' => 'sri-lanka'])
@endsection
