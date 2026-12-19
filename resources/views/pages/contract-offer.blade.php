@extends('layouts.site')

@section('title', 'Договор оферты — Look4travel')

@section('content')
    <article class="page legal-page">
        <div class="wrap">
            <p class="eyebrow">Документы</p>
            <h1>Договор оферты</h1>
            <p class="legal-intro">Публичная оферта на оказание услуг по бронированию и оплате туристского продукта.</p>
            <div class="prose legal-prose">
                @include('pages.partials.contract-offer-content')
            </div>
        </div>
    </article>
@endsection
