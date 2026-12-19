@extends('layouts.site')

@section('title', 'Нячанг — выбор наших менеджеров — Look4travel')

@section('content')
    @include('pages.partials.maldives-category', [
        'eyebrow' => 'Вьетнам · Нячанг',
        'heading' => 'Нячанг: <span>выбор наших менеджеров</span>',
        'lead' => 'Курортная классика Вьетнама — отели, которые чаще всего советуем гостям Look4travel.',
        'image' => '/images/destinations/vietnam-nhatrang.jpg',
        'accent' => '#e4572e',
        'backUrl' => url('/vietnam'),
        'backLabel' => 'Все про Вьетнам',
        'searchTitle' => 'Подбор отелей в Нячанге',
        'searchLead' => 'Актуальные варианты из выбора менеджеров — прямо в виджете ниже.',
        'moduleId' => '9997305',
        'helpContext' => 'отеля в Нячанге',
    ])
@endsection

@push('scripts')
    <script type="text/javascript" src="https://tourvisor.ru/module/init.js"></script>
@endpush
