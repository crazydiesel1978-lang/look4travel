<?php

namespace App\Filament\Pages;

use App\Mail\TestMail;
use App\Models\SiteSetting;
use App\Services\Mail\MailSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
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
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Locked;
use Throwable;
use UnitEnum;

class MailIntegration extends Page
{
    #[Locked]
    public ?int $settingId = null;

    public bool $hasPassword = false;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = 'Интеграции';

    protected static ?string $navigationLabel = 'Почта';

    protected static ?string $title = 'Интеграция с почтой';

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'mail';

    public function mount(): void
    {
        $setting = SiteSetting::current();
        $this->settingId = $setting->getKey();
        $this->hasPassword = filled($setting->mail_password);
        $this->form->fill($this->formState($setting));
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
            Section::make('SMTP')
                ->description('Параметры сервера исходящей почты. Пароль хранится в админке и на сайте не показывается.')
                ->components([
                    TextInput::make('mail_host')
                        ->label('SMTP-хост')
                        ->placeholder('smtp.yandex.ru')
                        ->maxLength(180)
                        ->required(),
                    TextInput::make('mail_port')
                        ->label('Порт')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(65535)
                        ->placeholder('465')
                        ->required(),
                    Select::make('mail_encryption')
                        ->label('Шифрование')
                        ->options([
                            'ssl' => 'SSL (порт 465)',
                            'tls' => 'STARTTLS (порт 587)',
                            'none' => 'Без шифрования',
                        ])
                        ->native(false)
                        ->required(),
                    TextInput::make('mail_username')
                        ->label('Логин')
                        ->maxLength(180)
                        ->autocomplete(false),
                    TextInput::make('mail_password')
                        ->label('Пароль')
                        ->password()
                        ->revealable()
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->helperText($this->hasPassword
                            ? 'Пароль сохранён. Оставьте поле пустым, чтобы не менять его.'
                            : 'Пароль почтового ящика или пароль приложения.')
                        ->columnSpanFull(),
                ])
                ->columns(2),
            Section::make('Отправитель')
                ->description('Письма сайта будут уходить от этого имени и адреса.')
                ->components([
                    TextInput::make('mail_from_address')
                        ->label('Email отправителя')
                        ->email()
                        ->maxLength(180)
                        ->required(),
                    TextInput::make('mail_from_name')
                        ->label('Имя отправителя')
                        ->maxLength(120)
                        ->placeholder('Look4travel'),
                    TextInput::make('mail_test_to')
                        ->label('Email для теста')
                        ->email()
                        ->maxLength(180)
                        ->helperText('Куда отправить тестовое письмо. Если пусто — отправим на адрес отправителя.')
                        ->dehydrated(false)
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
            'mail_host' => $data['mail_host'] ?? null,
            'mail_port' => filled($data['mail_port'] ?? null) ? (int) $data['mail_port'] : null,
            'mail_username' => $data['mail_username'] ?? null,
            'mail_encryption' => ($data['mail_encryption'] ?? null) === 'none'
                ? null
                : ($data['mail_encryption'] ?? null),
            'mail_from_address' => $data['mail_from_address'] ?? null,
            'mail_from_name' => $data['mail_from_name'] ?? null,
        ];

        if (filled($data['mail_password'] ?? null)) {
            $payload['mail_password'] = $data['mail_password'];
            $this->hasPassword = true;
        }

        $setting->update($payload);
        app(MailSettings::class)->apply($setting->fresh());

        $this->form->fill($this->formState($setting->fresh()) + [
            'mail_test_to' => $this->data['mail_test_to'] ?? null,
        ]);

        Notification::make()->title('Сохранено')->success()->send();
    }

    public function sendTestMail(): void
    {
        $setting = SiteSetting::query()->findOrFail($this->settingId);

        if (! app(MailSettings::class)->isConfigured($setting)) {
            Notification::make()
                ->title('Сначала сохраните SMTP')
                ->body('Укажите хост и email отправителя, затем нажмите «Сохранить».')
                ->warning()
                ->send();

            return;
        }

        app(MailSettings::class)->apply($setting);

        $testTo = $this->data['mail_test_to'] ?? null;
        $to = filled($testTo)
            ? (string) $testTo
            : (string) $setting->mail_from_address;

        try {
            $mailable = (new TestMail(
                (string) $setting->mail_host,
                $setting->mail_port,
            ))->to($to);

            if (filled($setting->mail_from_address)) {
                $mailable->from(
                    (string) $setting->mail_from_address,
                    (string) ($setting->mail_from_name ?: 'Look4travel'),
                );
            }

            Mail::send($mailable);

            Notification::make()
                ->title('Тестовое письмо отправлено')
                ->body('Проверьте ящик '.$to)
                ->success()
                ->send();
        } catch (Throwable $exception) {
            Notification::make()
                ->title('Не удалось отправить')
                ->body($exception->getMessage())
                ->danger()
                ->send();
        }
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Что нужно для подключения')
                ->description('Краткий чеклист по SMTP')
                ->components([
                    UnorderedList::make([
                        Text::make('Доступ к почтовому ящику (Yandex, Mail.ru, корпоративная почта и т.п.).')->size(TextSize::Small)->color('gray'),
                        Text::make('SMTP-хост, порт и тип шифрования из справки почтового провайдера.')->size(TextSize::Small)->color('gray'),
                        Text::make('Логин и пароль (для Yandex / Google часто нужен пароль приложения).')->size(TextSize::Small)->color('gray'),
                        Text::make('Адрес отправителя должен совпадать с ящиком или быть разрешённым алиасом.')->size(TextSize::Small)->color('gray'),
                    ])->columns(1),
                    Html::make(new HtmlString(
                        '<ol class="list-decimal space-y-2 pl-5 text-sm text-gray-600 dark:text-gray-300">'
                        .'<li>Укажите SMTP-хост и порт (часто <code>465</code> + SSL или <code>587</code> + STARTTLS).</li>'
                        .'<li>Вставьте логин и пароль ящика, сохраните настройки.</li>'
                        .'<li>Укажите email и имя отправителя — ими будут подписываться письма сайта.</li>'
                        .'<li>Нажмите «Отправить тест», чтобы проверить доставку.</li>'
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
                        Action::make('sendTestMail')
                            ->label('Отправить тест')
                            ->color('gray')
                            ->action('sendTestMail'),
                    ]),
                ]),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formState(SiteSetting $setting): array
    {
        return [
            'mail_host' => $setting->mail_host,
            'mail_port' => $setting->mail_port,
            'mail_username' => $setting->mail_username,
            'mail_password' => null,
            'mail_encryption' => $setting->mail_encryption ?: 'none',
            'mail_from_address' => $setting->mail_from_address,
            'mail_from_name' => $setting->mail_from_name,
            'mail_test_to' => null,
        ];
    }
}
