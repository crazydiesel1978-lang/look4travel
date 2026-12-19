<?php

namespace App\Services\Tochka;

use App\Models\SiteSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class TochkaClient
{
    public function jwt(): ?string
    {
        $stored = SiteSetting::current()->tochka_jwt;

        return filled($stored) ? $stored : config('services.tochka.jwt');
    }

    public function clientId(): ?string
    {
        $stored = SiteSetting::current()->tochka_client_id;

        return filled($stored) ? $stored : config('services.tochka.client_id');
    }

    public function accountId(): ?string
    {
        $stored = SiteSetting::current()->tochka_account_id;

        return filled($stored) ? $stored : config('services.tochka.account_id');
    }

    public function merchantId(): ?string
    {
        $stored = SiteSetting::current()->tochka_merchant_id;

        return filled($stored) ? $stored : config('services.tochka.merchant_id');
    }

    public function customerCode(): ?string
    {
        $stored = SiteSetting::current()->tochka_customer_code;

        return filled($stored) ? $stored : config('services.tochka.customer_code');
    }

    public function configured(): bool
    {
        return filled($this->jwt());
    }

    public function sbpConfigured(): bool
    {
        return $this->configured()
            && filled($this->accountId())
            && filled($this->merchantId());
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $path, array $query = []): array
    {
        try {
            return $this->decode($this->request()->get($path, $query));
        } catch (ConnectionException $exception) {
            throw new TochkaException($this->connectionMessage($exception), 0, $exception);
        }
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function post(string $path, array $body = []): array
    {
        try {
            return $this->decode($this->request()->post($path, $body));
        } catch (ConnectionException $exception) {
            throw new TochkaException($this->connectionMessage($exception), 0, $exception);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function accounts(): array
    {
        $payload = $this->get('/open-banking/v1.0/accounts');
        $accounts = $payload['Data']['Account'] ?? [];

        return is_array($accounts) ? array_values($accounts) : [];
    }

    /**
     * @return array{statementId: string, accountId: string}
     */
    public function initStatement(string $accountId, string $startDate, string $endDate): array
    {
        $payload = $this->post('/open-banking/v1.0/statements', [
            'Data' => [
                'Statement' => [
                    'accountId' => $accountId,
                    'startDateTime' => $startDate,
                    'endDateTime' => $endDate,
                ],
            ],
        ]);

        $statement = $payload['Data']['Statement'] ?? null;
        if (is_array($statement) && array_is_list($statement)) {
            $statement = $statement[0] ?? null;
        }

        $statementId = is_array($statement) ? ($statement['statementId'] ?? null) : null;
        if (blank($statementId)) {
            throw new TochkaException('Точка не вернула statementId.');
        }

        return [
            'statementId' => (string) $statementId,
            'accountId' => $accountId,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getStatement(string $accountId, string $statementId): array
    {
        $path = '/open-banking/v1.0/accounts/'.$accountId.'/statements/'.$statementId;

        return $this->get($path);
    }

    /**
     * @return array<string, mixed>
     */
    public function waitForStatement(string $accountId, string $statementId, int $attempts = 12, int $sleepMs = 800): array
    {
        $last = [];

        for ($i = 0; $i < $attempts; $i++) {
            $last = $this->getStatement($accountId, $statementId);
            $statement = $this->firstStatement($last);
            $status = strtolower((string) ($statement['status'] ?? ''));

            if ($status === 'ready') {
                return $statement;
            }

            usleep($sleepMs * 1000);
        }

        $status = $this->firstStatement($last)['status'] ?? 'unknown';

        throw new TochkaException('Выписка не готова (статус: '.$status.'). Попробуйте ещё раз.');
    }

    /**
     * @return array{qrcId: string, payload: string, image:?string}
     */
    public function registerDynamicQrCode(
        string $merchantId,
        string $accountId,
        int $amountKopecks,
        string $paymentPurpose,
        ?string $redirectUrl = null,
        ?int $ttlMinutes = null,
    ): array {
        $body = [
            'Data' => [
                'amount' => $amountKopecks,
                'currency' => 'RUB',
                'paymentPurpose' => mb_substr($paymentPurpose, 0, 140),
                'qrcType' => '02',
                'sourceName' => 'look4travel-gift',
                'ttl' => $ttlMinutes ?? (int) config('services.tochka.sbp_ttl_minutes', 1440),
                'imageParams' => [
                    'width' => 300,
                    'height' => 300,
                    'mediaType' => 'image/png',
                ],
            ],
        ];

        if (filled($redirectUrl)) {
            $body['Data']['redirectUrl'] = $redirectUrl;
        }

        $path = sprintf(
            '/sbp/v1.0/qr-code/merchant/%s/%s',
            rawurlencode($merchantId),
            rawurlencode($accountId),
        );

        $payload = $this->post($path, $body);
        $data = is_array($payload['Data'] ?? null) ? $payload['Data'] : [];

        $qrcId = (string) ($data['qrcId'] ?? '');
        $link = (string) ($data['payload'] ?? '');
        if ($qrcId === '' || $link === '') {
            throw new TochkaException('Точка не вернула QR-код СБП.');
        }

        $image = data_get($data, 'image.content');

        return [
            'qrcId' => $qrcId,
            'payload' => $link,
            'image' => filled($image) ? (string) $image : null,
        ];
    }

    /**
     * @param  list<string>  $qrcIds
     * @return list<array<string, mixed>>
     */
    public function qrPaymentStatuses(array $qrcIds): array
    {
        $ids = array_values(array_filter(array_map('strval', $qrcIds)));
        if ($ids === []) {
            return [];
        }

        $path = '/sbp/v1.0/qr-codes/'.rawurlencode(implode(',', $ids)).'/payment-status';
        $payload = $this->get($path);
        $list = data_get($payload, 'Data.paymentList', []);

        return is_array($list) ? array_values($list) : [];
    }

    /**
     * @param  list<string>  $webhookTypes
     * @return array<string, mixed>
     */
    public function upsertWebhook(string $url, array $webhookTypes): array
    {
        $clientId = $this->clientId();
        if (blank($clientId)) {
            throw new TochkaException('client_id Точки не задан.');
        }

        $body = [
            'url' => $url,
            'webhooksList' => array_values($webhookTypes),
        ];

        try {
            return $this->put('/webhook/v1.0/'.rawurlencode($clientId), $body);
        } catch (TochkaException $exception) {
            // Если вебхук уже есть — обновляем.
            return $this->post('/webhook/v1.0/'.rawurlencode($clientId), $body);
        }
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function put(string $path, array $body = []): array
    {
        try {
            return $this->decode($this->request()->put($path, $body));
        } catch (ConnectionException $exception) {
            throw new TochkaException($this->connectionMessage($exception), 0, $exception);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function firstStatement(array $payload): array
    {
        $statement = $payload['Data']['Statement'] ?? [];

        if (is_array($statement) && array_is_list($statement)) {
            $statement = $statement[0] ?? [];
        }

        return is_array($statement) ? $statement : [];
    }

    private function request(): PendingRequest
    {
        $jwt = $this->jwt();
        if (blank($jwt)) {
            throw new TochkaException('JWT Точки не задан.');
        }

        $request = Http::baseUrl(rtrim((string) config('services.tochka.url'), '/'))
            ->withToken($jwt)
            ->acceptJson()
            ->asJson()
            ->timeout(25);

        if (! config('services.tochka.verify_ssl', true)) {
            return $request->withoutVerifying();
        }

        $caBundle = config('services.tochka.ca_bundle');
        if (filled($caBundle) && is_file((string) $caBundle)) {
            return $request->withOptions(['verify' => $caBundle]);
        }

        return $request;
    }

    private function connectionMessage(ConnectionException $exception): string
    {
        $message = $exception->getMessage();

        if (str_contains($message, 'SSL certificate') || str_contains($message, 'certificate')) {
            return 'Ошибка SSL при обращении к Точке. Нужен Russian Trusted Root CA (файл resources/certs/russian_trusted_root_ca.pem) или TOCHKA_VERIFY_SSL=false на dev.';
        }

        return 'Нет связи с Точкой: '.$message;
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(Response $response): array
    {
        if ($response->failed()) {
            $message = data_get($response->json(), 'message')
                ?? data_get($response->json(), 'Errors.0.message')
                ?? data_get($response->json(), 'error')
                ?? ('HTTP '.$response->status());

            throw new TochkaException('Точка ответила ошибкой: '.$message);
        }

        $json = $response->json();
        if (! is_array($json)) {
            throw new TochkaException('Точка вернула пустой ответ.');
        }

        return $json;
    }
}
