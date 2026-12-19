<div id="cruise-preloader" class="cruise-preloader" hidden aria-hidden="true">
    <div class="cruise-preloader-card" role="status" aria-live="polite">
        <div class="cruise-preloader-brand">
            <img src="{{ $settings->logoUrl() }}" alt="Look4travel" width="160" height="48">
        </div>

        <div class="cruise-preloader-art" aria-hidden="true">
            <svg viewBox="0 0 320 200" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <linearGradient id="cp-sky" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#d9eefc"/>
                        <stop offset="100%" stop-color="#f7fbff"/>
                    </linearGradient>
                    <linearGradient id="cp-sea" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#68a8d8"/>
                        <stop offset="100%" stop-color="#3f87b8"/>
                    </linearGradient>
                </defs>

                <rect width="320" height="200" rx="24" fill="url(#cp-sky)"/>

                <g class="cp-cloud cp-cloud-a">
                    <ellipse cx="54" cy="42" rx="22" ry="12" fill="#fff"/>
                    <ellipse cx="70" cy="42" rx="16" ry="10" fill="#fff"/>
                    <ellipse cx="40" cy="44" rx="12" ry="8" fill="#fff"/>
                </g>
                <g class="cp-cloud cp-cloud-b">
                    <ellipse cx="250" cy="36" rx="26" ry="13" fill="#fff"/>
                    <ellipse cx="268" cy="36" rx="14" ry="9" fill="#fff"/>
                    <ellipse cx="234" cy="38" rx="12" ry="8" fill="#fff"/>
                </g>

                <g class="cp-cabinet">
                    <rect x="28" y="68" width="92" height="96" rx="8" fill="#314155"/>
                    <rect x="34" y="76" width="80" height="22" rx="4" fill="#e8f3fb"/>
                    <rect x="34" y="104" width="80" height="22" rx="4" fill="#e8f3fb"/>
                    <rect x="34" y="132" width="80" height="22" rx="4" fill="#e8f3fb"/>
                    <circle cx="74" cy="87" r="3" fill="#9aa6b2"/>
                    <circle cx="74" cy="115" r="3" fill="#9aa6b2"/>
                    <circle cx="74" cy="143" r="3" fill="#9aa6b2"/>
                    <g class="cp-drawer">
                        <rect x="38" y="100" width="72" height="20" rx="3" fill="#fff"/>
                        <rect x="46" y="106" width="36" height="4" rx="2" fill="#f09008"/>
                        <rect x="46" y="112" width="24" height="3" rx="1.5" fill="#d7dee6"/>
                        <circle cx="98" cy="110" r="2.5" fill="#9aa6b2"/>
                    </g>
                </g>

                <g class="cp-cards">
                    <g class="cp-card cp-card-1">
                        <rect x="118" y="78" width="34" height="44" rx="4" fill="#fff" stroke="#cfd8e3"/>
                        <rect x="124" y="86" width="22" height="3" rx="1.5" fill="#68a8d8"/>
                        <rect x="124" y="94" width="18" height="2.5" rx="1" fill="#d7dee6"/>
                        <rect x="124" y="100" width="20" height="2.5" rx="1" fill="#d7dee6"/>
                    </g>
                    <g class="cp-card cp-card-2">
                        <rect x="148" y="64" width="34" height="44" rx="4" fill="#fff" stroke="#cfd8e3"/>
                        <rect x="154" y="72" width="22" height="3" rx="1.5" fill="#f09008"/>
                        <rect x="154" y="80" width="18" height="2.5" rx="1" fill="#d7dee6"/>
                        <rect x="154" y="86" width="16" height="2.5" rx="1" fill="#d7dee6"/>
                    </g>
                    <g class="cp-card cp-card-3">
                        <rect x="178" y="82" width="34" height="44" rx="4" fill="#fff" stroke="#cfd8e3"/>
                        <rect x="184" y="90" width="22" height="3" rx="1.5" fill="#68a8d8"/>
                        <rect x="184" y="98" width="14" height="2.5" rx="1" fill="#d7dee6"/>
                        <rect x="184" y="104" width="18" height="2.5" rx="1" fill="#d7dee6"/>
                    </g>
                </g>

                <g class="cp-manager">
                    <circle cx="236" cy="86" r="14" fill="#ffd7b5"/>
                    <path d="M222 100c4-10 24-10 28 0v34h-28z" fill="#3f87b8"/>
                    <rect x="226" y="78" width="20" height="8" rx="4" fill="#314155"/>
                    <path d="M214 112c8 6 18 8 28 4" fill="none" stroke="#ffd7b5" stroke-width="5" stroke-linecap="round"/>
                    <g class="cp-hand-card">
                        <rect x="248" y="104" width="28" height="36" rx="3" fill="#fff" stroke="#cfd8e3"/>
                        <rect x="253" y="111" width="18" height="3" rx="1.5" fill="#f09008"/>
                        <rect x="253" y="118" width="14" height="2" rx="1" fill="#d7dee6"/>
                    </g>
                </g>

                <g class="cp-manager-b">
                    <circle cx="198" cy="118" r="11" fill="#ffd7b5"/>
                    <path d="M186 128c4-8 20-8 24 0v26h-24z" fill="#f09008"/>
                    <rect x="190" y="112" width="16" height="6" rx="3" fill="#314155"/>
                    <path d="M180 138c6 4 14 6 22 3" fill="none" stroke="#ffd7b5" stroke-width="4" stroke-linecap="round"/>
                </g>

                <rect x="0" y="164" width="320" height="36" fill="url(#cp-sea)"/>
                <path class="cp-wave" d="M0 168c20 8 40-8 60 0s40-8 60 0 40-8 60 0 40-8 60 0 40-8 60 0v32H0z" fill="#7eb8df" opacity=".55"/>

                <g class="cp-ship">
                    <path d="M210 168h78l-8 16H218z" fill="#fff"/>
                    <rect x="228" y="148" width="42" height="20" rx="3" fill="#fff"/>
                    <rect x="236" y="138" width="12" height="12" rx="2" fill="#fff"/>
                    <rect x="234" y="152" width="8" height="8" rx="1" fill="#68a8d8"/>
                    <rect x="248" y="152" width="8" height="8" rx="1" fill="#68a8d8"/>
                    <rect x="262" y="152" width="8" height="8" rx="1" fill="#68a8d8"/>
                    <rect x="241" y="128" width="3" height="12" fill="#314155"/>
                    <path d="M244 128h18l-6 10H244z" fill="#f09008"/>
                </g>
            </svg>
        </div>

        <p class="cruise-preloader-eyebrow" id="cruise-preloader-eyebrow">Секунду… не паникуем</p>
        <p class="cruise-preloader-title" id="cruise-preloader-title">Наши менеджеры уже листают картотеки и подбирают туры</p>
        <p class="cruise-preloader-note" id="cruise-preloader-note">Пыль веков слетела с ящика «Средиземное море»</p>

        <div class="cruise-preloader-track" aria-hidden="true">
            <div class="cruise-preloader-fill" id="cruise-preloader-fill"></div>
        </div>
        <p class="cruise-preloader-percent" id="cruise-preloader-percent" aria-hidden="true">0%</p>
    </div>
