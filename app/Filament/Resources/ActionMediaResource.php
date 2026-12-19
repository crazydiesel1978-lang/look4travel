<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ActionMediaResource\Pages\ManageActionMedia;
use App\Models\ActionMedia;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class ActionMediaResource extends Resource
{
    protected static ?string $model = ActionMedia::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static string|UnitEnum|null $navigationGroup = 'Сайт';

    protected static ?string $navigationLabel = 'Акции';

    protected static ?string $modelLabel = 'медиа акции';

    protected static ?string $pluralModelLabel = 'Акции';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('type')
                ->label('Тип')
                ->options([
                    ActionMedia::TYPE_PHOTO => 'Фото',
                    ActionMedia::TYPE_VIDEO => 'Видео',
                ])
                ->required()
                ->native(false)
                ->live(),
            TextInput::make('title')
                ->label('Подпись')
                ->maxLength(180)
                ->helperText('Необязательно. Можно оставить пустым.'),
            FileUpload::make('path')
                ->label('Файл')
                ->required()
                ->disk('public')
                ->directory(fn (Get $get): string => $get('type') === ActionMedia::TYPE_VIDEO ? 'action/videos' : 'action/photos')
                ->visibility('public')
                ->acceptedFileTypes(fn (Get $get): array => $get('type') === ActionMedia::TYPE_VIDEO
                    ? ['video/mp4', 'video/webm', 'video/quicktime']
                    : ['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                ->maxSize(fn (Get $get): int => $get('type') === ActionMedia::TYPE_VIDEO ? 51200 : 8192)
                ->helperText(fn (Get $get): string => $get('type') === ActionMedia::TYPE_VIDEO
                    ? 'MP4 / WebM, до 50 МБ. Появится в слайдере видео на /action.'
                    : 'JPG / PNG / WebP, до 8 МБ. Появится в слайдере фото на /action.')
                ->columnSpanFull(),
            TextInput::make('sort_order')
                ->label('Порядок')
                ->numeric()
                ->required()
                ->default(fn (): int => ((int) ActionMedia::query()->max('sort_order')) + 1),
            Toggle::make('is_active')
                ->label('Показывать на сайте')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('path')
                    ->label('Превью')
                    ->disk('public')
                    ->height(48)
                    ->getStateUsing(fn (ActionMedia $record): ?string => $record->isPhoto() ? $record->path : null)
                    ->defaultImageUrl('data:image/svg+xml,'.rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48"><rect width="48" height="48" rx="8" fill="#1d3d58"/><polygon points="20,16 34,24 20,32" fill="#fff"/></svg>')),
                TextColumn::make('type')
                    ->label('Тип')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === ActionMedia::TYPE_VIDEO ? 'Видео' : 'Фото')
                    ->color(fn (string $state): string => $state === ActionMedia::TYPE_VIDEO ? 'info' : 'warning'),
                TextColumn::make('title')
                    ->label('Подпись')
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('sort_order')
                    ->label('Порядок')
                    ->sortable(),
                ToggleColumn::make('is_active')
                    ->label('На сайте'),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->filters([
                SelectFilter::make('type')
                    ->label('Тип')
                    ->options([
                        ActionMedia::TYPE_PHOTO => 'Фото',
                        ActionMedia::TYPE_VIDEO => 'Видео',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageActionMedia::route('/'),
        ];
    }
}
