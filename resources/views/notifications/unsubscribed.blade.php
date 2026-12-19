@extends('layouts.site')

@section('title', 'Отписка от рассылки')

@section('content')
    <section class="container" style="max-width:640px;margin:48px auto;padding:0 16px;">
        <h1 style="font-size:1.75rem;margin-bottom:12px;">Вы отписались</h1>
        <p style="line-height:1.6;color:#4b5563;">
            Адрес <strong>{{ $email }}</strong> больше не будет получать массовые рассылки Look4travel.
            Письма по конкретным поездкам (выезд, возвращение, оплата и т.п.) по-прежнему могут приходить.
        </p>
        <p style="margin-top:24px;">
            <a href="{{ url('/') }}">На главную</a>
        </p>
    </section>
@endsection
