@extends('layouts.site')

@section('title', 'Кабинет — Look4travel')
@section('meta_description', 'Личный кабинет и соглашение Mag.Travel для клиентов Look4travel.')
@section('canonical', '/cabinet')
@section('robots', 'noindex,nofollow,noarchive,nosnippet,noimageindex')

@push('head')
    <link rel="stylesheet" href="/css/cabinet-mag.css?v=2">
@endpush

@section('content')
    <section class="cabinet-page">
        <div class="wrap cabinet-wrap">
            <div class="cabinet-head">
                <p class="eyebrow">Mag.Travel</p>
                <h1>Кабинет</h1>
            </div>
            <div id="mag" class="cabinet-mag"></div>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="https://static.mag.travel/widget/2.1/index.js" type="text/javascript" charset="utf-8"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            Mag.agreement({
                connect: {
                    host: 'https://2015.mag.travel',
                },
                style: {
                    background: '#f09008',
                    color: '#ffffff',
                },
                agreement: {
                    el: '#mag',
                },
            });

            if (window.Mag && Mag.styler) {
                Mag.styler.background = '#f09008';
                Mag.styler.color = '#ffffff';
            }
        });
    </script>
@endpush
