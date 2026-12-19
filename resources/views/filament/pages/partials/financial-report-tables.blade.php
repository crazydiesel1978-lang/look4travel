@php
    $money = static fn (float $value): string => number_format($value, 2, ',', ' ').' ₽';
    $blocks = [
        [
            'title' => 'По месяцам',
            'rows' => collect($report['months'])
                ->sortByDesc('key')
                ->values()
                ->all(),
        ],
        [
            'title' => 'По кварталам',
            'rows' => collect($report['quarters'])
                ->sortByDesc('key')
                ->values()
                ->all(),
        ],
        [
            'title' => 'По годам',
            'rows' => $report['years'],
        ],
    ];
@endphp

<div class="fi-fo-component-ctn" style="display:grid; gap:1.5rem;">
    @foreach ($blocks as $block)
        <x-filament::section :heading="$block['title']">
            <div style="overflow-x:auto;">
                <table style="width:100%; min-width:720px; border-collapse:collapse; font-size:0.875rem;">
                    <thead>
                        <tr style="text-align:left; color:#6b7280; border-bottom:1px solid #e5e7eb;">
                            <th style="width:28%; padding:0.75rem 0; font-weight:500;">Период</th>
                            <th style="width:18%; padding:0.75rem 0.5rem; font-weight:500; text-align:right;">Приходы</th>
                            <th style="width:18%; padding:0.75rem 0.5rem; font-weight:500; text-align:right;">Расходы</th>
                            <th style="width:18%; padding:0.75rem 0.5rem; font-weight:500; text-align:right;">Итог</th>
                            <th style="width:18%; padding:0.75rem 0; font-weight:500; text-align:right;">Операции</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($block['rows'] as $row)
                            @php
                                $hasData = ($row['income'] + $row['expense']) > 0;
                                $balanceColor = $row['balance'] >= 0 ? '#16a34a' : '#dc2626';
                            @endphp
                            <tr style="border-bottom:1px solid #f3f4f6; {{ $hasData ? '' : 'opacity:0.55;' }}">
                                <td style="padding:0.75rem 0; font-weight:600; color:#111827;">{{ $row['label'] }}</td>
                                <td style="padding:0.75rem 0.5rem; text-align:right; color:#16a34a;">{{ $money($row['income']) }}</td>
                                <td style="padding:0.75rem 0.5rem; text-align:right; color:#dc2626;">{{ $money($row['expense']) }}</td>
                                <td style="padding:0.75rem 0.5rem; text-align:right; font-weight:600; color:{{ $balanceColor }};">{{ $money($row['balance']) }}</td>
                                <td style="padding:0.75rem 0; text-align:right; color:#6b7280;">
                                    {{ $row['income_count'] + $row['expense_count'] }}
                                    <span style="font-size:0.75rem;">({{ $row['income_count'] }} / {{ $row['expense_count'] }})</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="padding:2rem 0; text-align:center; color:#6b7280;">
                                    Нет данных за выбранный период.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @endforeach
</div>
