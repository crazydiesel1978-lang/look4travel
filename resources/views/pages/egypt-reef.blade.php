@extends('layouts.site')

@section('title', 'Красивый риф — Египет — Look4travel')

@section('content')
    @include('pages.partials.maldives-category', [
        'eyebrow' => 'Египет · Look4travel',
        'heading' => 'Отели с <span>красивым рифом</span>',
        'lead' => 'Снорклинг рядом с отелем: кораллы, рыбы и прозрачная вода Красного моря.',
        'image' => '/images/destinations/egypt-reef.jpg',
        'accent' => '#d4a017',
        'backUrl' => url('/egypt'),
        'backLabel' => 'Все про Египет',
        'searchTitle' => 'Подбор отелей с красивым рифом',
        'searchLead' => 'Актуальные варианты у живописного рифа — прямо в виджете ниже.',
        'moduleId' => '9997311',
        'helpContext' => 'отеля с красивым рифом в Египте',
    ])
@endsection

@push('scripts')
    <script type="text/javascript" src="https://tourvisor.ru/module/init.js"></script>
@endpush
