<?php

namespace Tests\Feature;

use App\Models\MagTravelOrder;
use App\Models\PaymentType;
use App\Models\TochkaTransaction;
use App\Models\User;
use App\Services\Finance\CompanyMonthlyReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyProfitReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_admin_company_profit_page_is_available(): void
    {
        $this->actingAs(User::query()->first());

        $this->get('/admin/company-profit')
            ->assertOk()
            ->assertSee('Сводный отчёт')
            ->assertSee('по менеджерам')
            ->assertSee('Расходы банка по типам');
    }

    public function test_company_monthly_report_groups_by_manager_and_sums_bank(): void
    {
        MagTravelOrder::query()->create([
            'mag_id' => 1,
            'agreement_code' => 'A1',
            'tourist_name' => 'Иванов',
            'manager_name' => 'Маркова Ю. П.',
            'tourist_amount' => 100000,
            'operator_amount' => 80000,
            'planned_profit' => 20000,
            'fact_profit' => 15000,
            'created_on' => '2026-10-01',
            'check_in_on' => '2026-11-10',
        ]);
        MagTravelOrder::query()->create([
            'mag_id' => 2,
            'agreement_code' => 'A2',
            'tourist_name' => 'Петров',
            'manager_name' => 'Маркова Ю. П.',
            'tourist_amount' => 50000,
            'operator_amount' => 40000,
            'planned_profit' => 10000,
            'fact_profit' => 8000,
            'created_on' => '2026-10-05',
            'check_in_on' => '2026-11-12',
        ]);
        MagTravelOrder::query()->create([
            'mag_id' => 3,
            'agreement_code' => 'A3',
            'tourist_name' => 'Сидоров',
            'manager_name' => 'Марченко О.',
            'tourist_amount' => 70000,
            'operator_amount' => 60000,
            'planned_profit' => 10000,
            'fact_profit' => 5000,
            'created_on' => '2026-10-08',
            'check_in_on' => '2026-11-15',
        ]);

        $commission = PaymentType::query()->where('name', 'Комиссия банка')->firstOrFail();
        $rent = PaymentType::query()->where('name', 'Аренда / офис')->firstOrFail();

        TochkaTransaction::query()->create([
            'transaction_id' => 'c1',
            'direction' => TochkaTransaction::DIRECTION_CREDIT,
            'amount' => 200000,
            'currency' => 'RUB',
            'document_date' => '2026-11-05',
        ]);
        TochkaTransaction::query()->create([
            'transaction_id' => 'd1',
            'direction' => TochkaTransaction::DIRECTION_DEBIT,
            'amount' => 30000,
            'currency' => 'RUB',
            'document_date' => '2026-11-08',
            'description' => 'Комиссия за осуществление переводов денежных средств',
            'counterparty_name' => 'ТОЧКА БАНК',
            'payment_type_id' => $commission->id,
        ]);
        TochkaTransaction::query()->create([
            'transaction_id' => 'd2',
            'direction' => TochkaTransaction::DIRECTION_DEBIT,
            'amount' => 15000,
            'currency' => 'RUB',
            'document_date' => '2026-11-09',
            'payment_type_id' => $rent->id,
        ]);
        TochkaTransaction::query()->create([
            'transaction_id' => 'd3',
            'direction' => TochkaTransaction::DIRECTION_DEBIT,
            'amount' => 5000,
            'currency' => 'RUB',
            'document_date' => '2026-11-10',
        ]);

        $report = app(CompanyMonthlyReport::class)->build(2026, 11);

        $this->assertSame(3, $report['mag']['orders']);
        $this->assertSame(28000.0, $report['mag']['fact_profit']);
        $this->assertSame(200000.0, $report['bank']['income']);
        $this->assertSame(50000.0, $report['bank']['expense']);
        $this->assertSame(150000.0, $report['bank']['net']);
        $this->assertSame(28000.0, $report['company_profit']);
        $this->assertSame(-12000.0, $report['plan_fact_delta']);

        $this->assertSame('Маркова Ю. П.', $report['managers'][0]['manager']);
        $this->assertSame(23000.0, $report['managers'][0]['fact_profit']);
        $this->assertSame('Марченко О.', $report['managers'][1]['manager']);
        $this->assertSame(5000.0, $report['managers'][1]['fact_profit']);

        $this->assertSame('Комиссия банка', $report['bank_expenses_by_type'][0]['type']);
        $this->assertSame(30000.0, $report['bank_expenses_by_type'][0]['amount']);
        $this->assertSame(60.0, $report['bank_expenses_by_type'][0]['share']);
        $this->assertSame('Аренда / офис', $report['bank_expenses_by_type'][1]['type']);
        $this->assertSame(15000.0, $report['bank_expenses_by_type'][1]['amount']);
        $this->assertSame('Без типа платежа', $report['bank_expenses_by_type'][2]['type']);
        $this->assertSame(5000.0, $report['bank_expenses_by_type'][2]['amount']);
        $this->assertCount(1, $report['bank_expenses_by_type'][0]['payments']);
        $this->assertSame(30000.0, $report['bank_expenses_by_type'][0]['payments'][0]['amount']);
        $this->assertSame(
            'Комиссия за осуществление переводов денежных средств',
            $report['bank_expenses_by_type'][0]['payments'][0]['description'],
        );
    }
}
