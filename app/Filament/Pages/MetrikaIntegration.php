<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use App\Services\Metrika\LivePickersEstimator;
use App\Services\Metrika\MetrikaClient;
use App\Services\Metrika\MetrikaException;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\UnorderedList;
use Filament\Schemas\Schema;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Locked;
use UnitEnum;

class MetrikaIntegration extends Page
{
    #[Locked]
    public ?int $settingId = null;

    public bool $hasToken = false;

    public ?string $statusTitle = null;

    public ?string $statusBody = null;

    public string $statusTone = 'gray';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Интеграции';

    protected static ?string $navigationLabel = 'Яндекс.Метрика';

    protected static ?string $title = 'Интеграция Яндекс.Метрики';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'metrika';

    public function mount(): void
    {
        $setting = SiteSetting::current();
        $this->settingId = $setting->getKey();
        $this->hasToken = filled($setting->metrika_oauth_token) || filled(config('services.metrika.oauth_token'));
        $this->form->fill([
            'metrika_counter_id' => $setting->metrika_counter_id ?: config('services.metrika.counter_id'),
            'metrika_oauth_token' => null,
        ]);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema
            ->operation('edit')
            ->model(SiteSetting::query()->find($this->settingId) ?? SiteSetting::current())
            ->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Подключение')
                ->description('Вставьте access_token (не ClientID/secret). Сначала «Сохранить», либо сразу «Проверить и обновить» — оно тоже сохранит форму.')
                ->components([
                    TextInput::make('metrika_counter_id')
                        ->label('ID счётчика')
                        ->required()
                        ->maxLength(32)
                        ->helperText('Сейчас на сайте: 61666258.'),
                    TextInput::make('metrika_oauth_token')
                        ->label('OAuth-токен (access_token)')
                        ->password()
                        ->revealable()
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->helperText($this->hasToken
                            ? 'Токен уже сохранён. Чтобы заменить — вставьте новый и нажмите «Проверить и обновить».'
                            : 'Токен из oauth.yandex.ru (строка вида y0_…). Client secret сюда не подходит.')
                        ->columnSpanFull(),
                ])
                ->columns(2),
        ]);
    }

    public function save(): void
    {
        $this->persistForm();

        $this->statusTitle = 'Сохранено';
        $this->statusBody = $this->hasToken
            ? 'Токен записан. Нажмите «Проверить и обновить», чтобы спросить Метрику.'
            : 'ID счётчика сохранён. OAuth-токен ещё не задан.';
        $this->statusTone = $this->hasToken ? 'success' : 'warning';

        Notification::make()->title($this->statusTitle)->body($this->statusBody)->color($this->statusTone)->send();
    }

    public function testConnection(): void
    {
        $this->persistForm();

        if (! app(MetrikaClient::class)->configured()) {
            $this->statusTitle = 'Нет токена';
            $this->statusBody = 'Вставьте OAuth access_token в поле ниже и нажмите ещё раз «Проверить и обновить».';
            $this->statusTone = 'danger';

            Notification::make()->title($this->statusTitle)->body($this->statusBody)->danger()->send();

            return;
        }

        try {
            $client = app(MetrikaClient::class);
            $result = $client->recentUsers((int) config('services.metrika.window_minutes', 10));
            $live = app(LivePickersEstimator::class)->refresh();

            $this->statusTitle = 'Метрика отвечает';
            $this->statusBody = sprintf(
                'За последние минуты: %s пользователей. На сайте покажем: %s (источник: %s).',
                number_format($result['users'], 0, ',', ' '),
                $live['count'],
                $live['source'],
            );
            $this->statusTone = 'success';

            Notification::make()
                ->title($this->statusTitle)
                ->body($this->statusBody)
                ->success()
                ->persistent()
                ->send();
        } catch (MetrikaException $exception) {
            $this->statusTitle = 'Нет связи';
            $this->statusBody = $exception->getMessage();
            $this->statusTone = 'danger';

            Notification::make()
                ->title($this->statusTitle)
                ->body($this->statusBody)
                ->danger()
                ->persistent()
                ->send();
        }
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Что нужно для подключения')
                ->description('Reporting API Яндекс.Метрики')
                ->components([
                    UnorderedList::make([
                        Text::make('Нужен access_token, не ClientID и не Client secret.')->size(TextSize::Small)->color('gray'),
                        Text::make('Ссылка: oauth.yandex.ru/authorize?response_type=token&client_id=ВАШ_CLIENT_ID')->size(TextSize::Small)->color('gray'),
                        Text::make('После проверки результат появится и во всплывающем уведомлении, и в блоке ниже.')->size(TextSize::Small)->color('gray'),
                    ])->columns(1),
                    Html::make(new HtmlString($this->statusHtml())),
                    Html::make(new HtmlString(
                        '<ol class="list-decimal space-y-2 pl-5 text-sm text-gray-600 dark:text-gray-300">'
                        .'<li>Откройте authorize-ссылку с вашим ClientID и скопируйте <strong>access_token</strong>.</li>'
                        .'<li>Вставьте токен и ID счётчика <strong>61666258</strong>.</li>'
                        .'<li>Нажмите «Проверить и обновить» — токен сохранится и сразу проверится.</li>'
                        .'<li>Если Filament пишет «page expired», используйте запасную форму: '
                        .'<a class="text-primary-600 underline" href="/admin/metrika-setup">/admin/metrika-setup</a>.</li>'
                        .'</ol>'
                    )),
                ]),
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label('Сохранить')
                            ->submit('save'),
                        Action::make('testConnection')
                            ->label('Проверить и обновить')
                            ->color('gray')
                            ->action('testConnection'),
                    ]),
                ]),
        ]);
    }

    private function persistForm(): void
    {
        $data = $this->form->getState();
        $setting = SiteSetting::query()->findOrFail($this->settingId);

        $payload = [
            'metrika_counter_id' => $data['metrika_counter_id'] ?? null,
        ];

        if (filled($data['metrika_oauth_token'] ?? null)) {
            $payload['metrika_oauth_token'] = trim((string) $data['metrika_oauth_token']);
            $this->hasToken = true;
        }

        $setting->update($payload);
        $this->hasToken = filled($setting->fresh()->metrika_oauth_token) || filled(config('services.metrika.oauth_token'));

        $this->form->fill([
            'metrika_counter_id' => $setting->fresh()->metrika_counter_id ?: config('services.metrika.counter_id'),
            'metrika_oauth_token' => null,
        ]);
    }

    private function statusHtml(): string
    {
        if (blank($this->statusTitle)) {
            $tokenState = $this->hasToken
                ? '<span class="text-success-600">токен сохранён</span>'
                : '<span class="text-danger-600">токен ещё не сохранён</span>';

            return '<div class="rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">'
                .'Статус: '.$tokenState.'. После проверки здесь появится ответ Метрики.'
                .'</div>';
        }

        $colors = match ($this->statusTone) {
            'success' => 'border-success-300 bg-success-50 text-success-800 dark:border-success-700 dark:bg-success-950 dark:text-success-200',
            'danger' => 'border-danger-300 bg-danger-50 text-danger-800 dark:border-danger-700 dark:bg-danger-950 dark:text-danger-200',
            'warning' => 'border-warning-300 bg-warning-50 text-warning-800 dark:border-warning-700 dark:bg-warning-950 dark:text-warning-200',
            default => 'border-gray-200 bg-gray-50 text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200',
        };

        return '<div class="rounded-xl border p-4 text-sm '.$colors.'">'
            .'<div class="font-semibold">'.e($this->statusTitle).'</div>'
            .'<div class="mt-1">'.e((string) $this->statusBody).'</div>'
            .'</div>';
    }
}
