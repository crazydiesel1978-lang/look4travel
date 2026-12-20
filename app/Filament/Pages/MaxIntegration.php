<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use App\Services\Max\MaxBlogSync;
use App\Services\Max\MaxClient;
use App\Services\Max\MaxException;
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
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use UnitEnum;

class MaxIntegration extends Page
{
    #[Locked]
    public ?int $settingId = null;

    public bool $hasToken = false;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Интеграции';

    protected static ?string $navigationLabel = 'MAX';

    protected static ?string $title = 'Интеграция с MAX';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'max';

    public function mount(): void
    {
        $setting = SiteSetting::current();
        $this->settingId = $setting->getKey();
        $this->hasToken = filled($setting->max_bot_token) || filled(config('services.max.bot_token'));
        $this->form->fill([
            'max_bot_token' => null,
            'max_chat_id' => $setting->max_chat_id,
            'max_webhook_secret' => $setting->max_webhook_secret,
            'max_channel_url' => $setting->max_channel_url,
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
                ->description('Токен хранится в админке и не показывается на сайте. Бот должен быть админом канала с правом читать посты.')
                ->components([
                    TextInput::make('max_bot_token')
                        ->label('Токен бота')
                        ->password()
                        ->revealable()
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->helperText($this->hasToken
                            ? 'Токен сохранён. Оставьте поле пустым, чтобы не менять его.'
                            : 'Чат-боты → настройки → скопировать токен.')
                        ->columnSpanFull(),
                    TextInput::make('max_chat_id')
                        ->label('ID канала (chat_id)')
                        ->maxLength(64)
                        ->helperText('Числовой ID, например -69422758193765. Ссылку вида https://max.ru/... можно вставить сюда: она будет преобразована в chat_id.'),
                    TextInput::make('max_webhook_secret')
                        ->label('Secret вебхука')
                        ->maxLength(256)
                        ->helperText('Заголовок X-Max-Bot-Api-Secret. 5–256 символов: A–Z a–z 0–9 _ -.'),
                    TextInput::make('max_channel_url')
                        ->label('Публичная ссылка канала')
                        ->maxLength(255)
                        ->helperText('Опционально, для кнопки «В MAX» на карточках блога.')
                        ->columnSpanFull(),
                ])
                ->columns(2),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $setting = SiteSetting::query()->findOrFail($this->settingId);

        $chatId = filled($data['max_chat_id'] ?? null) ? trim((string) $data['max_chat_id']) : null;
        $channelUrl = filled($data['max_channel_url'] ?? null) ? trim((string) $data['max_channel_url']) : null;
        if (filled($chatId)) {
            try {
                $resolved = app(MaxClient::class)->resolveChatId($chatId);
                if ($channelUrl === null && str_contains($chatId, 'max.ru/')) {
                    $channelUrl = str_starts_with($chatId, 'http') ? $chatId : 'https://'.$chatId;
                }
                $chatId = $resolved;
            } catch (MaxException $exception) {
                Notification::make()->title('Некорректный chat_id')->body($exception->getMessage())->danger()->send();

                return;
            }
        }

        $payload = [
            'max_chat_id' => $chatId,
            'max_webhook_secret' => filled($data['max_webhook_secret'] ?? null) ? trim((string) $data['max_webhook_secret']) : null,
            'max_channel_url' => $channelUrl,
        ];

        if (filled($data['max_bot_token'] ?? null)) {
            $payload['max_bot_token'] = trim((string) $data['max_bot_token']);
            $this->hasToken = true;
        }

        $setting->update($payload);
        $this->form->fill([
            'max_bot_token' => null,
            'max_chat_id' => $setting->max_chat_id,
            'max_webhook_secret' => $setting->max_webhook_secret,
            'max_channel_url' => $setting->max_channel_url,
        ]);

        Notification::make()->title('Сохранено')->success()->send();
    }

    public function testConnection(): void
    {
        try {
            $me = app(MaxClient::class)->me();
            $name = (string) ($me['first_name'] ?? $me['name'] ?? $me['username'] ?? 'бот');

            Notification::make()
                ->title('MAX подключён')
                ->body('Бот: '.$name.(isset($me['user_id']) ? ' · id '.$me['user_id'] : ''))
                ->success()
                ->send();
        } catch (MaxException $exception) {
            Notification::make()->title('Нет связи')->body($exception->getMessage())->danger()->send();
        }
    }

    public function registerWebhook(): void
    {
        try {
            $max = app(MaxClient::class);
            $secret = $max->webhookSecret();
            if (blank($secret)) {
                $secret = Str::random(32);
                SiteSetting::query()->findOrFail($this->settingId)->update([
                    'max_webhook_secret' => $secret,
                ]);
                $this->form->fill([
                    'max_bot_token' => null,
                    'max_chat_id' => SiteSetting::current()->max_chat_id,
                    'max_webhook_secret' => $secret,
                    'max_channel_url' => SiteSetting::current()->max_channel_url,
                ]);
            }

            $url = url('/max/webhook');
            $max->subscribeWebhook($url, ['message_created', 'message_edited'], $secret);

            Notification::make()
                ->title('Вебхук MAX подключён')
                ->body('URL: '.$url)
                ->success()
                ->send();
        } catch (MaxException $exception) {
            Notification::make()->title('Не удалось создать вебхук')->body($exception->getMessage())->danger()->send();
        }
    }

    public function syncPosts(): void
    {
        try {
            $result = app(MaxBlogSync::class)->syncFromApi(3);

            Notification::make()
                ->title('Посты загружены')
                ->body('Сохранено: '.$result['imported'].', пропущено: '.$result['skipped'].'.')
                ->success()
                ->send();
        } catch (MaxException $exception) {
            Notification::make()->title('Синхронизация не удалась')->body($exception->getMessage())->danger()->send();
        }
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Что нужно')
                ->components([
                    UnorderedList::make([
                        Text::make('Бот в платформе MAX для бизнеса и его access token.')->size(TextSize::Small)->color('gray'),
                        Text::make('Бот добавлен в канал и назначен администратором с правом читать посты.')->size(TextSize::Small)->color('gray'),
                        Text::make('chat_id канала и HTTPS webhook на /max/webhook.')->size(TextSize::Small)->color('gray'),
                    ])->columns(1),
                    Html::make(new HtmlString(
                        '<ol class="list-decimal space-y-2 pl-5 text-sm text-gray-600 dark:text-gray-300">'
                        .'<li>Создайте бота и скопируйте токен.</li>'
                        .'<li>Добавьте бота в канал Look4travel как администратора.</li>'
                        .'<li>Укажите токен и <code>chat_id</code>, сохраните, нажмите «Проверить подключение».</li>'
                        .'<li>«Подключить вебхук» — новые посты; «Загрузить посты» — история.</li>'
                        .'<li>Документация: <a class="text-primary-600 underline" href="https://dev.max.ru/docs-api" target="_blank" rel="noopener">MAX Bot API</a>.</li>'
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
                        Action::make('registerWebhook')
                            ->label('Подключить вебхук')
                            ->color('gray')
                            ->action('registerWebhook'),
                        Action::make('syncPosts')
                            ->label('Загрузить посты')
                            ->color('gray')
                            ->action('syncPosts'),
                    ]),
                ]),
        ]);
    }
}
