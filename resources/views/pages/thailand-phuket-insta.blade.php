@extends('layouts.site')

@section('title', 'Пхукет — инстаграмные отели — Look4travel')

@section('content')
    @include('pages.partials.maldives-category', [
        'eyebrow' => 'Таиланд · Пхукет',
        'heading' => 'Пхукет: <span>инстаграмные отели</span>',
        'lead' => 'Красивые бассейны, виды на море и отели, которые смотрятся эффектно в ленте и вживую.',
        'image' => '/images/destinations/thailand-phuket-insta.jpg',
        'accent' => '#f09008',
        'backUrl' => url('/thailand'),
        'backLabel' => 'Все про Таиланд',
        'searchTitle' => 'Подбор инстаграмных отелей на Пхукете',
        'searchLead' => 'Актуальные эффектные варианты по датам и бюджету — прямо в виджете ниже.',
        'moduleId' => '9997307',
        'helpContext' => 'инстаграмного отеля на Пхукете',
    ])
@endsection

@push('scripts')
    <script type="text/javascript" src="https://tourvisor.ru/module/init.js"></script>
@endpush
