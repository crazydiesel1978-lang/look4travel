@extends('layouts.site')

@section('title', 'Туры в Турцию: Анталья, Кемер, Белек, Сиде — Look4travel')
@section('meta_description', \App\Support\Seo::pageDescription('turkey'))
@section('canonical', '/turkey')

@push('jsonld')
    @include('partials.jsonld-breadcrumbs', ['items' => [
        ['name' => 'Главная', 'url' => '/'],
        ['name' => 'Туры в Турцию', 'url' => '/turkey'],
    ]])
    @php
        $faqSchema = \App\Support\Seo::faqPage(config('destinations.turkey.faqs', []));
    @endphp
    @if ($faqSchema)
        <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
@endpush

@section('content')
    @include('pages.partials.destination-page', ['slug' => 'turkey'])
@endsection

@push('scripts')
    <script type="text/javascript" src="https://tourvisor.ru/module/init.js"></script>
@endpush
