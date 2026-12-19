@php
    $money = static fn (float $value): string => number_format($value, 2, ',', ' ').' ₽';
    $color = static fn (float $value): string => $value >= 0 ? '#16a34a' : '#dc2626';
@endphp

<style>
    .cpl-report { display: grid; gap: 0.65rem; font-size: 0.8rem; line-height: 1.25; }
    .cpl-report .fi-section { --tw-shadow: none; }
    .cpl-card {
        border: 1px solid #e5e7eb;
        border-radius: 0.5rem;
        background: #fff;
        overflow: hidden;
    }
    .cpl-card__title {
        padding: 0.4rem 0.65rem;
        font-size: 0.75rem;
        font-weight: 700;
        color: #374151;
        background: #f9fafb;
        border-bottom: 1px solid #e5e7eb;
    }
    .cpl-table { width: 100%; border-collapse: collapse; }
    .cpl-table th {
        padding: 0.3rem 0.5rem;
        font-weight: 500;
        color: #6b7280;
        text-align: left;
        border-bottom: 1px solid #e5e7eb;
        white-space: nowrap;
    }
    .cpl-table td {
        padding: 0.28rem 0.5rem;
        border-bottom: 1px solid #f3f4f6;
        vertical-align: top;
    }
    .cpl-table tfoot td {
        border-top: 1px solid #e5e7eb;
        border-bottom: 0;
        font-weight: 700;
        padding-top: 0.35rem;
        padding-bottom: 0.35rem;
    }
    .cpl-table .num { text-align: right; white-space: nowrap; }
    .cpl-row-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        width: 100%;
        border: 0;
        background: transparent;
        padding: 0;
        margin: 0;
        text-align: left;
        cursor: pointer;
        font: inherit;
        font-weight: 600;
        color: #111827;
    }
    .cpl-row-btn:hover { color: #c2410c; }
    .cpl-chevron {
        display: inline-block;
        width: 0.7rem;
        color: #9ca3af;
        transition: transform .15s ease;
        flex: 0 0 auto;
    }
    .cpl-chevron.is-open { transform: rotate(90deg); color: #c2410c; }
    .cpl-details {
        background: #fafafa;
        border-bottom: 1px solid #e5e7eb;
    }
    .cpl-details table { width: 100%; border-collapse: collapse; font-size: 0.74rem; }
    .cpl-details th,
    .cpl-details td {
        padding: 0.22rem 0.5rem;
        border-bottom: 1px solid #f3f4f6;
        vertical-align: top;
    }
    .cpl-details th {
        color: #9ca3af;
        font-weight: 500;
        text-align: left;
        border-bottom-color: #e5e7eb;
    }
    .cpl-muted { color: #6b7280; }
    .cpl-basis { color: #374151; word-break: break-word; }
    .cpl-empty { padding: 0.75rem 0.5rem; text-align: center; color: #6b7280; }
</style>

<div class="cpl-report">
    <div class="cpl-card">
        <div class="cpl-card__title">Банк Точка · {{ $report['label'] }}</div>
        <div style="overflow-x:auto;">
            <table class="cpl-table" style="min-width:420px;">
                <thead>
                    <tr>
                        <th>Показатель</th>
                        <th class="num">Сумма</th>
                        <th class="num">Операций</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="font-weight:600;">Приходы</td>
                        <td class="num" style="color:#16a34a;">{{ $money((float) $report['bank']['income']) }}</td>
                        <td class="num cpl-muted">{{ $report['bank']['income_count'] }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight:600;">Расходы</td>
                        <td class="num" style="color:#dc2626;">{{ $money((float) $report['bank']['expense']) }}</td>
                        <td class="num cpl-muted">{{ $report['bank']['expense_count'] }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td>Итог кассы</td>
                        <td class="num" style="color:{{ $color((float) $report['bank']['net']) }};">
                            {{ $money((float) $report['bank']['net']) }}
                        </td>
                        <td class="num cpl-muted">
                            {{ $report['bank']['income_count'] + $report['bank']['expense_count'] }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="cpl-card" x-data="{ open: null }">
        <div class="cpl-card__title">Расходы банка по типам · клик по строке раскрывает платежи</div>
        <div style="overflow-x:auto;">
            <table class="cpl-table" style="min-width:640px;">
                <thead>
                    <tr>
                        <th>Тип платежа</th>
                        <th class="num">Операций</th>
                        <th class="num">Сумма</th>
                        <th class="num">Доля</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['bank_expenses_by_type'] as $index => $row)
                        <tr>
                            <td>
                                <button
                                    type="button"
                                    class="cpl-row-btn"
                                    @click="open = open === {{ $index }} ? null : {{ $index }}"
                                >
                                    <span class="cpl-chevron" :class="open === {{ $index }} && 'is-open'">▸</span>
                                    <span>{{ $row['type'] }}</span>
                                </button>
                            </td>
                            <td class="num cpl-muted">{{ $row['count'] }}</td>
                            <td class="num" style="color:#dc2626;">{{ $money((float) $row['amount']) }}</td>
                            <td class="num cpl-muted">{{ number_format((float) $row['share'], 1, ',', ' ') }}%</td>
                        </tr>
                        <tr x-show="open === {{ $index }}" x-cloak class="cpl-details">
                            <td colspan="4" style="padding:0;">
                                <table>
                                    <thead>
                                        <tr>
                                            <th style="width:5.5rem;">Дата</th>
                                            <th style="width:7.5rem;" class="num">Сумма</th>
                                            <th style="width:10rem;">Контрагент</th>
                                            <th>Основание платежа</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($row['payments'] as $payment)
                                            <tr>
                                                <td class="cpl-muted">{{ $payment['date'] ?? '—' }}</td>
                                                <td class="num" style="color:#dc2626;">{{ $money((float) $payment['amount']) }}</td>
                                                <td class="cpl-muted">{{ $payment['counterparty'] ?? '—' }}</td>
                                                <td class="cpl-basis">{{ $payment['description'] ?? '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="cpl-empty">Нет расходов банка за выбранный месяц.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($report['bank_expenses_by_type'] !== [])
                    <tfoot>
                        <tr>
                            <td>Итого расходы</td>
                            <td class="num">{{ $report['bank']['expense_count'] }}</td>
                            <td class="num" style="color:#dc2626;">{{ $money((float) $report['bank']['expense']) }}</td>
                            <td class="num cpl-muted">100%</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <div class="cpl-card">
        <div class="cpl-card__title">Mag.Travel по менеджерам</div>
        <div style="overflow-x:auto;">
            <table class="cpl-table" style="min-width:760px;">
                <thead>
                    <tr>
                        <th>Менеджер</th>
                        <th class="num">Путёвок</th>
                        <th class="num">От туристов</th>
                        <th class="num">Оплачено ТО</th>
                        <th class="num">План</th>
                        <th class="num">Факт</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['managers'] as $row)
                        <tr>
                            <td style="font-weight:600;">{{ $row['manager'] }}</td>
                            <td class="num">{{ $row['orders'] }}</td>
                            <td class="num" style="color:#16a34a;">{{ $money((float) $row['tourist_amount']) }}</td>
                            <td class="num" style="color:#dc2626;">{{ $money((float) $row['operator_amount']) }}</td>
                            <td class="num" style="color:{{ $color((float) $row['planned_profit']) }};">
                                {{ $money((float) $row['planned_profit']) }}
                            </td>
                            <td class="num" style="font-weight:700; color:{{ $color((float) $row['fact_profit']) }};">
                                {{ $money((float) $row['fact_profit']) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="cpl-empty">Нет путёвок Mag за выбранный месяц.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($report['managers'] !== [])
                    <tfoot>
                        <tr>
                            <td>Итого Mag</td>
                            <td class="num">{{ $report['mag']['orders'] }}</td>
                            <td class="num" style="color:#16a34a;">{{ $money((float) $report['mag']['tourist_amount']) }}</td>
                            <td class="num" style="color:#dc2626;">{{ $money((float) $report['mag']['operator_amount']) }}</td>
                            <td class="num" style="color:{{ $color((float) $report['mag']['planned_profit']) }};">
                                {{ $money((float) $report['mag']['planned_profit']) }}
                            </td>
                            <td class="num" style="color:{{ $color((float) $report['mag']['fact_profit']) }};">
                                {{ $money((float) $report['mag']['fact_profit']) }}
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
