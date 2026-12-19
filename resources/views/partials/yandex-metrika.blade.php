{{-- Yandex.Metrika 61666258: loads only after analytics cookie consent --}}
<script>
    window.dataLayer = window.dataLayer || [];
    window.loadYandexMetrika = function loadYandexMetrika() {
        if (window.__ymLoaded61666258) return;
        window.__ymLoaded61666258 = true;

        (function(m,e,t,r,i,k,a){
            m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};
            m[i].l=1*new Date();
            for (var j = 0; j < document.scripts.length; j++) {if (document.scripts[j].src === r) { return; }}
            k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)
        })(window, document,'script','https://mc.yandex.ru/metrika/tag.js', 'ym');

        ym(61666258, 'init', {
            webvisor: true,
            trackHash: true,
            clickmap: true,
            ecommerce: 'dataLayer',
            referrer: document.referrer,
            url: location.href,
            accurateTrackBounce: true,
            trackLinks: true
        });
    };

    (() => {
        try {
            if (localStorage.getItem('look4travel-cookie-consent') === 'all') {
                window.loadYandexMetrika();
            }
        } catch (error) {}
    })();
</script>
<noscript>
    <div><img src="https://mc.yandex.ru/watch/61666258" style="position:absolute; left:-9999px;" alt="" /></div>
</noscript>
