<?php

namespace Tests\Feature;

use App\Models\GiftCertificateOrder;
use App\Models\SiteSetting;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class GiftCertificateSbpTest extends TestCase
{
    use RefreshDatabase;

    private string $privateKey;

    /** @var array<string, string> */
    private array $publicJwk;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->bootTestKeys();

        SiteSetting::current()->update([
            'tochka_jwt' => 'test-jwt',
            'tochka_client_id' => 'test-client',
            'tochka_account_id' => '40702810701500066075/044525104',
            'tochka_merchant_id' => 'MF0000000001',
        ]);

        config([
            'services.tochka.jwt' => 'test-jwt',
            'services.tochka.client_id' => 'test-client',
            'services.tochka.account_id' => '40702810701500066075/044525104',
            'services.tochka.merchant_id' => 'MF0000000001',
            'services.tochka.public_key_url' => 'https://keys.test/tochka-public',
            'services.tochka.verify_ssl' => false,
        ]);
    }

    public function test_pay_mode_creates_dynamic_sbp_qr(): void
    {
        Mail::fake();

        Http::fake([
            'https://enter.tochka.com/uapi/sbp/v1.0/qr-code/merchant/*' => Http::response([
                'Data' => [
                    'qrcId' => 'AS1000670TESTQRCODE000000000001',
                    'payload' => 'https://qr.nspk.ru/AS1000670TESTQRCODE000000000001',
                    'image' => [
                        'width' => 300,
                        'height' => 300,
                        'mediaType' => 'image/png',
                        'content' => base64_encode('fake-png'),
                    ],
                ],
                'Links' => [],
                'Meta' => [],
            ], 200),
        ]);

        $response = $this->postJson(route('gift.order'), [
            'buyer_name' => 'Игорь',
            'buyer_phone' => '+7 900 222-33-44',
            'buyer_email' => 'igor@example.com',
            'amount' => 50000,
            'mode' => 'pay',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('order.sbp', true);

        $order = GiftCertificateOrder::query()->firstOrFail();
        $this->assertSame('AS1000670TESTQRCODE000000000001', $order->sbp_qrc_id);
        $this->assertSame('https://qr.nspk.ru/AS1000670TESTQRCODE000000000001', $order->sbp_payload);

        $this->get(route('gift.pay', $order->code))
            ->assertOk()
            ->assertSee('Оплата через СБП', false)
            ->assertSee('https://qr.nspk.ru/AS1000670TESTQRCODE000000000001', false);
    }

    public function test_webhook_marks_order_paid(): void
    {
        $order = GiftCertificateOrder::query()->create([
            'code' => 'L4T-GIFT-SBP001',
            'amount' => 50000,
            'buyer_name' => 'Тест',
            'buyer_phone' => '+7 900 000-00-00',
            'buyer_email' => 'test@example.com',
            'mode' => GiftCertificateOrder::MODE_PAY,
            'status' => GiftCertificateOrder::STATUS_AWAITING_PAYMENT,
            'sbp_qrc_id' => 'AS1000670TESTQRCODE000000000001',
            'sbp_payload' => 'https://qr.nspk.ru/AS1000670TESTQRCODE000000000001',
        ]);

        Http::fake([
            'https://keys.test/tochka-public' => Http::response($this->publicJwk, 200),
        ]);
        Cache::forget('tochka.webhook.public_key');

        $jwt = JWT::encode([
            'webhookType' => 'incomingSbpPayment',
            'paymentType' => 'sbpPayment',
            'qrcId' => $order->sbp_qrc_id,
            'amount' => 5000000,
            'operationId' => 'OP-TEST-1',
            'purpose' => 'Оплата сертификата '.$order->code,
        ], $this->privateKey, 'RS256');

        $this->call('POST', route('tochka.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'text/plain',
        ], $jwt)->assertOk();

        $order->refresh();
        $this->assertSame(GiftCertificateOrder::STATUS_PAID, $order->status);
        $this->assertSame('OP-TEST-1', $order->sbp_operation_id);
        $this->assertNotNull($order->paid_at);
    }

    public function test_status_endpoint_syncs_accepted_payment(): void
    {
        $order = GiftCertificateOrder::query()->create([
            'code' => 'L4T-GIFT-SBP002',
            'amount' => 100000,
            'buyer_name' => 'Тест',
            'buyer_phone' => '+7 900 000-00-00',
            'buyer_email' => 'test@example.com',
            'mode' => GiftCertificateOrder::MODE_PAY,
            'status' => GiftCertificateOrder::STATUS_AWAITING_PAYMENT,
            'sbp_qrc_id' => 'AS1000670TESTQRCODE000000000002',
            'sbp_payload' => 'https://qr.nspk.ru/AS1000670TESTQRCODE000000000002',
        ]);

        Http::fake([
            'https://enter.tochka.com/uapi/sbp/v1.0/qr-codes/*/payment-status' => Http::response([
                'Data' => [
                    'paymentList' => [[
                        'qrcId' => $order->sbp_qrc_id,
                        'code' => 'RQ00000',
                        'status' => 'Accepted',
                        'message' => 'OK',
                        'trxId' => 'TRX-1',
                    ]],
                ],
                'Links' => [],
                'Meta' => [],
            ], 200),
        ]);

        $this->getJson(route('gift.pay.status', $order->code))
            ->assertOk()
            ->assertJsonPath('paid', true)
            ->assertJsonPath('status', GiftCertificateOrder::STATUS_PAID);

        $this->assertSame(GiftCertificateOrder::STATUS_PAID, $order->fresh()->status);
    }

    public function test_pay_falls_back_to_requisites_when_sbp_not_configured(): void
    {
        Mail::fake();
        SiteSetting::current()->update(['tochka_merchant_id' => null]);
        config(['services.tochka.merchant_id' => null]);

        $response = $this->postJson(route('gift.order'), [
            'buyer_name' => 'Игорь',
            'buyer_phone' => '+7 900 222-33-44',
            'buyer_email' => 'igor@example.com',
            'amount' => 50000,
            'mode' => 'pay',
        ])->assertOk();

        $this->assertFalse($response->json('order.sbp'));
        $order = GiftCertificateOrder::query()->firstOrFail();
        $this->assertNull($order->sbp_qrc_id);

        $this->get(route('gift.pay', $order->code))
            ->assertOk()
            ->assertSee('40702810701500066075', false)
            ->assertDontSee('Оплата через СБП', false);
    }

    public function test_invalid_webhook_signature_is_rejected(): void
    {
        Http::fake([
            'https://keys.test/tochka-public' => Http::response($this->publicJwk, 200),
        ]);
        Cache::forget('tochka.webhook.public_key');

        $this->call('POST', route('tochka.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'text/plain',
        ], 'not-a-jwt')->assertStatus(400);
    }

    private function bootTestKeys(): void
    {
        $resource = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);
        openssl_pkey_export($resource, $privateKey);
        $details = openssl_pkey_get_details($resource);

        $this->privateKey = $privateKey;
        $this->publicJwk = [
            'kty' => 'RSA',
            'alg' => 'RS256',
            'use' => 'sig',
            'e' => rtrim(strtr(base64_encode($details['rsa']['e']), '+/', '-_'), '='),
            'n' => rtrim(strtr(base64_encode($details['rsa']['n']), '+/', '-_'), '='),
        ];
    }
}
