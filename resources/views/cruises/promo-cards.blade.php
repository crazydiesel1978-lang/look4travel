<div class="cruise-promo-list">
    @foreach ($promos as $promo)
        @php
            $promoUrl = route('cruises.index', ['promo' => $promo['ids']]);
            $promoBody = trim((string) ($promo['body'] ?? $promo['text'] ?? ''));
        @endphp
        <article class="cruise-promo">
            <button type="button" class="cruise-promo-open" data-promo-open>
                @unless (\Illuminate\Support\Str::startsWith($promo['title'], 'Акция'))
                    <span class="cruise-promo-kicker">Акция</span>
                @endunless
                <strong>{{ $promo['title'] }}</strong>
                @if (($promo['text'] ?? '') !== '')
                    <p>{{ $promo['text'] }}</p>
                @endif
                <span class="cruise-promo-more">Подробнее</span>
            </button>
            <a class="cruise-promo-count" href="{{ $promoUrl }}">{{ number_format($promo['count'], 0, ',', ' ') }} {{ trans_choice('круиз|круиза|круизов', $promo['count']) }}</a>
            <template data-promo-title>{{ $promo['title'] }}</template>
            <template data-promo-href>{{ $promoUrl }}</template>
            <template data-promo-body>{{ $promoBody }}</template>
        </article>
    @endforeach
</div>

<dialog class="sight-dialog cruise-promo-dialog" data-promo-dialog aria-labelledby="cruise-promo-dialog-title">
    <div class="cruise-promo-dialog-head">
        <h2 id="cruise-promo-dialog-title" data-promo-dialog-title></h2>
        <button class="dialog-close" type="button" data-promo-close aria-label="Закрыть">×</button>
    </div>
    <div class="sight-dialog-body">
        <div class="cruise-promo-dialog-text" data-promo-dialog-text></div>
        <a class="cruise-promo-go" data-promo-dialog-go href="{{ route('cruises.index') }}">Смотреть круизы</a>
    </div>
</dialog>

<script>
(() => {
    const dialog = document.querySelector('[data-promo-dialog]');
    if (!dialog || dialog.dataset.ready === '1') return;
    dialog.dataset.ready = '1';

    const titleEl = dialog.querySelector('[data-promo-dialog-title]');
    const textEl = dialog.querySelector('[data-promo-dialog-text]');
    const goEl = dialog.querySelector('[data-promo-dialog-go]');

    const open = (card) => {
        const title = card.querySelector('[data-promo-title]')?.content?.textContent?.trim() || '';
        const href = card.querySelector('[data-promo-href]')?.content?.textContent?.trim() || '';
        const body = card.querySelector('[data-promo-body]')?.content?.textContent || '';
        if (titleEl) titleEl.textContent = title;
        if (textEl) textEl.textContent = body.trim();
        if (goEl && href) goEl.href = href;
        if (typeof dialog.showModal === 'function') dialog.showModal();
    };

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-promo-open]');
        if (trigger) {
            event.preventDefault();
            const card = trigger.closest('.cruise-promo');
            if (card) open(card);
            return;
        }
        if (event.target.closest('[data-promo-close]') || event.target === dialog) {
            dialog.close();
        }
    });

    dialog.addEventListener('cancel', () => dialog.close());
})();
</script>
