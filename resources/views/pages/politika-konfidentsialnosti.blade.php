@extends('layouts.site')

@section('title', 'Политика конфиденциальности — Look4travel')

@section('content')
    <article class="page legal-page">
        <div class="wrap">
            <p class="eyebrow">Документы</p>
            <h1>Политика конфиденциальности</h1>
            <p class="legal-intro">Политика конфиденциальности и защиты персональных данных ООО «Лукфор».</p>
            <div class="prose legal-prose">
                @include('pages.partials.politika-konfidentsialnosti-content')
            </div>
        </div>
    </article>
@endsection
