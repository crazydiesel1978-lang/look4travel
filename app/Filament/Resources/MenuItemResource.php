<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MenuItemResource\Pages\ManageMenuItems;
use App\Models\MenuItem;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class MenuItemResource extends Resource
{
    protected static ?string $model = MenuItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    protected static string|UnitEnum|null $navigationGroup = 'Сайт';

    protected static ?string $navigationLabel = 'Меню';

    protected static ?string $modelLabel = 'пункт меню';

    protected static ?string $pluralModelLabel = 'Пункты меню';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'label';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('location')
                ->label('Где показывать')
                ->options([
                    'header' => 'Верхнее меню',
                    'footer' => 'Подвал',
                ])
                ->default('header')
                ->required()
                ->native(false),
            TextInput::make('group_label')
                ->label('Раздел в подвале')
                ->maxLength(80)
                ->helperText('Например «Компания» или «Помощь». Для верхнего меню можно оставить пустым.'),
            TextInput::make('label')
                ->label('Название')
                ->required()
                ->maxLength(120),
            TextInput::make('url')
                ->label('Ссылка')
                ->required()
                ->maxLength(2048)
                ->helperText('Например /about или https://...'),
            TextInput::make('sort_order')
                ->label('Порядок')
                ->numeric()
                ->required()
                ->default(fn (): int => ((int) MenuItem::query()->max('sort_order')) + 1),
            Toggle::make('is_active')
                ->label('Показывать')
                ->default(true),
            Toggle::make('open_in_new_tab')
                ->label('Открывать в новой вкладке'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('location')
                    ->label('Место')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'header' ? 'Шапка' : 'Подвал'),
                TextColumn::make('group_label')
                    ->label('Раздел')
                    ->placeholder('—'),
                TextColumn::make('label')
                    ->label('Название')
                    ->searchable(),
                TextColumn::make('url')
                    ->label('Ссылка')
                    ->limit(40),
                TextColumn::make('sort_order')
                    ->label('Порядок')
                    ->sortable(),
                ToggleColumn::make('is_active')
                    ->label('Активен'),
            ])
            ->filters([
                SelectFilter::make('location')
                    ->label('Место')
                    ->options([
                        'header' => 'Верхнее меню',
                        'footer' => 'Подвал',
                    ]),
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
            'index' => ManageMenuItems::route('/'),
        ];
    }
}
