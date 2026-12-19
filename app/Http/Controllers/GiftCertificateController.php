<?php

namespace App\Http\Controllers;

use App\Http\Requests\GiftCertificateOrderRequest;
use App\Mail\GiftCertificateOrderMail;
use App\Models\GiftCertificateOrder;
use App\Services\Tochka\GiftCertificateSbpPayment;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class GiftCertificateController extends Controller
{
    public function order(GiftCertificateOrderRequest $request, GiftCertificateSbpPayment $sbp): JsonResponse
    {
        $data = $request->validated();
        $mode = $data['mode'];

        $order = GiftCertificateOrder::query()->create([
            'code' => GiftCertificateOrder::generateCode(),
            'amount' => (int) $data['amount'],
            'buyer_name' => $data['buyer_name'],
            'buyer_phone' => $data['buyer_phone'],
            'buyer_email' => $data['buyer_email'],
            'recipient_name' => filled($data['recipient_name'] ?? null) ? trim((string) $data['recipient_name']) : null,
            'wishes' => filled($data['wishes'] ?? null) ? trim((string) $data['wishes']) : null,
            'comment' => filled($data['comment'] ?? null) ? trim((string) $data['comment']) : null,
            'mode' => $mode,
            'status' => $mode === GiftCertificateOrder::MODE_PAY
                ? GiftCertificateOrder::STATUS_AWAITING_PAYMENT
                : GiftCertificateOrder::STATUS_NEW,
            'payload' => [
                'ip' => $request->ip(),
                'user_agent' => (string) $request->userAgent(),
            ],
        ]);

        if ($mode === GiftCertificateOrder::MODE_PAY) {
            $order = $sbp->ensureQr($order);
        }

        try {
            Mail::to('order@look4travel.ru')->send(new GiftCertificateOrderMail($order));
            Log::info('gift.order.mail_sent', [
                'code' => $order->code,
                'to' => 'order@look4travel.ru',
            ]);
        } catch (Throwable $exception) {
            Log::error('gift.order.mail_failed', [
                'code' => $order->code,
                'to' => 'order@look4travel.ru',
                'message' => $exception->getMessage(),
            ]);
        }

        return response()->json([
            'ok' => true,
            'message' => $mode === GiftCertificateOrder::MODE_PAY
                ? ($order->hasSbpQr()
                    ? 'Заявка создана. Откройте QR СБП или ссылку для оплаты.'
                    : 'Заявка создана. Ниже — сумма и реквизиты для оплаты.')
                : 'Заявка отправлена. Мы свяжемся с вами.',
            'order' => [
                'code' => $order->code,
                'amount' => $order->amount,
                'amount_formatted' => number_format($order->amount, 0, ',', ' ').' ₽',
                'mode' => $order->mode,
                'status' => $order->status,
                'pay_url' => $mode === GiftCertificateOrder::MODE_PAY
                    ? url('/gift/pay/'.$order->code)
                    : null,
                'sbp' => $order->hasSbpQr(),
            ],
        ]);
    }

    public function pay(string $code, GiftCertificateSbpPayment $sbp): View
    {
        $order = GiftCertificateOrder::query()
            ->where('code', $code)
            ->firstOrFail();

        if ($order->status !== GiftCertificateOrder::STATUS_PAID) {
            $order = $sbp->ensureQr($order);
            $order = $sbp->syncStatus($order);
        }

        return view('pages.gift-pay', [
            'order' => $order,
        ]);
    }

    public function status(string $code, GiftCertificateSbpPayment $sbp): JsonResponse
    {
        $order = GiftCertificateOrder::query()
            ->where('code', $code)
            ->firstOrFail();

        if ($order->status !== GiftCertificateOrder::STATUS_PAID) {
            $order = $sbp->syncStatus($order);
        }

        return response()->json([
            'ok' => true,
            'status' => $order->status,
            'paid' => $order->status === GiftCertificateOrder::STATUS_PAID,
            'code' => $order->code,
        ]);
    }
}
