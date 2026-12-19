@extends('layouts.site')

@section('title', 'Туры в Таиланд из Москвы — Look4travel')
@section('meta_description', \App\Support\Seo::pageDescription('thailand'))
@section('canonical', '/thailand')

@push('jsonld')
    @include('partials.jsonld-breadcrumbs', ['items' => [
        ['name' => 'Главная', 'url' => '/'],
        ['name' => 'Туры в Таиланд', 'url' => '/thailand'],
    ]])
    @php
        $faqSchema = \App\Support\Seo::faqPage(config('destinations.thailand.faqs', []));
    @endphp
    @if ($faqSchema)
        <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
@endpush

@section('content')
    @include('pages.partials.destination-page', ['slug' => 'thailand'])
@endsection

@push('scripts')
    <script type="text/javascript" src="https://tourvisor.ru/module/init.js"></script>
@endpush
