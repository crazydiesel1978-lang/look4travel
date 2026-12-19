@extends('layouts.site')

@section('title', 'Отели для взрослых 18+ — Египет — Look4travel')

@section('content')
    @include('pages.partials.maldives-category', [
        'eyebrow' => 'Египет · Look4travel',
        'heading' => 'Отели для взрослых <span>18+</span>',
        'lead' => 'Спокойный adults-only формат — без детского шума, только ваш ритм отдыха.',
        'image' => '/images/destinations/egypt-adults.jpg',
        'accent' => '#d4a017',
        'backUrl' => url('/egypt'),
        'backLabel' => 'Все про Египет',
        'searchTitle' => 'Подбор отелей для взрослых 18+',
        'searchLead' => 'Актуальные adults-only варианты — прямо в виджете ниже.',
        'moduleId' => '9997314',
        'helpContext' => 'отеля для взрослых 18+ в Египте',
    ])
@endsection

@push('scripts')
    <script type="text/javascript" src="https://tourvisor.ru/module/init.js"></script>
@endpush
