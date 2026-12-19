@extends('layouts.site')

@section('title', 'Пхукет — отели со своим пляжем — Look4travel')

@section('content')
    @include('pages.partials.maldives-category', [
        'eyebrow' => 'Таиланд · Пхукет',
        'heading' => 'Пхукет: <span>отели со своим пляжем</span>',
        'lead' => 'Выход к воде рядом с номером — без долгой дороги до берега и лишней суеты.',
        'image' => '/images/destinations/thailand-phuket-beach.jpg',
        'accent' => '#f09008',
        'backUrl' => url('/thailand'),
        'backLabel' => 'Все про Таиланд',
        'searchTitle' => 'Подбор отелей со своим пляжем на Пхукете',
        'searchLead' => 'Актуальные варианты с выходом к морю — прямо в виджете ниже.',
        'moduleId' => '9997308',
        'helpContext' => 'отеля со своим пляжем на Пхукете',
    ])
@endsection

@push('scripts')
    <script type="text/javascript" src="https://tourvisor.ru/module/init.js"></script>
@endpush
