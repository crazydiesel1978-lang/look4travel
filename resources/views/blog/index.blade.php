@extends('layouts.site')

@php
    $blogPage = max(1, (int) $posts->currentPage());
    $blogTitle = $blogPage > 1
        ? 'Блог о турах — страница '.$blogPage.' — Look4travel'
        : 'Блог о турах, курортах и круизах — Look4travel';
    $blogDescription = \App\Support\Seo::pageDescription('blog') ?: 'Блог Look4travel: заметки о турах, круизах и поездках.';
    if ($blogPage > 1) {
        $blogDescription = 'Страница '.$blogPage.' блога Look4travel: свежие заметки о турах, курортах и круизах.';
    }
    $blogCanonical = $blogPage > 1 ? '/blog?page='.$blogPage : '/blog';
@endphp

@section('title', $blogTitle)
@section('meta_description', $blogDescription)
@section('canonical', $blogCanonical)
@section('robots', 'index,follow,max-image-preview:large,max-snippet:-1')

@section('content')
    <section class="blog-page">
        <div class="blog-hero">
            <div class="wrap blog-hero-inner">
                <p class="eyebrow">Look4travel</p>
                <h1>Блог</h1>
                <p class="blog-hero-lead">Свежие заметки о турах, курортах и поездках: когда ехать, что посмотреть и какие события ждут в сезоне.</p>
            </div>
        </div>

        <div class="wrap blog-wrap">
            @if ($posts->isEmpty())
                <p class="blog-empty">Пока нет публикаций. Новые посты появятся после синхронизации с каналом MAX.</p>
            @else
                <div class="blog-feed">
                    @foreach ($posts as $post)
                        @include('blog.card', ['post' => $post])
                    @endforeach
                </div>

                @if ($posts->hasPages())
                    <nav class="blog-pager" aria-label="Страницы блога">
                        @if ($posts->onFirstPage())
                            <span class="is-disabled">Назад</span>
                        @else
                            <a href="{{ $posts->previousPageUrl() }}">Назад</a>
                        @endif
                        <span>{{ $posts->currentPage() }} из {{ $posts->lastPage() }}</span>
                        @if ($posts->hasMorePages())
                            <a href="{{ $posts->nextPageUrl() }}">Дальше</a>
                        @else
                            <span class="is-disabled">Дальше</span>
                        @endif
                    </nav>
                @endif
            @endif
        </div>
    </section>
@endsection

@push('jsonld')
    @include('partials.jsonld-breadcrumbs', ['items' => [
        ['name' => 'Главная', 'url' => '/'],
        ['name' => 'Блог', 'url' => '/blog'],
    ]])
    @php
        $blogListSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Blog',
            '@id' => \App\Support\Seo::canonical('/blog').'#blog',
            'url' => \App\Support\Seo::canonical('/blog'),
            'name' => 'Блог Look4travel',
            'description' => \App\Support\Seo::pageDescription('blog'),
            'inLanguage' => 'ru-RU',
            'publisher' => [
                '@type' => 'Organization',
                'name' => 'Look4travel',
                'url' => \App\Support\Seo::baseUrl().'/',
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($blogListSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush

@push('scripts')
    @include('blog.slider-script')
@endpush
