<script>
    (() => {
        document.querySelectorAll('[data-blog-slider]').forEach((slider) => {
            const track = slider.querySelector('.blog-slider-track');
            const slides = [...track.querySelectorAll(':scope > img, :scope > a')];
            const dots = [...slider.querySelectorAll('[data-blog-dots] button')];
            const counter = slider.querySelector('[data-blog-counter]');
            const prev = slider.querySelector('[data-blog-prev]');
            const next = slider.querySelector('[data-blog-next]');
            if (slides.length < 2) return;
            let index = 0;

            const paint = () => {
                track.style.transform = 'translateX(' + (-index * 100) + '%)';
                dots.forEach((dot, dotIndex) => dot.classList.toggle('is-active', dotIndex === index));
                if (counter) counter.textContent = (index + 1) + ' / ' + slides.length;
            };

            prev?.addEventListener('click', () => {
                index = (index - 1 + slides.length) % slides.length;
                paint();
            });
            next?.addEventListener('click', () => {
                index = (index + 1) % slides.length;
                paint();
            });
            dots.forEach((dot, dotIndex) => {
                dot.addEventListener('click', () => {
                    index = dotIndex;
                    paint();
                });
            });
            paint();
        });

        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const viewedKey = 'l4t_blog_views';
        const remembered = (() => {
            try {
                return JSON.parse(sessionStorage.getItem(viewedKey) || '[]');
            } catch (_) {
                return [];
            }
        })();
        const markRemembered = (id) => {
            if (remembered.includes(id)) return;
            remembered.push(id);
            try {
                sessionStorage.setItem(viewedKey, JSON.stringify(remembered));
            } catch (_) {}
        };

        const recordView = (card) => {
            const id = Number(card.getAttribute('data-blog-post-id') || 0);
            const url = card.getAttribute('data-blog-view-url');
            if (! id || ! url || remembered.includes(id) || card.dataset.blogViewSent === '1') {
                return;
            }

            card.dataset.blogViewSent = '1';
            markRemembered(id);

            fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
                },
                credentials: 'same-origin',
            }).then((response) => response.ok ? response.json() : null).then((payload) => {
                if (! payload?.label) return;
                const label = card.querySelector('[data-blog-views]');
                if (! label) return;
                label.textContent = '👁 ' + payload.label;
                label.setAttribute('aria-label', payload.label);
            }).catch(() => {});
        };

        const cards = [...document.querySelectorAll('[data-blog-post-id][data-blog-view-url]')];
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (! entry.isIntersecting || entry.intersectionRatio < 0.45) return;
                    recordView(entry.target);
                    observer.unobserve(entry.target);
                });
            }, { threshold: [0.45] });

            cards.forEach((card) => observer.observe(card));
        } else {
            cards.forEach((card) => recordView(card));
        }
    })();
</script>
