@extends('layouts.site')

@section('title', 'Подарочные сертификаты на путешествие — Look4travel')
@section('meta_description', 'Подарочный сертификат Look4travel: выберите номинал, оформите заказ или оплату. Получатель сам выберет тур. Срок действия — 1 год.')
@section('canonical', '/gift')

@push('jsonld')
    @php
        $giftFaq = \App\Support\Seo::faqPage([
            ['question' => 'Сколько действует сертификат?', 'answer' => 'Один год с момента оплаты.'],
            ['question' => 'На что можно потратить?', 'answer' => 'На подбор и оплату тура через Look4travel. Если суммы не хватает — доплатите разницу.'],
            ['question' => 'Как активировать?', 'answer' => 'Получатель пишет или звонит нам, называет номер сертификата — менеджер подберёт тур и зачтёт номинал.'],
            ['question' => 'Можно ли подарить компании?', 'answer' => 'Да. Сертификат подходит для отдыха вдвоём, с детьми или друзьями — лимит только сумма.'],
        ]);
    @endphp
    @if ($giftFaq)
        <script type="application/ld+json">{!! json_encode($giftFaq, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
@endpush

@section('content')
    <article class="gift-page">
        <section class="gift-hero">
            <div class="wrap gift-hero-inner">
                <div class="gift-hero-copy">
                    <p class="eyebrow">Look4travel · Подарок</p>
                    <h1>Сертификат на <span>путешествие</span></h1>
                    <p class="gift-hero-lead">Подарите поездку, а не вещь на полке. Получатель сам выберет направление, даты и отель — вы задаёте только сумму.</p>
                    <div class="gift-hero-actions">
                        <a class="gift-btn is-primary" href="#amounts">Выбрать номинал</a>
                        <a class="gift-btn is-ghost" href="#order">Оформить</a>
                    </div>
                </div>
                <figure class="gift-hero-visual">
                    <img src="/images/gift/certificate.jpg" alt="Подарочный сертификат Look4travel на путешествие" width="640" height="900" loading="eager">
                </figure>
            </div>
        </section>

        <section class="gift-reasons wrap">
            <article class="gift-reason">
                <strong>Быстрое оформление</strong>
                <p>Заявка за минуту. После оплаты менеджер пришлёт сертификат с уникальным номером.</p>
            </article>
            <article class="gift-reason">
                <strong>Выбор за получателем</strong>
                <p>Море, город или горы — тур подбирается под вкус того, кому дарите.</p>
            </article>
            <article class="gift-reason">
                <strong>Подарок с эмоциями</strong>
                <p>Вместо пылящейся вещи — реальные впечатления и поездка, которую ждут.</p>
            </article>
        </section>

        <section class="gift-amounts wrap" id="amounts">
            <div class="gift-section-head">
                <p class="eyebrow">Номинал</p>
                <h2>Выберите сумму сертификата</h2>
                <p>Готовые варианты или свой номинал от 10 000 ₽.</p>
            </div>
            <div class="gift-amount-grid" data-gift-amounts>
                @foreach ([50000, 100000, 150000] as $amount)
                    <button
                        class="gift-amount @if ($amount === 100000) is-active @endif"
                        type="button"
                        data-gift-amount="{{ $amount }}"
                    >
                        <strong>{{ number_format($amount, 0, ',', ' ') }} ₽</strong>
                        <span>Подарочный сертификат</span>
                    </button>
                @endforeach
                <button class="gift-amount is-custom" type="button" data-gift-amount="custom">
                    <strong>Свой номинал</strong>
                    <span>Укажите сумму в форме</span>
                </button>
            </div>
        </section>

        <section class="gift-steps wrap">
            <div class="gift-section-head">
                <p class="eyebrow">Как это работает</p>
                <h2>Три шага до подарка</h2>
            </div>
            <ol class="gift-steps-list">
                <li>
                    <strong>Выберите сумму</strong>
                    <span>Номинал или свой вариант — сертификат действует на туры Look4travel.</span>
                </li>
                <li>
                    <strong>Оформите заявку</strong>
                    <span>Можно сразу перейти к оплате или оставить заказ — менеджер свяжется.</span>
                </li>
                <li>
                    <strong>Передайте сертификат</strong>
                    <span>После оплаты вы получите файл с номером. Получатель активирует его через нас.</span>
                </li>
            </ol>
        </section>

        <section class="gift-order wrap" id="order">
            <div class="gift-order-panel">
                <div class="gift-order-copy">
                    <p class="eyebrow">Оформление</p>
                    <h2>Заявка на сертификат</h2>
                    <p>Заполните контакты и сумму. Пожелания к поездке — по желанию: куда, даты, сколько человек.</p>
                </div>

                <form class="gift-form" method="post" data-gift-form>
                    @csrf
                    <input type="hidden" name="amount" value="100000" data-gift-amount-input>
                    <input type="hidden" name="mode" value="order" data-gift-mode-input>

                    <label>
                        <span>Ваше имя</span>
                        <input type="text" name="buyer_name" required maxlength="120" autocomplete="name" placeholder="Как к вам обращаться">
                    </label>
                    <div class="gift-form-row">
                        <label>
                            <span>Телефон</span>
                            <input type="tel" name="buyer_phone" required maxlength="40" autocomplete="tel" placeholder="+7 …">
                        </label>
                        <label>
                            <span>Почта</span>
                            <input type="email" name="buyer_email" required maxlength="180" autocomplete="email" placeholder="name@example.com">
                        </label>
                    </div>
                    <label class="gift-custom-amount" data-gift-custom-wrap hidden>
                        <span>Свой номинал, ₽</span>
                        <input type="number" min="10000" max="1000000" step="1000" placeholder="например 75000" data-gift-custom-input>
                    </label>
                    <label>
                        <span>Кому подарок</span>
                        <input type="text" name="recipient_name" maxlength="120" placeholder="Имя получателя (необязательно)">
                    </label>
                    <label>
                        <span>Пожелания к поездке</span>
                        <textarea name="wishes" rows="3" maxlength="2000" placeholder="Куда, примерные даты, сколько человек"></textarea>
                    </label>
                    <label>
                        <span>Комментарий</span>
                        <textarea name="comment" rows="2" maxlength="2000" placeholder="Удобное время для связи и другие детали"></textarea>
                    </label>

                    <p class="gift-form-status" data-gift-status hidden></p>

                    <div class="gift-form-actions">
                        <button class="gift-btn is-primary" type="submit" data-gift-submit="order">Заказать</button>
                        <button class="gift-btn is-pay" type="submit" data-gift-submit="pay">Оплатить</button>
                    </div>
                    <p class="gift-form-note">«Оплатить» — создадим заявку и покажем реквизиты. «Заказать» — менеджер свяжется и поможет с оформлением.</p>
                </form>
            </div>
        </section>

        <section class="gift-faq wrap">
            <div class="gift-section-head">
                <p class="eyebrow">Вопросы</p>
                <h2>Коротко о сертификате</h2>
            </div>
            <div class="gift-faq-list">
                <details>
                    <summary>Сколько действует сертификат?</summary>
                    <p>Один год с момента оплаты.</p>
                </details>
                <details>
                    <summary>На что можно потратить?</summary>
                    <p>На подбор и оплату тура через Look4travel. Если суммы не хватает — доплатите разницу.</p>
                </details>
                <details>
                    <summary>Как активировать?</summary>
                    <p>Получатель пишет или звонит нам, называет номер сертификата — менеджер подберёт тур и зачтёт номинал.</p>
                </details>
                <details>
                    <summary>Можно ли подарить компании?</summary>
                    <p>Да. Сертификат подходит для отдыха вдвоём, с детьми или друзьями — лимит только сумма.</p>
                </details>
            </div>
        </section>
    </article>
@endsection

@push('scripts')
<script>
    (() => {
        const form = document.querySelector('[data-gift-form]');
        if (! form) return;

        const amountInput = form.querySelector('[data-gift-amount-input]');
        const modeInput = form.querySelector('[data-gift-mode-input]');
        const customWrap = form.querySelector('[data-gift-custom-wrap]');
        const customInput = form.querySelector('[data-gift-custom-input]');
        const status = form.querySelector('[data-gift-status]');
        const amountButtons = [...document.querySelectorAll('[data-gift-amount]')];

        const showStatus = (text, ok) => {
            status.hidden = ! text;
            status.textContent = text || '';
            status.classList.toggle('is-ok', Boolean(ok));
            status.classList.toggle('is-error', Boolean(text) && ! ok);
        };

        const setAmount = (value) => {
            amountButtons.forEach((btn) => btn.classList.toggle('is-active', btn.dataset.giftAmount === String(value) || (value === 'custom' && btn.dataset.giftAmount === 'custom')));
            if (value === 'custom') {
                customWrap.hidden = false;
                amountInput.value = customInput.value || '';
            } else {
                customWrap.hidden = true;
                amountInput.value = String(value);
            }
        };

        amountButtons.forEach((btn) => {
            btn.addEventListener('click', () => setAmount(btn.dataset.giftAmount));
        });

        customInput?.addEventListener('input', () => {
            amountInput.value = customInput.value || '';
        });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const submitter = event.submitter;
            const mode = submitter?.dataset?.giftSubmit || 'order';
            modeInput.value = mode;

            if (customWrap && ! customWrap.hidden) {
                amountInput.value = customInput.value || '';
            }

            showStatus('', false);
            form.querySelectorAll('[data-gift-submit]').forEach((btn) => { btn.disabled = true; });

            try {
                const response = await fetch(@json(route('gift.order')), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });

                const payload = await response.json().catch(() => ({}));
                if (! response.ok) {
                    const errors = payload.errors ? Object.values(payload.errors).flat().join(' ') : '';
                    throw new Error(errors || payload.message || 'Не удалось отправить заявку.');
                }

                if (mode === 'pay' && payload.order?.pay_url) {
                    window.location.href = payload.order.pay_url;
                    return;
                }

                showStatus(payload.message || 'Заявка отправлена.', true);
                form.reset();
                setAmount(100000);
            } catch (error) {
                showStatus(error.message || 'Не удалось отправить заявку.', false);
            } finally {
                form.querySelectorAll('[data-gift-submit]').forEach((btn) => { btn.disabled = false; });
            }
        });
    })();
</script>
@endpush
