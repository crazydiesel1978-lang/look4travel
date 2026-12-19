@extends('layouts.site')

@section('title', 'Отели с бухтами без ветра — Египет — Look4travel')

@section('content')
    @include('pages.partials.maldives-category', [
        'eyebrow' => 'Египет · Look4travel',
        'heading' => 'Отели с <span>бухтами без ветра</span>',
        'lead' => 'Спокойная вода и мягкий берег — когда хочется моря без шторма и сильного ветра.',
        'image' => '/images/destinations/egypt-calm-bay.jpg',
        'accent' => '#d4a017',
        'backUrl' => url('/egypt'),
        'backLabel' => 'Все про Египет',
        'searchTitle' => 'Подбор отелей с бухтами без ветра',
        'searchLead' => 'Актуальные варианты спокойных бухт — прямо в виджете ниже.',
        'moduleId' => '9997309',
        'helpContext' => 'отеля с бухтой без ветра в Египте',
    ])
@endsection

@push('scripts')
    <script type="text/javascript" src="https://tourvisor.ru/module/init.js"></script>
@endpush
