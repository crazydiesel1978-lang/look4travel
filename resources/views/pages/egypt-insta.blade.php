@extends('layouts.site')

@section('title', 'Инстаграммные отели — Египет — Look4travel')

@section('content')
    @include('pages.partials.maldives-category', [
        'eyebrow' => 'Египет · Look4travel',
        'heading' => '<span>Инстаграммные</span> отели',
        'lead' => 'Красивые виды, бассейны и кадры, которые хочется сохранить в ленте.',
        'image' => '/images/destinations/egypt-insta.jpg',
        'accent' => '#d4a017',
        'backUrl' => url('/egypt'),
        'backLabel' => 'Все про Египет',
        'searchTitle' => 'Подбор инстаграммных отелей',
        'searchLead' => 'Актуальные эффектные варианты — прямо в виджете ниже.',
        'moduleId' => '9997313',
        'helpContext' => 'инстаграммного отеля в Египте',
    ])
@endsection

@push('scripts')
    <script type="text/javascript" src="https://tourvisor.ru/module/init.js"></script>
@endpush
