<?php

namespace App\Http\Controllers;

use App\Services\Tochka\GiftCertificateSbpPayment;
use App\Services\Tochka\TochkaException;
use App\Services\Tochka\TochkaWebhookVerifier;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class TochkaWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        TochkaWebhookVerifier $verifier,
        GiftCertificateSbpPayment $payments,
    ): Response {
        $raw = $request->getContent();

        try {
            $event = $verifier->decode($raw);
        } catch (TochkaException $exception) {
            Log::warning('tochka.webhook.invalid', ['message' => $exception->getMessage()]);

            // Точка требует 200 на тест/повтор; при битой подписи отвечаем 400.
            return response('invalid signature', 400);
        }

        $type = (string) ($event['webhookType'] ?? '');

        if ($type === 'incomingSbpPayment') {
            $payments->handleIncomingSbpPayment($event);
        }

        return response('ok', 200);
    }
}
