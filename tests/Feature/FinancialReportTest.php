<?php

namespace Tests\Feature;

use App\Models\TochkaTransaction;
use App\Models\User;
use App\Services\Finance\FinancialReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_admin_financial_report_page_is_available(): void
    {
        $this->actingAs(User::query()->first());

        $this->get('/admin/financial-report')
            ->assertOk()
            ->assertSee('Финансовый отчёт')
            ->assertSee('По месяцам')
            ->assertSee('По кварталам')
            ->assertSee('По годам');
    }

    public function test_financial_report_aggregates_month_quarter_and_year(): void
    {
        TochkaTransaction::query()->create([
            'transaction_id' => 'rep-in-1',
            'direction' => TochkaTransaction::DIRECTION_CREDIT,
            'amount' => 10000,
            'currency' => 'RUB',
            'document_date' => '2026-01-15',
            'description' => 'Приход январь',
        ]);
        TochkaTransaction::query()->create([
            'transaction_id' => 'rep-out-1',
            'direction' => TochkaTransaction::DIRECTION_DEBIT,
            'amount' => 3500,
            'currency' => 'RUB',
            'document_date' => '2026-01-20',
            'description' => 'Расход январь',
        ]);
        TochkaTransaction::query()->create([
            'transaction_id' => 'rep-in-2',
            'direction' => TochkaTransaction::DIRECTION_CREDIT,
            'amount' => 2000,
            'currency' => 'RUB',
            'document_date' => '2026-04-10',
            'description' => 'Приход апрель',
        ]);
        TochkaTransaction::query()->create([
            'transaction_id' => 'rep-in-3',
            'direction' => TochkaTransaction::DIRECTION_CREDIT,
            'amount' => 500,
            'currency' => 'RUB',
            'document_date' => '2025-12-01',
            'description' => 'Приход прошлый год',
        ]);

        $report = app(FinancialReport::class)->build(2026);

        $this->assertSame(12000.0, $report['summary']['income']);
        $this->assertSame(3500.0, $report['summary']['expense']);
        $this->assertSame(8500.0, $report['summary']['balance']);

        $january = collect($report['months'])->firstWhere('key', '2026-01');
        $this->assertSame(10000.0, $january['income']);
        $this->assertSame(3500.0, $january['expense']);
        $this->assertSame(6500.0, $january['balance']);

        $q1 = collect($report['quarters'])->firstWhere('key', '2026-Q1');
        $q2 = collect($report['quarters'])->firstWhere('key', '2026-Q2');
        $this->assertSame(10000.0, $q1['income']);
        $this->assertSame(2000.0, $q2['income']);

        $year2026 = collect($report['years'])->firstWhere('key', '2026');
        $year2025 = collect($report['years'])->firstWhere('key', '2025');
        $this->assertSame(12000.0, $year2026['income']);
        $this->assertSame(500.0, $year2025['income']);
    }
}
