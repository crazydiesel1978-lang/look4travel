@extends('layouts.site')

@section('title', 'Отели с домашним рифом — Мальдивы — Look4travel')

@section('content')
    @include('pages.partials.maldives-category', [
        'heading' => 'Отели с <span>домашним рифом</span>',
        'lead' => 'Кораллы и рыбы рядом с виллой — выбирайте отели, где снорклинг начинается у порога.',
        'image' => '/images/destinations/maldives-home-reef.jpg?v=2',
        'searchTitle' => 'Подбор отелей с домашним рифом',
        'searchLead' => 'Актуальные варианты по датам и бюджету — прямо в виджете ниже.',
        'moduleId' => '9997285',
        'helpContext' => 'отеля с домашним рифом',
    ])
@endsection

@push('scripts')
    <script type="text/javascript" src="https://tourvisor.ru/module/init.js"></script>
@endpush
