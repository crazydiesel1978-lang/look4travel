<?php

namespace Tests\Feature;

use App\Models\PaymentType;
use App\Models\TochkaTransaction;
use App\Models\User;
use App\Services\Finance\PaymentTypeClassifier;
use App\Services\Tochka\TochkaStatementSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentTypeClassifierTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_admin_payment_types_page_is_available(): void
    {
        $this->actingAs(User::query()->first());

        $this->get('/admin/payment-types')
            ->assertOk()
            ->assertSee('Типы платежей')
            ->assertSee('Ключевые фразы')
            ->assertSee('Применить фразы к платежам');
    }

    public function test_keywords_text_converts_to_phrases(): void
    {
        $phrases = \App\Filament\Resources\PaymentTypeResource::textToKeywords(
            "Комиссия\n  комиссия за осуществление переводов  \n\nплата за обслуживание",
        );

        $this->assertSame([
            'комиссия',
            'комиссия за осуществление переводов',
            'плата за обслуживание',
        ], $phrases);
    }

    public function test_tochka_transactions_can_be_filtered_without_payment_type(): void
    {
        $this->actingAs(User::query()->first());

        $type = PaymentType::query()->where('name', 'Комиссия банка')->firstOrFail();

        $withoutType = TochkaTransaction::query()->create([
            'transaction_id' => 'tx-no-type',
            'direction' => TochkaTransaction::DIRECTION_DEBIT,
            'amount' => 10,
            'currency' => 'RUB',
            'document_date' => '2026-11-20',
            'description' => 'Без типа',
        ]);

        $withType = TochkaTransaction::query()->create([
            'transaction_id' => 'tx-with-type',
            'direction' => TochkaTransaction::DIRECTION_DEBIT,
            'amount' => 20,
            'currency' => 'RUB',
            'document_date' => '2026-11-20',
            'description' => 'С типом',
            'payment_type_id' => $type->id,
        ]);

        \Livewire\Livewire::test(\App\Filament\Resources\TochkaTransactionResource\Pages\ManageTochkaTransactions::class)
            ->assertCanSeeTableRecords([$withoutType, $withType])
            ->filterTable('payment_type_id', '__empty')
            ->assertCanSeeTableRecords([$withoutType])
            ->assertCanNotSeeTableRecords([$withType]);
    }

    public function test_keywords_match_basis_and_prefer_longer_phrase(): void
    {
        $commission = PaymentType::query()->where('name', 'Комиссия банка')->firstOrFail();
        $ads = PaymentType::query()->where('name', 'Реклама')->firstOrFail();
        $classifier = app(PaymentTypeClassifier::class);

        $this->assertSame(
            $commission->id,
            $classifier->resolveTypeIdByKeywords('Списана комиссия за перевод №15'),
        );
        $this->assertSame(
            $commission->id,
            $classifier->resolveTypeIdByKeywords('Комиссия за осуществление переводов денежных средств через сервис «Система быстрых платежей»'),
        );
        $this->assertSame(
            $ads->id,
            $classifier->resolveTypeIdByKeywords('Оплата рекламы в Яндекс Директ'),
        );
        $this->assertNull($classifier->resolveTypeIdByKeywords('Непонятный платёж без маркеров'));
    }

    public function test_classify_untyped_applies_keywords(): void
    {
        $commission = PaymentType::query()->where('name', 'Комиссия банка')->firstOrFail();

        $tx = TochkaTransaction::query()->create([
            'transaction_id' => 'tx-classify-untyped',
            'direction' => TochkaTransaction::DIRECTION_DEBIT,
            'amount' => 12,
            'currency' => 'RUB',
            'document_date' => '2026-11-22',
            'description' => 'Комиссия за осуществление переводов денежных средств....',
        ]);

        $updated = app(PaymentTypeClassifier::class)->classifyUntyped();

        $this->assertGreaterThanOrEqual(1, $updated);
        $this->assertSame($commission->id, $tx->fresh()->payment_type_id);
    }

    public function test_keywords_fill_only_empty_type_on_sync(): void
    {
        $commission = PaymentType::query()->where('name', 'Комиссия банка')->firstOrFail();
        $ads = PaymentType::query()->where('name', 'Реклама')->firstOrFail();

        \App\Models\SiteSetting::current()->update([
            'tochka_jwt' => 'test-jwt',
            'tochka_account_id' => '40702810900000000001/044525104',
        ]);

        Http::fake([
            'https://enter.tochka.com/uapi/open-banking/v1.0/statements' => Http::response([
                'Data' => ['Statement' => ['statementId' => 'st-kw', 'accountId' => '40702810900000000001/044525104']],
            ], 200),
            'https://enter.tochka.com/uapi/open-banking/v1.0/accounts/*/statements/*' => Http::response([
                'Data' => [
                    'Statement' => [[
                        'status' => 'Ready',
                        'Transaction' => [[
                            'transactionId' => 'tx-keyword-new',
                            'creditDebitIndicator' => 'Debit',
                            'status' => 'Booked',
                            'documentProcessDate' => '2026-11-21',
                            'description' => 'Банковская комиссия по операции',
                            'Amount' => ['amount' => 15, 'currency' => 'RUB'],
                            'CreditorParty' => ['name' => 'Банк', 'inn' => '1'],
                        ], [
                            'transactionId' => 'tx-keyword-keep',
                            'creditDebitIndicator' => 'Debit',
                            'status' => 'Booked',
                            'documentProcessDate' => '2026-11-21',
                            'description' => 'Ещё одна комиссия банка',
                            'Amount' => ['amount' => 25, 'currency' => 'RUB'],
                            'CreditorParty' => ['name' => 'Банк', 'inn' => '1'],
                        ]],
                    ]],
                ],
            ], 200),
        ]);

        TochkaTransaction::query()->create([
            'transaction_id' => 'tx-keyword-keep',
            'direction' => TochkaTransaction::DIRECTION_DEBIT,
            'amount' => 25,
            'currency' => 'RUB',
            'document_date' => '2026-11-21',
            'description' => 'Ещё одна комиссия банка',
            'payment_type_id' => $ads->id,
        ]);

        app(TochkaStatementSync::class)->sync();

        $this->assertDatabaseHas('tochka_transactions', [
            'transaction_id' => 'tx-keyword-new',
            'payment_type_id' => $commission->id,
        ]);
        $this->assertDatabaseHas('tochka_transactions', [
            'transaction_id' => 'tx-keyword-keep',
            'payment_type_id' => $ads->id,
        ]);
    }

    public function test_assigning_type_remembers_basis_and_applies_on_sync(): void
    {
        $type = PaymentType::query()->where('name', 'Комиссия банка')->firstOrFail();
        $classifier = app(PaymentTypeClassifier::class);

        $first = TochkaTransaction::query()->create([
            'transaction_id' => 'tx-1',
            'direction' => TochkaTransaction::DIRECTION_DEBIT,
            'amount' => 100,
            'currency' => 'RUB',
            'document_date' => '2026-11-20',
            'description' => 'Комиссия за перевод в пользу юрлиц',
        ]);

        $classifier->assign($first, $type->id);

        $this->assertSame($type->id, $first->fresh()->payment_type_id);
        $this->assertDatabaseHas('payment_type_memories', [
            'payment_type_id' => $type->id,
        ]);

        \App\Models\SiteSetting::current()->update([
            'tochka_jwt' => 'test-jwt',
            'tochka_account_id' => '40702810900000000001/044525104',
        ]);

        Http::fake([
            'https://enter.tochka.com/uapi/open-banking/v1.0/statements' => Http::response([
                'Data' => ['Statement' => ['statementId' => 'st-2', 'accountId' => '40702810900000000001/044525104']],
            ], 200),
            'https://enter.tochka.com/uapi/open-banking/v1.0/accounts/*/statements/*' => Http::response([
                'Data' => [
                    'Statement' => [[
                        'status' => 'Ready',
                        'Transaction' => [[
                            'transactionId' => 'tx-new',
                            'creditDebitIndicator' => 'Debit',
                            'status' => 'Booked',
                            'documentProcessDate' => '2026-11-21',
                            'description' => 'Комиссия за перевод в пользу юрлиц',
                            'Amount' => ['amount' => 50, 'currency' => 'RUB'],
                            'CreditorParty' => ['name' => 'Банк', 'inn' => '1'],
                        ]],
                    ]],
                ],
            ], 200),
        ]);

        app(TochkaStatementSync::class)->sync();

        $this->assertDatabaseHas('tochka_transactions', [
            'transaction_id' => 'tx-new',
            'payment_type_id' => $type->id,
        ]);
    }
}
