@extends('layouts.site')

@section('title', 'Фукуок — рекомендованные отели — Look4travel')

@section('content')
    @include('pages.partials.maldives-category', [
        'eyebrow' => 'Вьетнам · Фукуок',
        'heading' => 'Фукуок: <span>рекомендованные отели</span>',
        'lead' => 'Пляжный остров с тёплым морем и отелями, которые мы советуем для спокойного отдыха.',
        'image' => '/images/destinations/vietnam-phuquoc.jpg',
        'accent' => '#e4572e',
        'backUrl' => url('/vietnam'),
        'backLabel' => 'Все про Вьетнам',
        'searchTitle' => 'Подбор отелей на Фукуоке',
        'searchLead' => 'Актуальные рекомендованные варианты по датам и бюджету — прямо в виджете ниже.',
        'moduleId' => '9997303',
        'helpContext' => 'отеля на Фукуоке',
    ])
@endsection

@push('scripts')
    <script type="text/javascript" src="https://tourvisor.ru/module/init.js"></script>
@endpush
