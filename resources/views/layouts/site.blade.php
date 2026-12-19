<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#16324a">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials.seo-head')
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon-32x32.png" type="image/png" sizes="32x32">
    <link rel="icon" href="/favicon-16x16.png" type="image/png" sizes="16x16">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png" sizes="180x180">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/site.css?v=144">
    @stack('head')
</head>
<body>
    @include('partials.header')

    <main>
        @yield('content')
    </main>

    @include('partials.footer')
    @include('partials.yandex-metrika')
    @include('partials.cookie-banner')
    @include('partials.cruise-preloader')
    @include('partials.tour-order-modal')
    @include('partials.tour-order-script')
    @stack('scripts')
    <script>
        (() => {
            const key = 'look4travel-currency';
            const saved = () => {
                try { return localStorage.getItem(key); } catch (error) { return null; }
            };
            const remember = (currency) => {
                try { localStorage.setItem(key, currency); } catch (error) {}
            };
            const apply = (currency) => {
                document.querySelectorAll('.money').forEach((node) => {
                    const chosen = currency === 'RUB' ? node.dataset.rub : node.dataset.usd;
                    const other = currency === 'RUB' ? node.dataset.usd : node.dataset.rub;
                    const value = chosen && chosen !== '—' ? chosen : other;
                    if (value && value !== '—') node.textContent = value;
                });
                document.querySelectorAll('[data-set-currency]').forEach((button) => {
                    button.classList.toggle('is-on', button.dataset.setCurrency === currency);
                });
            };
            document.addEventListener('click', (event) => {
                const button = event.target.closest('[data-set-currency]');
                if (!button) return;
                remember(button.dataset.setCurrency);
                apply(button.dataset.setCurrency);
            });
            const preferred = saved();
            const first = document.querySelector('.money');
            const fallback = first && first.dataset.usd && first.dataset.usd !== '—' ? 'USD' : 'RUB';
            apply(preferred || fallback);
        })();
    </script>
</body>
</html>
