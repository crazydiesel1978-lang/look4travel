<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AttractionResource\Pages\ManageAttractions;
use App\Models\Attraction;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class AttractionResource extends Resource
{
    protected static ?string $model = Attraction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Конструктор туров';

    protected static ?string $navigationLabel = 'Достопримечательности';

    protected static ?string $modelLabel = 'достопримечательность';

    protected static ?string $pluralModelLabel = 'Справочник достопримечательностей';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Название')
                ->required()
                ->maxLength(255)
                ->live(onBlur: true)
                ->afterStateUpdated(function ($state, callable $set, ?Attraction $record): void {
                    if ($record) {
                        return;
                    }
                    $set('slug', Attraction::uniqueSlug((string) $state));
                }),
            TextInput::make('slug')
                ->label('Код')
                ->maxLength(255)
                ->unique(ignoreRecord: true)
                ->helperText('Заполнится сам из названия, если оставить пустым.'),
            Select::make('type')
                ->label('Тип')
                ->options(Attraction::TYPES)
                ->default('sight')
                ->required()
                ->native(false),
            TextInput::make('city')->label('Город')->maxLength(255),
            TextInput::make('country')->label('Страна')->maxLength(255),
            TextInput::make('source_url')
                ->label('Страница источника')
                ->url()
                ->maxLength(2000)
                ->columnSpanFull(),
            Textarea::make('description')
                ->label('Описание')
                ->rows(10)
                ->columnSpanFull()
                ->helperText('При разборе тура описание подставляется со страницы источника, только если здесь ещё пусто.'),
            FileUpload::make('photos')
                ->label('Фото')
                ->image()
                ->multiple()
                ->reorderable()
                ->appendFiles()
                ->panelLayout('grid')
                ->disk('public')
                ->directory('attractions')
                ->maxSize(6144)
                ->maxFiles(20)
                ->columnSpanFull()
                ->helperText('Фото показываются листалкой в окне описания и в программе тура. Первое фото — главное.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('photos')
                    ->label('Фото')
                    ->disk('public')
                    ->square()
                    ->stacked()
                    ->limit(3)
                    ->limitedRemainingText(),
                TextColumn::make('name')
                    ->label('Название')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('type')
                    ->label('Тип')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => Attraction::TYPES[$state] ?? $state)
                    ->color(fn (?string $state) => match ($state) {
                        'city' => 'warning',
                        'hotel' => 'success',
                        default => 'info',
                    }),
                TextColumn::make('city')
                    ->label('Город')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('country')
                    ->label('Страна')
                    ->placeholder('—'),
                TextColumn::make('days_count')
                    ->counts('days')
                    ->label('В программах'),
            ])
            ->filters([
                SelectFilter::make('type')->label('Тип')->options(Attraction::TYPES),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAttractions::route('/'),
        ];
    }
}
