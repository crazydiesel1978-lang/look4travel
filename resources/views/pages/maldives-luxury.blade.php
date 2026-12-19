@extends('layouts.site')

@section('title', 'Отели класса люкс — Мальдивы — Look4travel')

@section('content')
    @include('pages.partials.maldives-category', [
        'heading' => 'Отели класса <span>люкс</span>',
        'lead' => 'Премиум-виллы, сервис без суеты и лагуна как личная терраса.',
        'image' => '/images/destinations/maldives-luxury.jpg',
        'accent' => '#c9a227',
        'searchTitle' => 'Подбор отелей класса люкс',
        'searchLead' => 'Актуальные люксовые варианты по датам и бюджету — прямо в виджете ниже.',
        'moduleId' => '9997287',
        'helpContext' => 'люксового отеля на Мальдивах',
    ])
@endsection

@push('scripts')
    <script type="text/javascript" src="https://tourvisor.ru/module/init.js"></script>
@endpush
