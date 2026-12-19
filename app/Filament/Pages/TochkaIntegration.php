<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use App\Services\Tochka\TochkaClient;
use App\Services\Tochka\TochkaException;
use App\Services\Tochka\TochkaStatementSync;
use Illuminate\Support\Facades\Log;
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

class TochkaIntegration extends Page
{
    #[Locked]
    public ?int $settingId = null;

    public bool $hasJwt = false;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static string|UnitEnum|null $navigationGroup = 'Интеграции';

    protected static ?string $navigationLabel = 'Банк Точка';

    protected static ?string $title = 'Интеграция с банком Точка';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'tochka';

    public function mount(): void
    {
        $setting = SiteSetting::current();
        $this->settingId = $setting->getKey();
        $this->hasJwt = filled($setting->tochka_jwt) || filled(config('services.tochka.jwt'));
        $this->form->fill([
            'tochka_jwt' => null,
            'tochka_client_id' => $setting->tochka_client_id,
            'tochka_account_id' => $setting->tochka_account_id,
            'tochka_merchant_id' => $setting->tochka_merchant_id,
            'tochka_customer_code' => $setting->tochka_customer_code,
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
                ->description('JWT хранится в админке и не показывается на сайте. При перевыпуске ключа обновите и JWT, и client_id.')
                ->components([
                    TextInput::make('tochka_jwt')
                        ->label('JWT-токен')
                        ->password()
                        ->revealable()
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->helperText($this->hasJwt
                            ? 'Токен сохранён. Оставьте поле пустым, чтобы не менять его.'
                            : 'Вставьте JWT из интернет-банка Точки.')
                        ->columnSpanFull(),
                    TextInput::make('tochka_client_id')
                        ->label('client_id')
                        ->maxLength(120)
                        ->helperText('Нужен для вебхуков. Показывается рядом с JWT в интернет-банке.'),
                    TextInput::make('tochka_account_id')
                        ->label('accountId счёта')
                        ->maxLength(40)
                        ->helperText('Формат: номер счёта/БИК, например 40702810…/044525104. Можно оставить пустым — возьмём первый Enabled-счёт.')
                        ->columnSpanFull(),
                    TextInput::make('tochka_merchant_id')
                        ->label('merchantId СБП')
                        ->maxLength(32)
                        ->helperText('Идентификатор ТСП из раздела «QR-платежи» в интернет-банке. Нужен для динамических QR сертификатов.'),
                    TextInput::make('tochka_customer_code')
                        ->label('customerCode')
                        ->maxLength(64)
                        ->helperText('Код клиента в Точке (опционально, для справки).'),
                ])
                ->columns(2),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $setting = SiteSetting::query()->findOrFail($this->settingId);

        $payload = [
            'tochka_client_id' => $data['tochka_client_id'] ?? null,
            'tochka_account_id' => $data['tochka_account_id'] ?? null,
            'tochka_merchant_id' => $data['tochka_merchant_id'] ?? null,
            'tochka_customer_code' => $data['tochka_customer_code'] ?? null,
        ];

        if (filled($data['tochka_jwt'] ?? null)) {
            $payload['tochka_jwt'] = $data['tochka_jwt'];
            $this->hasJwt = true;
        }

        $setting->update($payload);
        $this->form->fill([
            'tochka_jwt' => null,
            'tochka_client_id' => $setting->tochka_client_id,
            'tochka_account_id' => $setting->tochka_account_id,
            'tochka_merchant_id' => $setting->tochka_merchant_id,
            'tochka_customer_code' => $setting->tochka_customer_code,
        ]);

        Notification::make()->title('Сохранено')->success()->send();
    }

    public function registerSbpWebhook(): void
    {
        try {
            $url = url('/tochka/webhook');
            app(TochkaClient::class)->upsertWebhook($url, [
                'incomingSbpPayment',
            ]);

            Notification::make()
                ->title('Вебхук СБП подключён')
                ->body('URL: '.$url.' · событие incomingSbpPayment. JWT нужен с ManageWebhookData + EditSBPData/ReadSBPData.')
                ->success()
                ->send();
        } catch (TochkaException $exception) {
            Log::warning('tochka.webhook.register_failed', ['message' => $exception->getMessage()]);
            Notification::make()->title('Не удалось создать вебхук')->body($exception->getMessage())->danger()->send();
        }
    }

    public function testConnection(): void
    {
        try {
            $accounts = app(TochkaClient::class)->accounts();
            $count = count($accounts);
            $first = $accounts[0]['accountId'] ?? null;

            Notification::make()
                ->title('Точка подключена')
                ->body($count
                    ? 'Доступно счетов: '.$count.($first ? '. Первый: '.$first : '')
                    : 'Ответ получен, счета не найдены.')
                ->success()
                ->send();
        } catch (TochkaException $exception) {
            Notification::make()->title('Нет связи')->body($exception->getMessage())->danger()->send();
        }
    }

    public function syncStatements(): void
    {
        try {
            $result = app(TochkaStatementSync::class)->sync();

            Notification::make()
                ->title('Выписка загружена')
                ->body(sprintf(
                    'Счёт %s. Операций: %d (приходов %d, расходов %d).',
                    $result['accountId'],
                    $result['imported'],
                    $result['credits'],
                    $result['debits'],
                ))
                ->success()
                ->send();
        } catch (TochkaException $exception) {
            Notification::make()->title('Синхронизация не удалась')->body($exception->getMessage())->danger()->send();
        }
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Что нужно для подключения')
                ->description('Краткий чеклист по документации Точка.API')
                ->components([
                    UnorderedList::make([
                        Text::make('Интернет-банк Точки с доступом к сервису «Интеграции и API».')->size(TextSize::Small)->color('gray'),
                        Text::make('JWT-ключ со сроком жизни и разрешениями ReadAccountsBasic, ReadAccountsDetail, ReadStatements; для СБП — EditSBPData, ReadSBPData; для вебхуков — ManageWebhookData.')->size(TextSize::Small)->color('gray'),
                        Text::make('client_id рядом с JWT — сохраните сразу; при перевыпуске ключа он меняется.')->size(TextSize::Small)->color('gray'),
                        Text::make('accountId расчётного счёта (счёт/БИК) — подставится автоматически после «Проверить подключение», либо укажите вручную.')->size(TextSize::Small)->color('gray'),
                        Text::make('merchantId СБП из «QR-платежи» в интернет-банке — нужен для оплаты сертификатов.')->size(TextSize::Small)->color('gray'),
                        Text::make('HTTPS на порту 443 для вебхука /tochka/webhook.')->size(TextSize::Small)->color('gray'),
                    ])->columns(1),
                    Html::make(new HtmlString(
                        '<ol class="list-decimal space-y-2 pl-5 text-sm text-gray-600 dark:text-gray-300">'
                        .'<li>В интернет-банке: <strong>Сервисы → Интеграции и API → Создать JWT-ключ</strong>.</li>'
                        .'<li>Выдайте разрешения на счета, выписки и СБП, подтвердите SMS, скопируйте JWT и client_id.</li>'
                        .'<li>Вставьте их в форму ниже вместе с <code>merchantId</code>, сохраните и нажмите «Проверить подключение».</li>'
                        .'<li>«Подключить вебхук СБП» зарегистрирует <code>incomingSbpPayment</code> на <code>/tochka/webhook</code>.</li>'
                        .'<li>«Загрузить платежи» запросит выписку за 30 дней. Документация: '
                        .'<a class="text-primary-600 underline" href="https://developers.tochka.com/docs/tochka-api/opisanie-metodov/sbp-sistema-bystryh-platezhej" target="_blank" rel="noopener">СБП</a>, '
                        .'<a class="text-primary-600 underline" href="https://developers.tochka.com/docs/tochka-api/opisanie-metodov/vebhuki" target="_blank" rel="noopener">вебхуки</a>.</li>'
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
                            ->label('Проверить подключение')
                            ->color('gray')
                            ->action('testConnection'),
                        Action::make('registerSbpWebhook')
                            ->label('Подключить вебхук СБП')
                            ->color('gray')
                            ->action('registerSbpWebhook'),
                        Action::make('syncStatements')
                            ->label('Загрузить платежи')
                            ->color('gray')
                            ->action('syncStatements'),
                    ]),
                ]),
        ]);
    }
}
