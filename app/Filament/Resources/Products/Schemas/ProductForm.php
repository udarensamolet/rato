<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Enums\TintPalette;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Основни данни')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Наименование')
                            ->required()
                            ->maxLength(160)
                            // Suggest a slug while typing, but keep it editable.
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, callable $set, string $operation): void {
                                if ($operation === 'create' && filled($state)) {
                                    $set('slug', Str::slug($state));
                                }
                            }),

                        TextInput::make('slug')
                            ->label('Слъг (адрес)')
                            ->required()
                            ->maxLength(180)
                            ->unique(ignoreRecord: true)
                            ->helperText('Генерира се от наименованието, но може да се променя ръчно.'),

                        Textarea::make('description')
                            ->label('Описание')
                            ->rows(4)
                            ->maxLength(1000)
                            ->columnSpanFull(),
                    ]),

                Section::make('Категория и тониране')
                    ->description('Категорията определя в коя секция на „Продукти“ се показва продуктът — може и в двете. Продукт без категория се показва в „Други продукти“.')
                    ->columns(2)
                    ->schema([
                        Toggle::make('is_interior')
                            ->label('За интериор')
                            ->default(false),

                        Toggle::make('is_exterior')
                            ->label('За екстериор')
                            ->default(false),

                        CheckboxList::make('tint_palettes')
                            ->label('Тонира се в палитри')
                            ->options(TintPalette::options())
                            ->helperText('Оставете празно за продукти, които не се тонират — например бели, безцветни или полупрозрачни грундове.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Цена и срок')
                    ->columns(2)
                    ->schema([
                        TextInput::make('starting_price')
                            ->label('Начална цена')
                            ->numeric()
                            ->minValue(0)
                            ->step('0.01')
                            ->prefix('от')
                            ->suffix('€')
                            ->helperText('Ориентировъчна цена. Сайтът не приема плащания.'),

                        TextInput::make('estimated_time')
                            ->label('Ориентировъчен срок')
                            ->maxLength(120)
                            ->placeholder('напр. Тониране до 15 минути'),
                    ]),

                Section::make('Изображение и подредба')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('image')
                            ->label('Снимка')
                            ->image()
                            ->disk('public')
                            ->directory('products')
                            ->maxSize(2048)
                            ->imageEditor()
                            ->columnSpanFull(),

                        TextInput::make('sort_order')
                            ->label('Подредба')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required()
                            ->helperText('По-малкото число се показва първо.'),

                        Toggle::make('is_active')
                            ->label('Активен')
                            ->default(true)
                            ->helperText('Само активните продукти се виждат на сайта.'),
                    ]),
            ]);
    }
}