</div>

<script>
(() => {
    const root = document.getElementById('cruise-preloader');
    const fill = document.getElementById('cruise-preloader-fill');
    const title = document.getElementById('cruise-preloader-title');
    const note = document.getElementById('cruise-preloader-note');
    const eyebrow = document.getElementById('cruise-preloader-eyebrow');
    const percent = document.getElementById('cruise-preloader-percent');
    if (!root || !fill || !title || !note || !eyebrow || !percent) return;

    const jokes = [
        {
            eyebrow: 'Секунду… не паникуем',
            title: 'Наши менеджеры уже листают картотеки и подбирают туры',
            note: 'Пыль веков слетела с ящика «Средиземное море»',
        },
        {
            eyebrow: 'Офисный экшен',
            title: 'Один менеджер держит лайнер, второй ищет каюту с видом',
            note: 'Третий параллельно кипятит чайник — так быстрее думается',
        },
        {
            eyebrow: 'Архив работает',
            title: 'Перебираем карточки: Нил, Волга, «куда угодно, лишь бы красиво»',
            note: 'Нашли стикер «срочно красиво» — хороший знак',
        },
        {
            eyebrow: 'Почти детектив',
            title: 'Сверяем даты, порты и свободные каюты как улики',
            note: 'Подозреваемый №1 — круиз с вкусным ужином на борту',
        },
        {
            eyebrow: 'Look4travel на связи',
            title: 'Ещё чуть-чуть: дотягиваем до идеального маршрута',
            note: 'Если задержались — значит, выбираем не «норм», а «вау»',
        },
    ];

    let timer = null;
    let jokeTimer = null;
    let progress = 0;
    let active = false;
    let jokeIndex = 0;

    const cruisePath = (url) => {
        try {
            const parsed = new URL(url, window.location.origin);
            return parsed.origin === window.location.origin
                && /^\/landingcruise(?:\/|$)/.test(parsed.pathname);
        } catch (error) {
            return false;
        }
    };

    const sameDocument = (url) => {
        try {
            const next = new URL(url, window.location.origin);
            return next.pathname === window.location.pathname
                && next.search === window.location.search
                && next.hash !== '';
        } catch (error) {
            return false;
        }
    };

    const applyJoke = (index) => {
        const joke = jokes[index % jokes.length];
        eyebrow.textContent = joke.eyebrow;
        title.textContent = joke.title;
        note.textContent = joke.note;
    };

    const paintJoke = (index, animate = true) => {
        if (!animate) {
            applyJoke(index);
            return;
        }
        title.classList.add('is-swap');
        note.classList.add('is-swap');
        eyebrow.classList.add('is-swap');
        window.setTimeout(() => {
            applyJoke(index);
            title.classList.remove('is-swap');
            note.classList.remove('is-swap');
            eyebrow.classList.remove('is-swap');
        }, 160);
    };

    const setProgress = (value) => {
        progress = Math.max(progress, Math.min(value, 96));
        fill.style.width = progress + '%';
        percent.textContent = Math.round(progress) + '%';
    };

    const tick = () => {
        if (!active) return;
        if (progress < 55) setProgress(progress + 2.4);
        else if (progress < 78) setProgress(progress + 0.9);
        else if (progress < 92) setProgress(progress + 0.25);
        timer = window.setTimeout(tick, 120);
    };

    const rotateJokes = () => {
        if (!active) return;
        jokeIndex += 1;
        paintJoke(jokeIndex);
        jokeTimer = window.setTimeout(rotateJokes, 2600);
    };

    const show = () => {
        if (active) return;
        active = true;
        progress = 0;
        jokeIndex = Math.floor(Math.random() * jokes.length);
        fill.style.width = '0%';
        percent.textContent = '0%';
        paintJoke(jokeIndex, false);
        root.hidden = false;
        root.setAttribute('aria-hidden', 'false');
        document.body.classList.add('is-cruise-loading');
        requestAnimationFrame(() => {
            root.classList.add('is-on');
            setProgress(10);
            tick();
            jokeTimer = window.setTimeout(rotateJokes, 2400);
        });
    };

    const hide = () => {
        active = false;
        if (timer) window.clearTimeout(timer);
        if (jokeTimer) window.clearTimeout(jokeTimer);
        root.classList.remove('is-on');
        root.hidden = true;
        root.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('is-cruise-loading');
        fill.style.width = '0%';
        progress = 0;
        percent.textContent = '0%';
    };

    document.addEventListener('submit', (event) => {
        const form = event.target.closest('.cruise-search-form');
        if (!form || event.defaultPrevented) return;
        if (cruisePath(form.getAttribute('action') || window.location.href)) show();
    });

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0) return;
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        const link = event.target.closest('a[href]');
        if (!link) return;

        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || link.target === '_blank' || link.hasAttribute('download')) return;
        if (!cruisePath(href) || sameDocument(href)) return;

        show();
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) hide();
    });

    window.addEventListener('pagehide', () => {
        if (active) setProgress(100);
    });
})();
</script>
