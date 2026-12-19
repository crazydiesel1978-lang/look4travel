<?php

namespace App\Filament\Pages;

use App\Services\Finance\CompanyMonthlyReport;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget\Stat;
use UnitEnum;

class CompanyProfitReportPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static string|UnitEnum|null $navigationGroup = 'Отчёты';

    protected static ?string $navigationLabel = 'Сводный P&L';

    protected static ?string $title = 'Сводный отчёт: Mag + банк';

    protected static ?int $navigationSort = 0;

    protected static ?string $slug = 'company-profit';

    public string $period;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(): void
    {
        $options = app(CompanyMonthlyReport::class)->monthOptions();
        $this->period = $options[0]['value'] ?? now()->format('Y-m');
        $this->form->fill(['period' => $this->period]);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        $options = collect(app(CompanyMonthlyReport::class)->monthOptions())
            ->mapWithKeys(fn (array $row): array => [$row['value'] => $row['label']])
            ->all();

        return $schema->components([
            Select::make('period')
                ->label('Месяц')
                ->options($options)
                ->required()
                ->live()
                ->afterStateUpdated(function (?string $state): void {
                    if (filled($state)) {
                        $this->period = $state;
                    }
                }),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->dense()
            ->components([
                Form::make([EmbeddedSchema::make('form')])->id('form'),
                Section::make()
                    ->schema(fn (): array => $this->summaryStats())
                    ->columns([
                        'default' => 2,
                        'md' => 4,
                    ])
                    ->contained(false)
                    ->compact()
                    ->dense()
                    ->gridContainer(),
                View::make('filament.pages.partials.company-profit-report')
                    ->viewData(fn (): array => [
                        'report' => $this->report(),
                    ]),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function report(): array
    {
        [$year, $month] = array_map('intval', explode('-', $this->period));

        return app(CompanyMonthlyReport::class)->build($year, $month);
    }

    /**
     * @return list<Stat>
     */
    private function summaryStats(): array
    {
        $report = $this->report();
        $money = static fn (float $value): string => number_format($value, 2, ',', ' ').' ₽';

        return [
            Stat::make('Прибыль компании (Mag факт)', $money((float) $report['company_profit']))
                ->description($report['mag']['orders'].' путёвок за '.$report['label'])
                ->color(((float) $report['company_profit']) >= 0 ? 'success' : 'danger'),
            Stat::make('План Mag', $money((float) $report['mag']['planned_profit']))
                ->description('отклонение: '.$money((float) $report['plan_fact_delta']))
                ->color('gray'),
            Stat::make('Касса банка', $money((float) $report['bank']['net']))
                ->description('приходы − расходы')
                ->color(((float) $report['bank']['net']) >= 0 ? 'success' : 'danger'),
            Stat::make('Обороты Mag', $money((float) $report['mag']['tourist_amount']))
                ->description('к ТО: '.$money((float) $report['mag']['operator_amount']))
                ->color('gray'),
        ];
    }
}
