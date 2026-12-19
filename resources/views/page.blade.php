@extends('layouts.site')

@php
    use App\Support\Seo;
    $pageDescription = Seo::pageDescription($page->slug)
        ?: Seo::truncate($page->title.'. '.$page->html(), 180)
        ?: (string) config('seo.defaults.description');
@endphp

@section('title', $page->title.' — Look4travel')
@section('meta_description', $pageDescription)
@section('canonical', '/'.$page->slug)

@push('jsonld')
    @include('partials.jsonld-breadcrumbs', ['items' => [
        ['name' => 'Главная', 'url' => '/'],
        ['name' => $page->title, 'url' => '/'.$page->slug],
    ]])
@endpush

@section('content')
    <article class="page">
        <div class="wrap">
            <h1>{{ $page->title }}</h1>
            <div class="prose">{!! $page->html() !!}</div>
        </div>
    </article>
@endsection
