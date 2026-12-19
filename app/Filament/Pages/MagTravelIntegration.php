<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use App\Services\MagTravel\MagTravelClient;
use App\Services\MagTravel\MagTravelException;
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

class MagTravelIntegration extends Page
{
    #[Locked]
    public ?int $settingId = null;

    public bool $hasSecret = false;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string|UnitEnum|null $navigationGroup = 'Интеграции';

    protected static ?string $navigationLabel = 'Mag.Travel';

    protected static ?string $title = 'Интеграция Mag.Travel';

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'mag-travel';

    public function mount(): void
    {
        $setting = SiteSetting::current();
        $this->settingId = $setting->getKey();
        $this->hasSecret = filled($setting->mag_client_secret) || filled(config('services.mag_travel.client_secret'));
        $this->form->fill([
            'mag_oauth_name' => $setting->mag_oauth_name ?: config('services.mag_travel.oauth_name'),
            'mag_client_secret' => null,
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
                ->description('OAuth Mag.Travel: name и clientSecret. Токен получается автоматически и кэшируется до истечения срока.')
                ->components([
                    TextInput::make('mag_oauth_name')
                        ->label('OAuth name')
                        ->required()
                        ->maxLength(120)
                        ->helperText('Уникальное имя пользователя OAuth из Mag.Travel.'),
                    TextInput::make('mag_client_secret')
                        ->label('clientSecret')
                        ->password()
                        ->revealable()
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->helperText($this->hasSecret
                            ? 'Секрет сохранён. Оставьте поле пустым, чтобы не менять его.'
                            : 'SecretKey, полученный при регистрации API.')
                        ->columnSpanFull(),
                ])
                ->columns(2),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $setting = SiteSetting::query()->findOrFail($this->settingId);

        $payload = [
            'mag_oauth_name' => $data['mag_oauth_name'] ?? null,
        ];

        if (filled($data['mag_client_secret'] ?? null)) {
            $payload['mag_client_secret'] = $data['mag_client_secret'];
            $payload['mag_access_token'] = null;
            $payload['mag_token_expires_at'] = null;
            $this->hasSecret = true;
        }

        $setting->update($payload);
        $this->form->fill([
            'mag_oauth_name' => $setting->mag_oauth_name,
            'mag_client_secret' => null,
        ]);

        Notification::make()->title('Сохранено')->success()->send();
    }

    public function testConnection(): void
    {
        try {
            $client = app(MagTravelClient::class);
            $token = $client->requestToken(force: true);
            $check = $client->checkToken();

            Notification::make()
                ->title($check['valid'] ? 'Mag.Travel подключён' : 'Токен получен, но CheckToken вернул false')
                ->body(sprintf(
                    'Тип: %s. Живёт ~%s сек.%s',
                    $token['token_type'],
                    number_format((int) $token['expires_in'], 0, ',', ' '),
                    $check['expires_at'] ? ' Кэш до '.$check['expires_at'].'.' : '',
                ))
                ->color($check['valid'] ? 'success' : 'warning')
                ->send();
        } catch (MagTravelException $exception) {
            Notification::make()->title('Нет связи')->body($exception->getMessage())->danger()->send();
        }
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Что нужно для подключения')
                ->description('По документации Mag.Travel API')
                ->components([
                    UnorderedList::make([
                        Text::make('Доступ в Mag.Travel и выданные OAuth name + clientSecret.')->size(TextSize::Small)->color('gray'),
                        Text::make('Токен запрашивается POST /tourclient/token (grant_type=mag_oauth_grant).')->size(TextSize::Small)->color('gray'),
                        Text::make('Дальше запросы идут с Authorization: Bearer <token>.')->size(TextSize::Small)->color('gray'),
                        Text::make('Проверка: GET /api/OAuth/CheckToken.')->size(TextSize::Small)->color('gray'),
                    ])->columns(1),
                    Html::make(new HtmlString(
                        '<ol class="list-decimal space-y-2 pl-5 text-sm text-gray-600 dark:text-gray-300">'
                        .'<li>Получите у Mag.Travel <strong>name</strong> и <strong>clientSecret</strong>.</li>'
                        .'<li>Вставьте их в форму ниже и нажмите «Сохранить».</li>'
                        .'<li>«Проверить подключение» получит новый токен и вызовет CheckToken.</li>'
                        .'<li>Документация: <a class="text-primary-600 underline" href="https://2015.mag.travel/tourclient/dev/help" target="_blank" rel="noopener">2015.mag.travel/tourclient/dev/help</a>.</li>'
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
                    ]),
                ]),
        ]);
    }
}
