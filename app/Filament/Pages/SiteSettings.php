<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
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

class SiteSettings extends Page
{
    #[Locked]
    public ?int $settingId = null;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Сайт';

    protected static ?string $navigationLabel = 'Подвал и логотип';

    protected static ?string $title = 'Подвал и логотип';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'settings';

    public function mount(): void
    {
        $setting = SiteSetting::current();
        $this->settingId = $setting->getKey();

        $this->form->fill($setting->only([
            'logo_path',
            'phone',
            'email',
            'address',
            'footer_text',
            'copyright',
        ]));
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
            Section::make('Логотип')->components([
                FileUpload::make('logo_path')
                    ->label('Логотип в шапке')
                    ->image()
                    ->disk('public')
                    ->directory('brand')
                    ->visibility('public')
                    ->maxSize(4096)
                    ->helperText('Если файл не загружен, используется логотип Look4travel.'),
            ]),
            Section::make('Контакты в подвале')->components([
                TextInput::make('phone')->label('Телефон')->maxLength(80),
                TextInput::make('email')->label('Почта')->email()->maxLength(180),
                TextInput::make('address')->label('Адрес')->maxLength(255)->columnSpanFull(),
            ])->columns(2),
            Section::make('Текст подвала')->components([
                RichEditor::make('footer_text')
                    ->label('О компании')
                    ->fileAttachments(false)
                    ->columnSpanFull(),
                TextInput::make('copyright')
                    ->label('Строка копирайта')
                    ->maxLength(180)
                    ->columnSpanFull(),
            ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        SiteSetting::query()->findOrFail($this->settingId)->update($data);

        Notification::make()
            ->title('Сохранено')
            ->success()
            ->send();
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
                            ->submit('save')
                            ->keyBindings(['mod+s']),
                    ])->key('form-actions'),
                ]),
        ]);
    }
}
