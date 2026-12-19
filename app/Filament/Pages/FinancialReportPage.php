<?php

namespace App\Filament\Pages;

use App\Services\Finance\FinancialReport;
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

class FinancialReportPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Отчёты';

    protected static ?string $navigationLabel = 'Финансовый отчёт';

    protected static ?string $title = 'Финансовый отчёт';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'financial-report';

    public int $year;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(): void
    {
        $years = app(FinancialReport::class)->availableYears();
        $this->year = $years[0] ?? (int) now()->year;
        $this->form->fill(['year' => $this->year]);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        $years = app(FinancialReport::class)->availableYears();

        return $schema->components([
            Section::make('Период')
                ->description('Данные из платежей Банка Точка. Сначала загрузите выписку в разделе «Платежи Точка».')
                ->schema([
                    Select::make('year')
                        ->label('Год отчёта')
                        ->options(array_combine($years, $years))
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (int|string|null $state): void {
                            $this->year = (int) $state;
                        }),
                ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form'),
            Section::make()
                ->schema(fn (): array => $this->summaryStats())
                ->columns([
                    'default' => 1,
                    'sm' => 2,
                    'xl' => 4,
                ])
                ->contained(false)
                ->gridContainer(),
            View::make('filament.pages.partials.financial-report-tables')
                ->viewData(fn (): array => [
                    'report' => app(FinancialReport::class)->build($this->year),
                ]),
        ]);
    }

    /**
     * @return list<Stat>
     */
    private function summaryStats(): array
    {
        $summary = app(FinancialReport::class)->build($this->year)['summary'];
        $money = static fn (float $value): string => number_format($value, 2, ',', ' ').' ₽';

        return [
            Stat::make('Приходы '.$this->year, $money($summary['income']))
                ->description($summary['income_count'].' операций')
                ->color('success'),
            Stat::make('Расходы '.$this->year, $money($summary['expense']))
                ->description($summary['expense_count'].' операций')
                ->color('danger'),
            Stat::make('Итог '.$this->year, $money($summary['balance']))
                ->description('приходы − расходы')
                ->color($summary['balance'] >= 0 ? 'success' : 'danger'),
            Stat::make('Всего операций', (string) ($summary['income_count'] + $summary['expense_count']))
                ->description('за выбранный год')
                ->color('gray'),
        ];
    }
}
