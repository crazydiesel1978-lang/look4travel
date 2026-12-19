<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ManagerResource\Pages\ManageManagers;
use App\Models\Manager;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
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

class ManagerResource extends Resource
{
    protected static ?string $model = Manager::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Уведомления';

    protected static ?string $navigationLabel = 'Менеджеры';

    protected static ?string $modelLabel = 'менеджер';

    protected static ?string $pluralModelLabel = 'Менеджеры';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'display_name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('mag_name')
                ->label('Имя в Mag')
                ->required()
                ->maxLength(180)
                ->helperText('Точно как в Mag, например: Маркова Ю. П.'),
            TextInput::make('display_name')
                ->label('Имя в письме')
                ->required()
                ->maxLength(180),
            TextInput::make('title')
                ->label('Должность')
                ->maxLength(180)
                ->default('Менеджер по туризму'),
            TextInput::make('email')
                ->label('Email')
                ->email()
                ->maxLength(180),
            TextInput::make('phone')
                ->label('Телефон')
                ->maxLength(60),
            FileUpload::make('photo_path')
                ->label('Фото')
                ->image()
                ->avatar()
                ->imagePreviewHeight('96')
                ->disk('public')
                ->directory('managers')
                ->visibility('public')
                ->maxSize(4096),
            Toggle::make('is_active')
                ->label('Активен')
                ->default(true),
            TextInput::make('sort')
                ->label('Сортировка')
                ->numeric()
                ->default(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->columns([
                ImageColumn::make('photo_path')
                    ->label('Фото')
                    ->disk('public')
                    ->circular(),
                TextColumn::make('display_name')
                    ->label('В письме')
                    ->searchable()
                    ->description(fn (Manager $record): string => $record->mag_name),
                TextColumn::make('title')
                    ->label('Должность')
                    ->toggleable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->toggleable(),
                ToggleColumn::make('is_active')
                    ->label('Вкл'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageManagers::route('/'),
        ];
    }
}
