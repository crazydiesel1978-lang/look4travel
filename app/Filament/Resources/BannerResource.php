<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BannerResource\Pages\ManageBanners;
use App\Models\Banner;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class BannerResource extends Resource
{
    protected static ?string $model = Banner::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Сайт';

    protected static ?string $navigationLabel = 'Баннеры';

    protected static ?string $modelLabel = 'баннер';

    protected static ?string $pluralModelLabel = 'Баннеры';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('eyebrow')
                ->label('Надзаголовок')
                ->maxLength(120),
            TextInput::make('title')
                ->label('Заголовок')
                ->maxLength(180),
            Textarea::make('subtitle')
                ->label('Подзаголовок')
                ->rows(3)
                ->columnSpanFull(),
            FileUpload::make('image_path')
                ->label('Основное фото')
                ->image()
                ->disk('public')
                ->directory('banners')
                ->visibility('public')
                ->maxSize(5120)
                ->columnSpanFull(),
            FileUpload::make('gallery')
                ->label('Фото справа')
                ->image()
                ->multiple()
                ->reorderable()
                ->appendFiles()
                ->disk('public')
                ->directory('banners')
                ->visibility('public')
                ->maxFiles(2)
                ->maxSize(5120)
                ->columnSpanFull()
                ->helperText('До двух снимков. Они встанут справа и мягко перейдут в основное фото.'),
            TextInput::make('link_label')
                ->label('Текст кнопки')
                ->maxLength(80),
            TextInput::make('link_url')
                ->label('Ссылка кнопки')
                ->url()
                ->maxLength(2000),
            TextInput::make('sort_order')
                ->label('Порядок')
                ->numeric()
                ->required()
                ->default(fn (): int => ((int) Banner::query()->max('sort_order')) + 1)
                ->helperText('Туры в баннере включаются отдельно в карточке тура («В баннере»). Здесь — обычные баннеры без привязки к туру.'),
            Toggle::make('is_active')
                ->label('Показывать')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_path')
                    ->label('Фото')
                    ->disk('public')
                    ->height(48),
                TextColumn::make('title')
                    ->label('Заголовок')
                    ->searchable(),
                TextColumn::make('sort_order')
                    ->label('Порядок')
                    ->sortable(),
                ToggleColumn::make('is_active')
                    ->label('Активен'),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageBanners::route('/'),
        ];
    }
}
