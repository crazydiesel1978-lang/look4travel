@extends('layouts.site')

@section('title', 'Паттайя — рекомендуемые отели — Look4travel')

@section('content')
    @include('pages.partials.maldives-category', [
        'eyebrow' => 'Таиланд · Паттайя',
        'heading' => 'Паттайя: <span>рекомендуемые отели</span>',
        'lead' => 'Курорт с удобной логистикой и отелями, которые мы советуем для отдыха у моря.',
        'image' => '/images/destinations/thailand-pattaya.jpg',
        'accent' => '#f09008',
        'backUrl' => url('/thailand'),
        'backLabel' => 'Все про Таиланд',
        'searchTitle' => 'Подбор отелей в Паттайе',
        'searchLead' => 'Актуальные рекомендуемые варианты по датам и бюджету — прямо в виджете ниже.',
        'moduleId' => '9997306',
        'helpContext' => 'отеля в Паттайе',
    ])
@endsection

@push('scripts')
    <script type="text/javascript" src="https://tourvisor.ru/module/init.js"></script>
@endpush
