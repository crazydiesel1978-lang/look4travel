@extends('layouts.site')

@section('title', 'Подогреваемый аквапарк — Египет — Look4travel')

@section('content')
    @include('pages.partials.maldives-category', [
        'eyebrow' => 'Египет · Look4travel',
        'heading' => 'Отели с <span>подогреваемым аквапарком</span>',
        'lead' => 'Горки и бассейны с тёплой водой — удобный семейный формат даже вне пикового сезона.',
        'image' => '/images/destinations/egypt-aquapark.jpg',
        'accent' => '#d4a017',
        'backUrl' => url('/egypt'),
        'backLabel' => 'Все про Египет',
        'searchTitle' => 'Подбор отелей с подогреваемым аквапарком',
        'searchLead' => 'Актуальные варианты с тёплым аквапарком — прямо в виджете ниже.',
        'moduleId' => '9997310',
        'helpContext' => 'отеля с подогреваемым аквапарком в Египте',
    ])
@endsection

@push('scripts')
    <script type="text/javascript" src="https://tourvisor.ru/module/init.js"></script>
@endpush
