<div class="cookie-banner" id="cookie-banner" hidden role="dialog" aria-live="polite" aria-label="Уведомление о файлах cookie">
    <div class="wrap cookie-banner-inner">
        <div class="cookie-banner-copy">
            <strong>Мы используем файлы cookie</strong>
            <p>
                Сайт look4travel.ru использует обязательные, функциональные и аналитические cookie-файлы
                для корректной работы сервиса и улучшения качества услуг. Продолжая пользоваться сайтом,
                вы соглашаетесь с обработкой данных в соответствии с
                <a href="{{ url('/politika-konfidentsialnosti') }}">Политикой конфиденциальности</a>
                и требованиями Федерального закона №&nbsp;152-ФЗ «О персональных данных».
                Подробнее —
                <a href="{{ url('/politika-konfidentsialnosti#cookies') }}">о cookie-файлах</a>
                и
                <a href="{{ url('/contract-offer') }}">договоре оферты</a>.
            </p>
        </div>
        <div class="cookie-banner-actions">
            <button type="button" class="cookie-btn is-ghost" data-cookie-necessary>Только необходимые</button>
            <button type="button" class="cookie-btn is-primary" data-cookie-accept>Принять все</button>
        </div>
    </div>
</div>

<script>
    (() => {
        const key = 'look4travel-cookie-consent';
        const banner = document.getElementById('cookie-banner');
        if (!banner) return;

        const read = () => {
            try { return localStorage.getItem(key); } catch (error) { return null; }
        };
        const write = (value) => {
            try { localStorage.setItem(key, value); } catch (error) {}
        };

        if (!read()) {
            banner.hidden = false;
        }

        banner.querySelector('[data-cookie-accept]')?.addEventListener('click', () => {
            write('all');
            banner.hidden = true;
            if (typeof window.loadYandexMetrika === 'function') {
                window.loadYandexMetrika();
            }
        });
        banner.querySelector('[data-cookie-necessary]')?.addEventListener('click', () => {
            write('necessary');
            banner.hidden = true;
        });
    })();
</script>
