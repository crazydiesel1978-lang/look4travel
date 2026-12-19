@extends('layouts.site')

@section('title', 'Туры в Египет: Хургада и Шарм — Look4travel')
@section('meta_description', \App\Support\Seo::pageDescription('egypt'))
@section('canonical', '/egypt')

@push('jsonld')
    @include('partials.jsonld-breadcrumbs', ['items' => [
        ['name' => 'Главная', 'url' => '/'],
        ['name' => 'Туры в Египет', 'url' => '/egypt'],
    ]])
    @php
        $faqSchema = \App\Support\Seo::faqPage(config('destinations.egypt.faqs', []));
    @endphp
    @if ($faqSchema)
        <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
@endpush

@section('content')
    @include('pages.partials.destination-page', ['slug' => 'egypt'])
@endsection

@push('scripts')
    <script type="text/javascript" src="https://tourvisor.ru/module/init.js"></script>
@endpush