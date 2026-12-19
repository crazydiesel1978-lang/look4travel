<?php

namespace App\Services\Tochka;

use App\Models\GiftCertificateOrder;
use Illuminate\Support\Facades\Log;

class GiftCertificateSbpPayment
{
    public function __construct(private readonly TochkaClient $tochka) {}

    public function ensureQr(GiftCertificateOrder $order): GiftCertificateOrder
    {
        if ($order->status === GiftCertificateOrder::STATUS_PAID || $order->hasSbpQr()) {
            return $order;
        }

        if (! $this->tochka->sbpConfigured()) {
            return $order;
        }

        try {
            $qr = $this->tochka->registerDynamicQrCode(
                merchantId: (string) $this->tochka->merchantId(),
                accountId: (string) $this->tochka->accountId(),
                amountKopecks: ((int) $order->amount) * 100,
                paymentPurpose: 'Оплата сертификата '.$order->code,
                redirectUrl: url('/gift/pay/'.$order->code),
            );

            $order->update([
                'sbp_qrc_id' => $qr['qrcId'],
                'sbp_payload' => $qr['payload'],
                'sbp_qr_image' => $qr['image'],
                'payload' => array_merge($order->payload ?? [], [
                    'sbp' => [
                        'created_at' => now()->toIso8601String(),
                        'merchant_id' => $this->tochka->merchantId(),
                        'account_id' => $this->tochka->accountId(),
                    ],
                ]),
            ]);
        } catch (TochkaException $exception) {
            Log::warning('gift.sbp.qr_failed', [
                'order' => $order->code,
                'message' => $exception->getMessage(),
            ]);

            $order->update([
                'payload' => array_merge($order->payload ?? [], [
                    'sbp_error' => $exception->getMessage(),
                ]),
            ]);
        }

        return $order->refresh();
    }

    public function syncStatus(GiftCertificateOrder $order): GiftCertificateOrder
    {
        if ($order->status === GiftCertificateOrder::STATUS_PAID || blank($order->sbp_qrc_id)) {
            return $order;
        }

        if (! $this->tochka->configured()) {
            return $order;
        }

        try {
            $statuses = $this->tochka->qrPaymentStatuses([(string) $order->sbp_qrc_id]);
            $row = $statuses[0] ?? null;
            if (! is_array($row)) {
                return $order;
            }

            if (($row['status'] ?? null) === 'Accepted') {
                $order->markPaid(isset($row['trxId']) ? (string) $row['trxId'] : null);
            }
        } catch (TochkaException $exception) {
            Log::warning('gift.sbp.status_failed', [
                'order' => $order->code,
                'message' => $exception->getMessage(),
            ]);
        }

        return $order->refresh();
    }

    /**
     * @param  array<string, mixed>  $event
     */
    public function handleIncomingSbpPayment(array $event): ?GiftCertificateOrder
    {
        $qrcId = (string) ($event['qrcId'] ?? '');
        if ($qrcId === '') {
            return null;
        }

        $order = GiftCertificateOrder::query()->where('sbp_qrc_id', $qrcId)->first();
        if (! $order) {
            return null;
        }

        $amountKopecks = isset($event['amount']) ? (int) $event['amount'] : null;
        if ($amountKopecks !== null && $amountKopecks > 0 && $amountKopecks !== ((int) $order->amount) * 100) {
            Log::warning('gift.sbp.amount_mismatch', [
                'order' => $order->code,
                'expected' => ((int) $order->amount) * 100,
                'got' => $amountKopecks,
            ]);

            return $order;
        }

        if ($order->status !== GiftCertificateOrder::STATUS_PAID) {
            $operationId = (string) ($event['operationId'] ?? $event['trxId'] ?? '');
            $order->markPaid($operationId !== '' ? $operationId : null);
        }

        return $order->refresh();
    }
}
