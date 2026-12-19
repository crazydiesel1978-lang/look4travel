<?php

namespace App\Services\Finance;

use App\Models\TochkaTransaction;
use Illuminate\Support\Carbon;

class FinancialReport
{
    /**
     * @return list<int>
     */
    public function availableYears(): array
    {
        $years = TochkaTransaction::query()
            ->whereNotNull('document_date')
            ->pluck('document_date')
            ->map(fn ($date) => (int) Carbon::parse($date)->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        if ($years === []) {
            return [(int) now()->year];
        }

        return $years;
    }

    /**
     * @return array{
     *     year: int,
     *     summary: array{income: float, expense: float, balance: float, income_count: int, expense_count: int},
     *     months: list<array{key: string, label: string, income: float, expense: float, balance: float, income_count: int, expense_count: int}>,
     *     quarters: list<array{key: string, label: string, income: float, expense: float, balance: float, income_count: int, expense_count: int}>,
     *     years: list<array{key: string, label: string, income: float, expense: float, balance: float, income_count: int, expense_count: int}>
     * }
     */
    public function build(int $year): array
    {
        $transactions = TochkaTransaction::query()
            ->whereNotNull('document_date')
            ->get(['direction', 'amount', 'document_date']);

        $months = [];
        for ($month = 1; $month <= 12; $month++) {
            $key = sprintf('%04d-%02d', $year, $month);
            $months[] = $this->emptyRow($key, $this->monthLabel($year, $month));
        }
        $monthsByKey = collect($months)->keyBy('key');

        $quarters = [];
        for ($quarter = 1; $quarter <= 4; $quarter++) {
            $key = sprintf('%04d-Q%d', $year, $quarter);
            $quarters[] = $this->emptyRow($key, $this->quarterLabel($year, $quarter));
        }
        $quartersByKey = collect($quarters)->keyBy('key');

        $yearsByKey = collect();

        foreach ($transactions as $transaction) {
            $date = Carbon::parse($transaction->document_date);
            $income = $transaction->direction === TochkaTransaction::DIRECTION_CREDIT
                ? (float) $transaction->amount
                : 0.0;
            $expense = $transaction->direction === TochkaTransaction::DIRECTION_DEBIT
                ? (float) $transaction->amount
                : 0.0;
            $incomeCount = $income > 0 ? 1 : 0;
            $expenseCount = $expense > 0 ? 1 : 0;

            $yearKey = (string) $date->year;
            $yearsByKey[$yearKey] = $this->addToRow(
                $yearsByKey->get($yearKey, $this->emptyRow($yearKey, $yearKey.' год')),
                $income,
                $expense,
                $incomeCount,
                $expenseCount,
            );

            if ($date->year !== $year) {
                continue;
            }

            $monthKey = $date->format('Y-m');
            $monthsByKey[$monthKey] = $this->addToRow(
                $monthsByKey->get($monthKey, $this->emptyRow($monthKey, $this->monthLabel($date->year, $date->month))),
                $income,
                $expense,
                $incomeCount,
                $expenseCount,
            );

            $quarterKey = sprintf('%04d-Q%d', $date->year, $date->quarter);
            $quartersByKey[$quarterKey] = $this->addToRow(
                $quartersByKey->get($quarterKey, $this->emptyRow($quarterKey, $this->quarterLabel($date->year, $date->quarter))),
                $income,
                $expense,
                $incomeCount,
                $expenseCount,
            );
        }

        $monthRows = $monthsByKey->values()->map(fn (array $row) => $this->finalizeRow($row))->all();
        $quarterRows = $quartersByKey->values()->map(fn (array $row) => $this->finalizeRow($row))->all();
        $yearRows = $yearsByKey
            ->sortKeysDesc()
            ->values()
            ->map(fn (array $row) => $this->finalizeRow($row))
            ->all();

        return [
            'year' => $year,
            'summary' => $this->sumRows($monthRows),
            'months' => $monthRows,
            'quarters' => $quarterRows,
            'years' => $yearRows,
        ];
    }

    /**
     * @param  array{key: string, label: string, income: float, expense: float, balance: float, income_count: int, expense_count: int}  $row
     * @return array{key: string, label: string, income: float, expense: float, balance: float, income_count: int, expense_count: int}
     */
    private function addToRow(array $row, float $income, float $expense, int $incomeCount, int $expenseCount): array
    {
        $row['income'] += $income;
        $row['expense'] += $expense;
        $row['income_count'] += $incomeCount;
        $row['expense_count'] += $expenseCount;

        return $row;
    }

    /**
     * @param  array{key: string, label: string, income: float, expense: float, balance: float, income_count: int, expense_count: int}  $row
     * @return array{key: string, label: string, income: float, expense: float, balance: float, income_count: int, expense_count: int}
     */
    private function finalizeRow(array $row): array
    {
        $row['income'] = round($row['income'], 2);
        $row['expense'] = round($row['expense'], 2);
        $row['balance'] = round($row['income'] - $row['expense'], 2);

        return $row;
    }

    /**
     * @param  list<array{income: float, expense: float, balance: float, income_count: int, expense_count: int}>  $rows
     * @return array{income: float, expense: float, balance: float, income_count: int, expense_count: int}
     */
    private function sumRows(array $rows): array
    {
        $income = 0.0;
        $expense = 0.0;
        $incomeCount = 0;
        $expenseCount = 0;

        foreach ($rows as $row) {
            $income += $row['income'];
            $expense += $row['expense'];
            $incomeCount += $row['income_count'];
            $expenseCount += $row['expense_count'];
        }

        return [
            'income' => round($income, 2),
            'expense' => round($expense, 2),
            'balance' => round($income - $expense, 2),
            'income_count' => $incomeCount,
            'expense_count' => $expenseCount,
        ];
    }

    /**
     * @return array{key: string, label: string, income: float, expense: float, balance: float, income_count: int, expense_count: int}
     */
    private function emptyRow(string $key, string $label): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'income' => 0.0,
            'expense' => 0.0,
            'balance' => 0.0,
            'income_count' => 0,
            'expense_count' => 0,
        ];
    }

    private function monthLabel(int $year, int $month): string
    {
        return Carbon::create($year, $month, 1)->locale('ru')->translatedFormat('F Y');
    }

    private function quarterLabel(int $year, int $quarter): string
    {
        return $quarter.' квартал '.$year;
    }
}
