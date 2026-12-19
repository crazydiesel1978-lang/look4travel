@extends('layouts.site')

@section('title', 'Отели для молодежи — Мальдивы — Look4travel')

@section('content')
    @include('pages.partials.maldives-category', [
        'heading' => 'Отели для <span>молодежи</span>',
        'lead' => 'Лёгкий формат отдыха: море, компания и острова без лишней официальности.',
        'image' => '/images/destinations/maldives-youth.jpg',
        'accent' => '#f09008',
        'searchTitle' => 'Подбор отелей для молодежи',
        'searchLead' => 'Оставьте заявку — подберём живые варианты под ваши даты и бюджет.',
        'helpContext' => 'отеля для молодежи на Мальдивах',
    ])
@endsection

@push('scripts')
    <script type="text/javascript" src="https://tourvisor.ru/module/init.js"></script>
@endpush
