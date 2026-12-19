@extends('layouts.site')

@section('title', 'Отели для молодежи — Египет — Look4travel')

@section('content')
    @include('pages.partials.maldives-category', [
        'eyebrow' => 'Египет · Look4travel',
        'heading' => 'Отели <span>для молодежи</span>',
        'lead' => 'Живой ритм курорта: море, вечера и отели без лишней официальности.',
        'image' => '/images/destinations/egypt-youth.jpg',
        'accent' => '#d4a017',
        'backUrl' => url('/egypt'),
        'backLabel' => 'Все про Египет',
        'searchTitle' => 'Подбор отелей для молодежи',
        'searchLead' => 'Актуальные варианты в бодром формате — прямо в виджете ниже.',
        'moduleId' => '9997312',
        'helpContext' => 'отеля для молодежи в Египте',
    ])
@endsection

@push('scripts')
    <script type="text/javascript" src="https://tourvisor.ru/module/init.js"></script>
@endpush
