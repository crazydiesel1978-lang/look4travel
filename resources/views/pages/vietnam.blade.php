@extends('layouts.site')

@section('title', 'Туры во Вьетнам из Москвы — Look4travel')
@section('meta_description', \App\Support\Seo::pageDescription('vietnam'))
@section('canonical', '/vietnam')

@push('jsonld')
    @include('partials.jsonld-breadcrumbs', ['items' => [
        ['name' => 'Главная', 'url' => '/'],
        ['name' => 'Туры во Вьетнам', 'url' => '/vietnam'],
    ]])
    @php
        $faqSchema = \App\Support\Seo::faqPage(config('destinations.vietnam.faqs', []));
    @endphp
    @if ($faqSchema)
        <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
@endpush

@section('content')
    @include('pages.partials.destination-page', ['slug' => 'vietnam'])
@endsection

@push('scripts')
    <script type="text/javascript" src="https://tourvisor.ru/module/init.js"></script>
@endpush
