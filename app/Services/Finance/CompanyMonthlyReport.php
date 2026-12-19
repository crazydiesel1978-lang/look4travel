<?php

namespace App\Services\Finance;

use App\Models\MagTravelOrder;
use App\Models\PaymentType;
use App\Models\TochkaTransaction;
use Illuminate\Support\Carbon;

class CompanyMonthlyReport
{
    /**
     * @return array{
     *     year: int,
     *     month: int,
     *     label: string,
     *     from: string,
     *     to: string,
     *     mag: array{orders: int, tourist_amount: float, operator_amount: float, planned_profit: float, fact_profit: float},
     *     bank: array{income: float, expense: float, net: float, income_count: int, expense_count: int},
     *     bank_expenses_by_type: list<array{payment_type_id: int|null, type: string, count: int, amount: float, share: float, payments: list<array{date: string|null, amount: float, description: string|null, counterparty: string|null}>}>,
     *     company_profit: float,
     *     plan_fact_delta: float,
     *     managers: list<array{manager: string, orders: int, tourist_amount: float, operator_amount: float, planned_profit: float, fact_profit: float}>
     * }
     */
    public function build(int $year, int $month): array
    {
        $from = Carbon::create($year, $month, 1)->startOfDay();
        $to = $from->copy()->endOfMonth();

        $magRows = MagTravelOrder::query()
            ->whereDate('check_in_on', '>=', $from->toDateString())
            ->whereDate('check_in_on', '<=', $to->toDateString())
            ->get([
                'manager_name',
                'tourist_amount',
                'operator_amount',
                'planned_profit',
                'fact_profit',
            ]);

        $managers = [];
        foreach ($magRows as $row) {
            $manager = filled($row->manager_name) ? (string) $row->manager_name : 'Без менеджера';
            if (! isset($managers[$manager])) {
                $managers[$manager] = [
                    'manager' => $manager,
                    'orders' => 0,
                    'tourist_amount' => 0.0,
                    'operator_amount' => 0.0,
                    'planned_profit' => 0.0,
                    'fact_profit' => 0.0,
                ];
            }

            $managers[$manager]['orders']++;
            $managers[$manager]['tourist_amount'] += (float) $row->tourist_amount;
            $managers[$manager]['operator_amount'] += (float) $row->operator_amount;
            $managers[$manager]['planned_profit'] += (float) $row->planned_profit;
            $managers[$manager]['fact_profit'] += (float) $row->fact_profit;
        }

        $managerRows = collect($managers)
            ->map(function (array $row): array {
                $row['tourist_amount'] = round($row['tourist_amount'], 2);
                $row['operator_amount'] = round($row['operator_amount'], 2);
                $row['planned_profit'] = round($row['planned_profit'], 2);
                $row['fact_profit'] = round($row['fact_profit'], 2);

                return $row;
            })
            ->sortByDesc('fact_profit')
            ->values()
            ->all();

        $mag = [
            'orders' => $magRows->count(),
            'tourist_amount' => round((float) $magRows->sum('tourist_amount'), 2),
            'operator_amount' => round((float) $magRows->sum('operator_amount'), 2),
            'planned_profit' => round((float) $magRows->sum('planned_profit'), 2),
            'fact_profit' => round((float) $magRows->sum('fact_profit'), 2),
        ];

        $bankCredits = TochkaTransaction::query()
            ->where('direction', TochkaTransaction::DIRECTION_CREDIT)
            ->whereDate('document_date', '>=', $from->toDateString())
            ->whereDate('document_date', '<=', $to->toDateString());
        $bankDebits = TochkaTransaction::query()
            ->where('direction', TochkaTransaction::DIRECTION_DEBIT)
            ->whereDate('document_date', '>=', $from->toDateString())
            ->whereDate('document_date', '<=', $to->toDateString());

        $income = round((float) (clone $bankCredits)->sum('amount'), 2);
        $expense = round((float) (clone $bankDebits)->sum('amount'), 2);
        $bank = [
            'income' => $income,
            'expense' => $expense,
            'net' => round($income - $expense, 2),
            'income_count' => (clone $bankCredits)->count(),
            'expense_count' => (clone $bankDebits)->count(),
        ];

        $typeNames = PaymentType::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->pluck('name', 'id');

        $expenseRows = (clone $bankDebits)
            ->orderByDesc('document_date')
            ->orderByDesc('id')
            ->get([
                'payment_type_id',
                'amount',
                'document_date',
                'description',
                'counterparty_name',
            ])
            ->groupBy(fn (TochkaTransaction $tx): string => $tx->payment_type_id === null ? 'none' : (string) $tx->payment_type_id)
            ->map(function ($rows, string $key) use ($typeNames, $expense): array {
                $typeId = $key === 'none' ? null : (int) $key;
                $amount = round((float) $rows->sum('amount'), 2);

                return [
                    'payment_type_id' => $typeId,
                    'type' => $typeId === null
                        ? 'Без типа платежа'
                        : (string) ($typeNames[$typeId] ?? 'Удалённый тип'),
                    'count' => $rows->count(),
                    'amount' => $amount,
                    'share' => $expense > 0 ? round($amount / $expense * 100, 1) : 0.0,
                    'payments' => $rows
                        ->map(fn (TochkaTransaction $tx): array => [
                            'date' => $tx->document_date?->format('d.m.Y'),
                            'amount' => round((float) $tx->amount, 2),
                            'description' => filled($tx->description) ? (string) $tx->description : null,
                            'counterparty' => filled($tx->counterparty_name) ? (string) $tx->counterparty_name : null,
                        ])
                        ->values()
                        ->all(),
                ];
            })
            ->sortByDesc('amount')
            ->values()
            ->all();

        return [
            'year' => $year,
            'month' => $month,
            'label' => $from->locale('ru')->translatedFormat('F Y'),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'mag' => $mag,
            'bank' => $bank,
            'bank_expenses_by_type' => $expenseRows,
            // Операционная прибыль компании = факт Mag за месяц (по менеджерам).
            'company_profit' => $mag['fact_profit'],
            'plan_fact_delta' => round($mag['fact_profit'] - $mag['planned_profit'], 2),
            'managers' => $managerRows,
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function monthOptions(): array
    {
        $months = [];

        $dates = MagTravelOrder::query()
            ->whereNotNull('check_in_on')
            ->pluck('check_in_on')
            ->merge(
                TochkaTransaction::query()
                    ->whereNotNull('document_date')
                    ->pluck('document_date')
            );

        foreach ($dates as $date) {
            $carbon = Carbon::parse($date);
            $key = $carbon->format('Y-m');
            $months[$key] = [
                'value' => $key,
                'label' => $carbon->locale('ru')->translatedFormat('F Y'),
            ];
        }

        if ($months === []) {
            $now = now();
            $key = $now->format('Y-m');
            $months[$key] = [
                'value' => $key,
                'label' => $now->locale('ru')->translatedFormat('F Y'),
            ];
        }

        krsort($months);

        return array_values($months);
    }
}
