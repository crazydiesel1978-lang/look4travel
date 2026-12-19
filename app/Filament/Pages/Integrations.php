<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use App\Services\Infoflot\InfoflotClient;
use App\Services\Infoflot\InfoflotException;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Locked;
use UnitEnum;

class Integrations extends Page
{
    #[Locked]
    public ?int $settingId = null;

    public bool $hasKey = false;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    protected static string|UnitEnum|null $navigationGroup = 'Интеграции';

    protected static ?string $navigationLabel = 'Infoflot';

    protected static ?string $title = 'Интеграция Infoflot';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'integrations';

    public function mount(): void
    {
        $setting = SiteSetting::current();
        $this->settingId = $setting->getKey();
        $this->hasKey = filled($setting->infoflot_key) || filled(config('services.infoflot.key'));
        $this->form->fill(['infoflot_key' => null]);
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
            Section::make('Infoflot')->description('Каталог круизов на странице «Круизы». Ключ передаётся в заголовке и на сайте не показывается.')->components([
                TextInput::make('infoflot_key')
                    ->label('Ключ API')
                    ->password()
                    ->revealable()
                    ->maxLength(120)
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText($this->hasKey
                        ? 'Ключ сохранён. Оставьте поле пустым, чтобы не менять его.'
                        : 'Вставьте индивидуальный ключ Infoflot.'),
            ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $setting = SiteSetting::query()->findOrFail($this->settingId);

        if (filled($data['infoflot_key'] ?? null)) {
            $setting->update(['infoflot_key' => $data['infoflot_key']]);
            $this->hasKey = true;
        }

        $this->form->fill(['infoflot_key' => null]);

        Notification::make()->title('Сохранено')->success()->send();
    }

    public function testInfoflot(): void
    {
        try {
            $payload = app(InfoflotClient::class)->get('/cruises', ['limit' => 1, 'sort' => 'date']);
            $total = $payload['pagination']['records']['total'] ?? null;
            Notification::make()
                ->title('Infoflot подключён')
                ->body($total ? 'В каталоге '.number_format((int) $total, 0, ',', ' ').' круизов.' : 'Ответ получен.')
                ->success()
                ->send();
        } catch (InfoflotException $exception) {
            Notification::make()->title('Нет связи')->body($exception->getMessage())->danger()->send();
        }
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label('Сохранить')
                            ->submit('save'),
                        Action::make('testInfoflot')
                            ->label('Проверить подключение')
                            ->color('gray')
                            ->action('testInfoflot'),
                    ]),
                ]),
        ]);
    }
}
