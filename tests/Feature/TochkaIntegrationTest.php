<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\TochkaTransaction;
use App\Models\User;
use App\Services\Tochka\TochkaStatementSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TochkaIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_admin_tochka_page_shows_connection_checklist(): void
    {
        $this->actingAs(User::query()->first());

        $this->get('/admin/tochka')
            ->assertOk()
            ->assertSee('Банк Точка')
            ->assertSee('Что нужно для подключения')
            ->assertSee('JWT-ключ')
            ->assertSee('ReadStatements');
    }

    public function test_admin_tochka_payments_page_is_available(): void
    {
        $this->actingAs(User::query()->first());

        $this->get('/admin/tochka-transactions')
            ->assertOk()
            ->assertSee('Платежи Точка');
    }

    public function test_tochka_client_uses_russian_trusted_ca_bundle(): void
    {
        $this->assertFileExists((string) config('services.tochka.ca_bundle'));
        $this->assertTrue((bool) config('services.tochka.verify_ssl'));
    }

    public function test_statement_sync_imports_credits_and_debits(): void
    {
        SiteSetting::current()->update([
            'tochka_jwt' => 'test-jwt',
            'tochka_account_id' => '40702810900000000001/044525104',
        ]);

        Http::fake([
            'https://enter.tochka.com/uapi/open-banking/v1.0/statements' => Http::response([
                'Data' => [
                    'Statement' => [
                        'statementId' => 'st-1',
                        'accountId' => '40702810900000000001/044525104',
                    ],
                ],
            ], 200),
            'https://enter.tochka.com/uapi/open-banking/v1.0/accounts/*/statements/*' => Http::response([
                'Data' => [
                    'Statement' => [[
                        'status' => 'Ready',
                        'Transaction' => [
                            [
                                'transactionId' => 'tx-in-1',
                                'creditDebitIndicator' => 'Credit',
                                'status' => 'Booked',
                                'documentNumber' => '101',
                                'documentProcessDate' => '2026-11-20',
                                'description' => 'Оплата тура',
                                'Amount' => ['amount' => 15000.5, 'currency' => 'RUB'],
                                'DebtorParty' => ['name' => 'Иван Иванов', 'inn' => '123456789012'],
                            ],
                            [
                                'transactionId' => 'tx-out-1',
                                'creditDebitIndicator' => 'Debit',
                                'status' => 'Booked',
                                'documentNumber' => '202',
                                'documentProcessDate' => '2026-11-21',
                                'description' => 'Оплата поставщику',
                                'Amount' => ['amount' => 5000, 'currency' => 'RUB'],
                                'CreditorParty' => ['name' => 'ООО Поставщик', 'inn' => '7701234567'],
                            ],
                        ],
                    ]],
                ],
            ], 200),
        ]);

        $result = app(TochkaStatementSync::class)->sync();

        $this->assertSame(2, $result['imported']);
        $this->assertSame(1, $result['credits']);
        $this->assertSame(1, $result['debits']);

        $this->assertDatabaseHas('tochka_transactions', [
            'transaction_id' => 'tx-in-1',
            'direction' => TochkaTransaction::DIRECTION_CREDIT,
            'counterparty_name' => 'Иван Иванов',
        ]);
        $this->assertDatabaseHas('tochka_transactions', [
            'transaction_id' => 'tx-out-1',
            'direction' => TochkaTransaction::DIRECTION_DEBIT,
            'counterparty_name' => 'ООО Поставщик',
        ]);
    }
}
