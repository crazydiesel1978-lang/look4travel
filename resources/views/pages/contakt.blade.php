@extends('layouts.site')

@section('title', 'Контакты — Look4travel')

@section('content')
    <article class="contact-page">
        <section class="contact-hero">
            <div class="wrap">
                <p class="eyebrow">Look4travel</p>
                <h1>Контакты</h1>
                <p class="contact-hero-lead">Оставьте заявку или напишите нам — менеджер свяжется через несколько минут и поможет собрать идеальный отпуск.</p>
                <div class="contact-hero-actions">
                    <a class="contact-btn is-primary" href="tel:+79165518349">+7 916 551 83 49</a>
                    <a class="contact-btn is-ghost" href="mailto:order@look4travel.ru">order@look4travel.ru</a>
                </div>
            </div>
        </section>

        <section class="contact-channels wrap" aria-label="Способы связи">
            <a class="contact-channel" href="tel:+79165518349">
                <span class="contact-channel-icon" aria-hidden="true">
                    <svg viewBox="0 0 48 48"><path d="M16 10h6l2 8-4 2a22 22 0 0 0 8 8l2-4 8 2v6c0 2-2 4-4 4C22 36 12 26 12 14c0-2 2-4 4-4Z" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round"/></svg>
                </span>
                <strong>Телефон</strong>
                <span>+7 916 551 83 49</span>
            </a>
            <a class="contact-channel" href="mailto:order@look4travel.ru">
                <span class="contact-channel-icon" aria-hidden="true">
                    <svg viewBox="0 0 48 48"><rect x="8" y="14" width="32" height="22" rx="3" fill="none" stroke="currentColor" stroke-width="2.4"/><path d="M10 16l14 11L38 16" fill="none" stroke="currentColor" stroke-width="2.4"/></svg>
                </span>
                <strong>E-mail</strong>
                <span>order@look4travel.ru</span>
            </a>
            <a class="contact-channel" href="https://t.me/look4travel" target="_blank" rel="noopener noreferrer">
                <span class="contact-channel-icon" aria-hidden="true">
                    <svg viewBox="0 0 48 48"><path d="M10 24l28-12-6 26-8-6-6 4-2-8 16-12-20 10Z" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round"/></svg>
                </span>
                <strong>Telegram</strong>
                <span>@look4travel</span>
            </a>
            <a class="contact-channel" href="https://wa.me/79165518349" target="_blank" rel="noopener noreferrer">
                <span class="contact-channel-icon" aria-hidden="true">
                    <svg viewBox="0 0 48 48"><path d="M24 10a14 14 0 0 0-12 21l-2 7 7-2A14 14 0 1 0 24 10Z" fill="none" stroke="currentColor" stroke-width="2.4"/><path d="M19 20c1 3 4 6 7 7l2-2 4 1-1 3c-4 1-10-3-13-9l1-3 4 1-2 2Z" fill="none" stroke="currentColor" stroke-width="2.2"/></svg>
                </span>
                <strong>WhatsApp</strong>
                <span>Написать в чат</span>
            </a>
            <a class="contact-channel" href="https://vk.ru/look4travel" target="_blank" rel="noopener noreferrer">
                <span class="contact-channel-icon" aria-hidden="true">
                    <svg viewBox="0 0 48 48"><path d="M12 16h5l3 8 3-8h5l-5 11 6 9h-5l-4-7-4 7h-5l6-9-5-11Z" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/></svg>
                </span>
                <strong>ВКонтакте</strong>
                <span>vk.ru/look4travel</span>
            </a>
            <a class="contact-channel" href="https://max.ru/id9723099365_biz" target="_blank" rel="noopener noreferrer">
                <span class="contact-channel-icon" aria-hidden="true">
                    <svg viewBox="0 0 48 48"><circle cx="24" cy="24" r="14" fill="none" stroke="currentColor" stroke-width="2.4"/><path d="M18 26l6-10 6 10M21 22h6" fill="none" stroke="currentColor" stroke-width="2.4"/></svg>
                </span>
                <strong>MAX</strong>
                <span>Мессенджер</span>
            </a>
        </section>

        <section class="contact-story wrap">
            <div class="contact-story-intro">
                <p class="eyebrow">Наши менеджеры</p>
                <h2>Сначала желания — потом прайс‑листы</h2>
            </div>
            <div class="contact-flow">
                <article class="contact-flow-step">
                    <div class="contact-flow-num">1</div>
                    <h3>Заявка</h3>
                    <p>Представьте: вы мечтаете о море, но не знаете, куда поехать. Открываете наш сайт, оставляете заявку — и уже через несколько минут с вами связывается менеджер по туризму.</p>
                </article>
                <article class="contact-flow-step">
                    <div class="contact-flow-num">2</div>
                    <h3>Диалог</h3>
                    <p>Он не начинает с прайс‑листов и сухих описаний. Он спрашивает: «А что для вас идеальный отпуск?»</p>
                </article>
                <article class="contact-flow-step">
                    <div class="contact-flow-num">3</div>
                    <h3>План поездки</h3>
                    <p>Кто‑то хочет тишины и рассвета над океаном, кто‑то — экскурсий и новых вкусов, а кому‑то важно, чтобы рядом был аквапарк и детское меню. Менеджер собирает эту мозаику из ваших желаний и превращает её в готовый план поездки.</p>
                </article>
            </div>
        </section>

        <section class="contact-team wrap">
            <div class="contact-team-head">
                <h2>Команда, которая ведёт вашу поездку</h2>
                <p>Директор и ведущий специалист — рядом на каждом этапе подбора и бронирования.</p>
            </div>
            <div class="contact-team-grid">
                <article class="contact-person">
                    <div class="contact-person-photo">
                        <img src="/images/team/markova-yulia.jpg" alt="Маркова Юлия" width="783" height="800" loading="lazy">
                    </div>
                    <div class="contact-person-body">
                        <p class="contact-person-role">Директор</p>
                        <h3>Маркова Юлия</h3>
                        <p>Сопровождает сложные и индивидуальные запросы, помогает выбрать направление и формат отдыха под ваши приоритеты.</p>
                    </div>
                </article>
                <article class="contact-person">
                    <div class="contact-person-photo">
                        <img src="/images/team/marchenko-olga.jpg" alt="Марченко Ольга" width="491" height="800" loading="lazy">
                    </div>
                    <div class="contact-person-body">
                        <p class="contact-person-role">Ведущий специалист</p>
                        <h3>Марченко Ольга</h3>
                        <p>Подбирает варианты по датам и бюджету, сверяет детали бронирования и остаётся на связи до вылета.</p>
                    </div>
                </article>
            </div>
        </section>

        <section class="contact-cta">
            <div class="wrap contact-cta-inner">
                <div>
                    <h2>Готовы обсудить поездку?</h2>
                    <p>Позвоните или напишите — ответим быстро и без лишних формальностей.</p>
                </div>
                <div class="contact-cta-actions">
                    <a class="contact-btn is-primary" href="tel:+79165518349">Позвонить</a>
                    <a class="contact-btn is-ghost" href="mailto:order@look4travel.ru">Написать на почту</a>
                </div>
            </div>
        </section>
    </article>
@endsection
