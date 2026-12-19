@extends('layouts.site')

@section('title', 'Дананг — отели, проверенные лично — Look4travel')

@section('content')
    @include('pages.partials.maldives-category', [
        'eyebrow' => 'Вьетнам · Дананг',
        'heading' => 'Дананг: <span>отели, проверенные лично</span>',
        'lead' => 'Город у моря с удобной логистикой — отели, которые мы смотрели сами и можем рекомендовать.',
        'image' => '/images/destinations/vietnam-danang.jpg',
        'accent' => '#e4572e',
        'backUrl' => url('/vietnam'),
        'backLabel' => 'Все про Вьетнам',
        'searchTitle' => 'Подбор отелей в Дананге',
        'searchLead' => 'Актуальные варианты из личного списка — прямо в виджете ниже.',
        'moduleId' => '9997304',
        'helpContext' => 'отеля в Дананге',
    ])
@endsection

@push('scripts')
    <script type="text/javascript" src="https://tourvisor.ru/module/init.js"></script>
@endpush
