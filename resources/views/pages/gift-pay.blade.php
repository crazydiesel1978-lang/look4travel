@extends('layouts.site')

@section('title', 'Оплата сертификата '.$order->code.' — Look4travel')
@section('robots', 'noindex,nofollow')
@section('canonical', url()->current())

@section('content')
    <article class="gift-pay-page">
        <section class="wrap gift-pay-panel">
            <p class="eyebrow">Оплата сертификата</p>
            <h1>Заявка <span>{{ $order->code }}</span></h1>
            <p class="gift-pay-lead">
                Номинал к оплате:
                <strong>{{ number_format($order->amount, 0, ',', ' ') }} ₽</strong>.
            </p>

            @if ($order->status === \App\Models\GiftCertificateOrder::STATUS_PAID)
                <p class="gift-pay-badge is-ok" data-gift-pay-badge>Оплачено. Менеджер отправит сертификат на {{ $order->buyer_email }}.</p>
            @else
                <p class="gift-pay-badge" data-gift-pay-badge>Ожидает оплаты. После поступления денег отметим заявку и вышлем сертификат.</p>
            @endif

            @if ($order->hasSbpQr() && $order->status !== \App\Models\GiftCertificateOrder::STATUS_PAID)
                <div class="gift-pay-sbp" data-gift-sbp>
                    <h2>Оплата через СБП</h2>
                    <p>Отсканируйте QR в приложении банка или откройте ссылку на телефоне.</p>
                    @if ($order->sbpQrDataUri())
                        <img class="gift-pay-qr" src="{{ $order->sbpQrDataUri() }}" alt="QR-код СБП для оплаты сертификата {{ $order->code }}" width="300" height="300">
                    @endif
                    <div class="gift-pay-actions">
                        <a class="gift-btn is-primary" href="{{ $order->sbp_payload }}" target="_blank" rel="noopener">Оплатить в банке</a>
                    </div>
                </div>
            @endif

            <details class="gift-pay-requisites-wrap" @if (! $order->hasSbpQr()) open @endif>
                <summary>Оплата по реквизитам</summary>
                <p class="gift-pay-lead">В назначении платежа укажите код заявки.</p>
                <dl class="gift-pay-requisites">
                    <div>
                        <dt>Получатель</dt>
                        <dd>ООО «ЛУКФОР»</dd>
                    </div>
                    <div>
                        <dt>ИНН</dt>
                        <dd>9723099365</dd>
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
                        <dt>Назначение</dt>
                        <dd>Оплата сертификата {{ $order->code }}</dd>
                    </div>
                </dl>
            </details>

            <div class="gift-pay-actions">
                <a class="gift-btn is-ghost" href="mailto:order@look4travel.ru?subject={{ rawurlencode('Оплата сертификата '.$order->code) }}">Написать менеджеру</a>
                <a class="gift-btn is-ghost" href="{{ url('/gift') }}">К выбору номинала</a>
            </div>
        </section>
    </article>
@endsection

@if ($order->status !== \App\Models\GiftCertificateOrder::STATUS_PAID)
@push('scripts')
<script>
    (() => {
        const statusUrl = @json(route('gift.pay.status', $order->code));
        const badge = document.querySelector('[data-gift-pay-badge]');
        const sbp = document.querySelector('[data-gift-sbp]');
        let stopped = false;

        const markPaid = () => {
            stopped = true;
            if (badge) {
                badge.classList.add('is-ok');
                badge.textContent = 'Оплачено. Менеджер отправит сертификат на {{ $order->buyer_email }}.';
            }
            sbp?.remove();
        };

        const tick = async () => {
            if (stopped) return;
            try {
                const response = await fetch(statusUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                const payload = await response.json();
                if (payload.paid) {
                    markPaid();
                    return;
                }
            } catch (e) {}
            setTimeout(tick, 4000);
        };

        setTimeout(tick, 4000);
    })();
</script>
@endpush
@endif
