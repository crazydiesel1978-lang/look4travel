@extends('layouts.site')

@section('title', 'Туры на Сейшелы — Look4travel')
@section('meta_description', \App\Support\Seo::pageDescription('seychelles'))
@section('canonical', '/seychelles')

@push('jsonld')
    @include('partials.jsonld-breadcrumbs', ['items' => [
        ['name' => 'Главная', 'url' => '/'],
        ['name' => 'Туры на Сейшелы', 'url' => '/seychelles'],
    ]])
    @php
        $faqSchema = \App\Support\Seo::faqPage(config('destinations.seychelles.faqs', []));
    @endphp
    @if ($faqSchema)
        <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
@endpush

@section('content')
    @include('pages.partials.destination-page', ['slug' => 'seychelles'])
@endsection
