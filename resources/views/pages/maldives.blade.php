@extends('layouts.site')

@section('title', 'Туры на Мальдивы — Look4travel')
@section('meta_description', \App\Support\Seo::pageDescription('maldives'))
@section('canonical', '/maldives')

@push('jsonld')
    @include('partials.jsonld-breadcrumbs', ['items' => [
        ['name' => 'Главная', 'url' => '/'],
        ['name' => 'Туры на Мальдивы', 'url' => '/maldives'],
    ]])
    @php
        $faqSchema = \App\Support\Seo::faqPage(config('destinations.maldives.faqs', []));
    @endphp
    @if ($faqSchema)
        <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
@endpush

@section('content')
    @include('pages.partials.destination-page', ['slug' => 'maldives'])
@endsection

@push('scripts')
    <script type="text/javascript" src="https://tourvisor.ru/module/init.js"></script>
@endpush
