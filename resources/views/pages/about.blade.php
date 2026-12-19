@extends('layouts.site')

@section('title', 'О нас — Look4travel')

@section('content')
    <article class="about-page">
        <section class="about-hero">
            <div class="wrap about-hero-inner">
                <div>
                    <p class="eyebrow">Компания</p>
                    <h1>О нас</h1>
                    <p class="about-hero-lead">ООО «ЛУКФОР» — команда Look4travel. Подбираем отдых, круизы и командировки так, чтобы маршрут совпал с вашими ожиданиями.</p>
                </div>
                <div class="about-hero-facts" aria-label="Ключевые факты">
                    <div class="about-fact">
                        <strong>20 марта 2020</strong>
                        <span>Дата запуска компании</span>
                    </div>
                    <div class="about-fact">
                        <strong>РТА 0000816</strong>
                        <span>Реестровый номер турагента</span>
                    </div>
                    <div class="about-fact">
                        <strong>look4travel.ru</strong>
                        <span>Онлайн-подбор туров</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="wrap about-story">
            <div class="about-story-copy">
                <p class="eyebrow">История</p>
                <h2>Начало пути в непростое время</h2>
                <p>20 марта 2020 года стало для нас особенной датой — в этот день мы официально запустили ООО «ЛУКФОР» look4travel.ru.</p>
                <p>Открытие компании пришлось на непростое время: мир уже начинал ощущать первые последствия пандемии COVID-19. Но именно эта сложная ситуация помогла нам сформировать особый подход к работе и выстроить эффективные процессы с самого начала.</p>
                <p>Особое внимание мы уделили цифровому оснащению компании. Уже на старте были внедрены современные системы документооборота и управления проектами, что позволило эффективно работать даже в условиях вынужденного перехода на удалёнку, который наступил всего через несколько недель после открытия.</p>
                <p>Открытие ООО «ЛУКФОР» стало не просто регистрацией юридического лица — это было начало большого пути, на котором мы стремились создать не просто компанию, а настоящую команду единомышленников, способных достигать амбициозных целей даже в самых сложных обстоятельствах.</p>
            </div>
        </section>

        <section class="about-directions">
            <div class="wrap">
                <div class="about-section-head">
                    <p class="eyebrow">Направления</p>
                    <h2>Чем мы занимаемся</h2>
                    <p>Основные направления работы Look4travel.</p>
                </div>
                <div class="about-grid">
                    <article class="about-item">
                        <h3>Организация отдыха</h3>
                        <p>Подбор путешествий под ваши даты, бюджет и формат отпуска.</p>
                    </article>
                    <article class="about-item">
                        <h3>Корпоративные командировки</h3>
                        <p>Оформление деловых поездок с вниманием к срокам и удобству маршрута.</p>
                    </article>
                    <article class="about-item">
                        <h3>Морские и речные круизы</h3>
                        <p>Круизы по морю и рекам — от коротких маршрутов до больших путешествий.</p>
                    </article>
                    <article class="about-item">
                        <h3>Горнолыжные курорты России</h3>
                        <p>Отдых на склонах российских курортов с подбором размещения и дат.</p>
                    </article>
                    <article class="about-item">
                        <h3>Отдых на море</h3>
                        <p>Россия, Турция, Египет, Таиланд, ОАЭ, Китай, Мальдивы и другие открытые страны.</p>
                    </article>
                    <article class="about-item">
                        <h3>Экскурсионные туры</h3>
                        <p>Туры по России и ближнему зарубежью — города, маршруты и впечатления.</p>
                    </article>
                    <article class="about-item">
                        <h3>Детский отдых</h3>
                        <p>Варианты для семей с детьми и отдельные предложения детского отдыха.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="about-cta">
            <div class="wrap about-cta-inner">
                <div>
                    <h2>Все о турах — в нашем канале</h2>
                    <p>Реестровый номер турагента РТА 0000816. Подписывайтесь на Telegram, чтобы первыми видеть предложения.</p>
                </div>
                <div class="about-cta-actions">
                    <a class="about-btn is-primary" href="https://t.me/look4travel" target="_blank" rel="noopener noreferrer">Telegram-канал</a>
                    <a class="about-btn is-ghost" href="{{ url('/contakt') }}">Связаться</a>
                </div>
            </div>
        </section>
    </article>
@endsection
