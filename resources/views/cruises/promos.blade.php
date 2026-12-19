@extends('layouts.site')

@section('title', 'Акции на круизы — Look4travel')
@section('meta_description', 'Акции и спецпредложения на круизы: рассрочка, скидки и праздничные предложения.')
@section('canonical', '/landingcruise/akcii')

@section('content')
    <section class="cruise-promos cruise-promos-page">
        <div class="wrap">
            <p class="eyebrow">Круизы</p>
            <h1>Акции</h1>
            <p class="cruise-promo-back"><a href="{{ route('cruises.index') }}">К круизам</a></p>
            @if ($promos === [])
                <p class="cruise-note">Сейчас акций нет. Загляните позже.</p>
            @else
                @include('cruises.promo-cards', ['promos' => $promos])
            @endif
        </div>
    </section>
@endsection
