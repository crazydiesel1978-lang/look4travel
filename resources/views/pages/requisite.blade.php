@extends('layouts.site')

@section('title', 'Реквизиты — Look4travel')

@section('content')
    <article class="requisite-page">
        <section class="requisite-hero">
            <div class="wrap">
                <p class="eyebrow">Компания</p>
                <h1>Реквизиты</h1>
                <p class="requisite-lead">Официальные данные ООО «ЛУКФОР» для договоров, счетов и оплаты.</p>
            </div>
        </section>

        <section class="wrap requisite-body">
            <div class="requisite-card">
                <div class="requisite-card-head">
                    <h2>ООО «ЛУКФОР»</h2>
                    <p>Туристическое агентство Look4travel</p>
                </div>

                <dl class="requisite-list">
                    <div>
                        <dt>Наименование</dt>
                        <dd>ООО «ЛУКФОР»</dd>
                    </div>
                    <div>
                        <dt>Юридический адрес</dt>
                        <dd>г. Москва, ул. Белореченская, д. 38, корп. 2</dd>
                    </div>
                    <div>
                        <dt>ИНН</dt>
                        <dd>9723099365</dd>
                    </div>
                    <div>
                        <dt>КПП</dt>
                        <dd>772301001</dd>
                    </div>
                    <div>
                        <dt>Банк</dt>
                        <dd>ООО «Банк Точка»</dd>
                    </div>
                    <div>
                        <dt>БИК</dt>
                        <dd>044525104</dd>
                    </div>
                    <div>
                        <dt>Расчётный счёт</dt>
                        <dd>40702810701500066075</dd>
                    </div>
                    <div>
                        <dt>Корреспондентский счёт</dt>
                        <dd>30101810745374525104</dd>
                    </div>
                </dl>
            </div>

            <aside class="requisite-aside">
                <h2>Контакты для документов</h2>
                <p>По вопросам счетов, актов и реквизитов напишите или позвоните менеджеру.</p>
                <a class="requisite-link" href="mailto:order@look4travel.ru">order@look4travel.ru</a>
                <a class="requisite-link" href="tel:+79165518349">+7 916 551 83 49</a>
                <div class="requisite-aside-actions">
                    <a class="requisite-btn is-primary" href="{{ url('/contakt') }}">Связаться</a>
                    <a class="requisite-btn is-ghost" href="{{ url('/contract-offer') }}">Договор оферты</a>
                </div>
            </aside>
        </section>
    </article>
@endsection
