<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TourResource\Pages\CreateTour;
use App\Filament\Resources\TourResource\Pages\EditTour;
use App\Filament\Resources\TourResource\Pages\ListTours;
use App\Models\Tour;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ViewField;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class TourResource extends Resource
{
    protected static ?string $model = Tour::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string|UnitEnum|null $navigationGroup = 'Конструктор туров';

    protected static ?string $navigationLabel = 'Туры';

    protected static ?string $modelLabel = 'тур';

    protected static ?string $pluralModelLabel = 'Туры';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('source_url')
                ->label('Ссылка на тур')
                ->url()
                ->required()
                ->maxLength(2000)
                ->columnSpanFull()
                ->helperText('Вставьте ссылку на страницу тура. China Travel — таблица дат и цен; Русский Экспресс, ITM Group и PAKS — цена «от», программа, фото и справочник достопримечательностей.'),
            Tabs::make('Данные тура')
                ->hiddenOn('create')
                ->columnSpanFull()
                ->tabs([
                    Tab::make('Основное')->schema([
                        TextInput::make('title')->label('Название')->required()->maxLength(255),
                        TextInput::make('country')->label('Страна')->maxLength(255),
                        TextInput::make('route')->label('Маршрут')->maxLength(255)->columnSpanFull(),
                        TextInput::make('flight')->label('Перелёт')->maxLength(255)->columnSpanFull(),
                        TextInput::make('visa')->label('Виза')->maxLength(255)->columnSpanFull(),
                        TextInput::make('nights')->label('Ночей')->numeric()->minValue(0),
                        Toggle::make('is_popular')
                            ->label('Популярные туры')
                            ->helperText('Карточка появится в блоке «Популярные туры» под поиском.'),
                        Toggle::make('show_in_banner')
                            ->label('В баннере')
                            ->helperText('Слайд в верхнем баннере на главной: название, маршрут, цена «от» и ближайший заезд.'),
                        Section::make('Фото для главной')
                            ->description('Загрузите фото, затем кликом отметьте одно как главное.')
                            ->compact()
                            ->schema([
                                FileUpload::make('cover_photos')
                                    ->hiddenLabel()
                                    ->image()
                                    ->multiple()
                                    ->reorderable()
                                    ->appendFiles()
                                    ->panelLayout('grid')
                                    ->imagePreviewHeight('72')
                                    ->uploadButtonPosition('right')
                                    ->removeUploadedFileButtonPosition('left')
                                    ->disk('public')
                                    ->directory('tour-covers')
                                    ->visibility('public')
                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                                    ->maxSize(6144)
                                    ->maxFiles(12)
                                    ->live()
                                    ->extraAttributes(['class' => 'l4t-cover-upload'])
                                    ->columnSpanFull(),
                                ViewField::make('cover_path')
                                    ->label('Какое главное')
                                    ->view('filament.forms.tour-cover-picker')
                                    ->nullable()
                                    ->dehydrated()
                                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? $state : null)
                                    ->columnSpanFull(),
                            ])
                            ->columnSpanFull(),
                    ])->columns(2),
                    Tab::make('Программа')->schema([
                        Repeater::make('days')
                            ->relationship()
                            ->orderColumn('sort')
                            ->label('Дни')
                            ->addActionLabel('Добавить день')
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => trim(($state['day_label'] ?? '').' '.($state['cities'] ?? '')) ?: 'День')
                            ->schema([
                                TextInput::make('day_label')->label('День')->required()->maxLength(40),
                                TextInput::make('cities')->label('Город')->maxLength(255),
                                Textarea::make('body')->label('Программа')->rows(8)->columnSpanFull(),
                                FileUpload::make('image_path')
                                    ->label('Картинка дня')
                                    ->image()
                                    ->disk('public')
                                    ->directory('tour-days')
                                    ->maxSize(4096)
                                    ->columnSpanFull(),
                                Select::make('attractions')
                                    ->label('Достопримечательности')
                                    ->relationship('attractions', 'name')
                                    ->multiple()
                                    ->preload()
                                    ->searchable()
                                    ->columnSpanFull(),
                            ])
                            ->columns(2)
                            ->columnSpanFull(),
                    ]),
                    Tab::make('Цены и даты')->schema([
                        TextInput::make('price_from_rub')
                            ->label('Цена от, ₽')
                            ->numeric()
                            ->minValue(0)
                            ->helperText('Ручная «цена от» на сайте. При обновлении с источника не меняется.'),
                        TextInput::make('price_from_usd')
                            ->label('Цена от, $')
                            ->numeric()
                            ->minValue(0)
                            ->helperText('Ручная «цена от» в валюте. При обновлении с источника не меняется.'),
                        Repeater::make('prices')
                            ->relationship()
                            ->orderColumn('sort')
                            ->label('Заезды')
                            ->addActionLabel('Добавить дату')
                            ->compact()
                            ->collapsed()
                            ->collapsible()
                            ->itemLabel(function (array $state): ?string {
                                $date = $state['depart_on'] ?? '';
                                if ($date instanceof \DateTimeInterface) {
                                    $date = $date->format('d.m.Y');
                                } elseif (is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}/', $date)) {
                                    $date = Carbon::parse($date)->format('d.m.Y');
                                }

                                $parts = array_filter([
                                    $date ?: null,
                                    ($state['nights'] ?? null) !== null && $state['nights'] !== ''
                                        ? $state['nights'].' н.'
                                        : null,
                                    $state['hotel_name'] ?? null,
                                ], fn ($v) => filled($v));

                                return $parts !== [] ? implode(' · ', $parts) : 'Заезд';
                            })
                            ->schema([
                                DatePicker::make('depart_on')->label('Дата')->displayFormat('d.m.Y')->columnSpan(2),
                                TextInput::make('nights')->label('Ночей')->numeric()->minValue(0),
                                TextInput::make('stars')->label('Зв.')->numeric()->minValue(0)->maxValue(5),
                                TextInput::make('room')->label('Номер / питание')->maxLength(255)->columnSpan(2),
                                TextInput::make('hotel_name')->label('Отель / программа')->maxLength(255)->columnSpanFull(),
                                TextInput::make('price_dbl_usd')->label('DBL $')->numeric(),
                                TextInput::make('price_dbl_rub')->label('DBL ₽')->numeric(),
                                TextInput::make('price_sngl_usd')->label('SNGL $')->numeric(),
                                TextInput::make('price_sngl_rub')->label('SNGL ₽')->numeric(),
                                TextInput::make('price_trpl_usd')->label('TRPL $')->numeric(),
                                TextInput::make('price_trpl_rub')->label('TRPL ₽')->numeric(),
                            ])
                            ->columns(6)
                            ->inlineLabel()
                            ->columnSpanFull(),
                    ])->columns(2),
                    Tab::make('Включено')->schema([
                        Textarea::make('included')->label('В стоимость включено')->rows(10)->columnSpanFull(),
                        Textarea::make('excluded')->label('В стоимость не включено')->rows(10)->columnSpanFull(),
                        Textarea::make('hotels')->label('Отели')->rows(6)->columnSpanFull(),
                        Textarea::make('notes')->label('Информация по туру')->rows(8)->columnSpanFull(),
                    ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('cover_preview')
                    ->label('Обложка')
                    ->getStateUsing(fn (Tour $record): ?string => $record->selectedCoverUrl()
                        ?? ($record->coverPhotoUrls()[0] ?? null))
                    ->square()
                    ->size(44)
                    ->defaultImageUrl('/images/banner-default.jpg'),
                TextColumn::make('title')
                    ->label('Тур')
                    ->searchable()
                    ->wrap()
                    ->limit(48)
                    ->tooltip(fn (Tour $record): string => $record->title),
                TextColumn::make('country')
                    ->label('Страна')
                    ->placeholder('—')
                    ->sortable()
                    ->grow(false),
                TextColumn::make('source_url')
                    ->label('Сайт')
                    ->formatStateUsing(fn (?string $state, Tour $record): string => $record->sourceHost() ?: '—')
                    ->url(fn (Tour $record): ?string => $record->source_url ?: null, shouldOpenInNewTab: true)
                    ->placeholder('—')
                    ->grow(false),
                TextColumn::make('route')
                    ->label('Маршрут')
                    ->placeholder('—')
                    ->wrap()
                    ->limit(42)
                    ->tooltip(fn (Tour $record): ?string => $record->route),
                TextColumn::make('days_count')
                    ->counts('days')
                    ->label('Дн.')
                    ->alignCenter()
                    ->grow(false),
                TextColumn::make('prices_count')
                    ->counts('prices')
                    ->label('Заезд.')
                    ->alignCenter()
                    ->grow(false),
                ToggleColumn::make('is_popular')
                    ->label('Поп.')
                    ->alignCenter()
                    ->grow(false),
                ToggleColumn::make('show_in_banner')
                    ->label('Баннер')
                    ->alignCenter()
                    ->grow(false),
            ])
            ->defaultSort('parsed_at', 'desc')
            ->paginated([25, 50, 100])
            ->recordActions([
                EditAction::make()->iconButton()->tooltip('Изменить'),
                DeleteAction::make()->iconButton()->tooltip('Удалить'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTours::route('/'),
            'create' => CreateTour::route('/create'),
            'edit' => EditTour::route('/{record}/edit'),
        ];
    }
}
