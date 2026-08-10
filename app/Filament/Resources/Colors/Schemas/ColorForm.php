<?php

namespace App\Filament\Resources\Colors\Schemas;

use App\Enums\AvailabilityStatus;
use App\Models\Color;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ColorForm
{
    /**
     * True for rows owned by the importer.
     *
     * Their source fields are disabled: the importer rewrites them on every
     * run, so an edit here would silently vanish. Filament skips both
     * validation and dehydration for disabled fields, so the existing
     * required()/unique() rules cause no trouble.
     */
    private static function isImported(?Color $record): bool
    {
        return $record?->isImported() ?? false;
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Основни данни')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Име на цвета')
                            ->required()
                            ->maxLength(120)
                            ->disabled(fn (?Color $record) => self::isImported($record))
                            ->helperText(fn (?Color $record) => self::isImported($record)
                                ? 'Името идва от каталога на Vitex и не може да се променя.'
                                : null)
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
                            ->maxLength(140)
                            ->unique(ignoreRecord: true)
                            ->disabled(fn (?Color $record) => self::isImported($record))
                            ->helperText('Генерира се от името, но може да се променя ръчно.'),

                        ColorPicker::make('hex_code')
                            ->label('Цветови код')
                            ->hex()
                            ->disabled(fn (?Color $record) => self::isImported($record))
                            ->helperText('Показва се като мостра на сайта, напр. #F1B24A.'),

                        Select::make('availability_status')
                            ->label('Наличност')
                            ->options(AvailabilityStatus::class)
                            ->default(AvailabilityStatus::InStock->value)
                            ->required()
                            ->native(false),

                        Textarea::make('description')
                            ->label('Кратко описание')
                            ->rows(3)
                            ->maxLength(500)
                            ->helperText(fn (?Color $record) => self::isImported($record)
                                ? 'Свободно поле — тук пишете вашия текст на български. Импортът не го променя.'
                                : null)
                            ->columnSpanFull(),
                    ]),

                // Read-only mirror of the imported data, so the owner can see
                // what they are looking at without being able to break it.
                Section::make('Данни от Vitex')
                    ->description('Идват от каталога и се обновяват при импорт.')
                    ->columns(3)
                    ->visible(fn (?Color $record) => self::isImported($record))
                    ->schema([
                        Placeholder::make('code_display')
                            ->label('Код')
                            ->content(fn (?Color $record) => $record?->code ?? '—'),

                        Placeholder::make('family_display')
                            ->label('Семейство')
                            ->content(fn (?Color $record) => $record?->family?->label() ?? '—'),

                        Placeholder::make('warmth_display')
                            ->label('Топлина')
                            ->content(fn (?Color $record) => $record?->warmth?->label() ?? '—'),

                        Placeholder::make('brightness_display')
                            ->label('Яркост')
                            ->content(fn (?Color $record) => $record?->brightness?->label() ?? '—'),

                        Placeholder::make('rgb_display')
                            ->label('RGB')
                            ->content(fn (?Color $record) => $record?->rgb ?? '—'),

                        Placeholder::make('lab_display')
                            ->label('LAB')
                            ->content(fn (?Color $record) => $record?->lab ?? '—'),

                        Placeholder::make('dusty_display')
                            ->label('Прашно')
                            ->content(fn (?Color $record) => $record?->is_dusty ? 'Да' : 'Не'),

                        Placeholder::make('exterior_display')
                            ->label('Специално за външна употреба')
                            ->content(fn (?Color $record) => $record?->is_exterior ? 'Да' : 'Не'),
                    ]),

                Section::make('Изображение и подредба')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('image')
                            ->label('Снимка на мостра')
                            ->image()
                            ->disk('public')
                            ->directory('colors')
                            ->maxSize(2048)
                            ->imageEditor()
                            ->helperText('По желание. Ако липсва, се показва мостра по цветовия код.')
                            ->columnSpanFull(),

                        TextInput::make('sort_order')
                            ->label('Подредба')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required()
                            ->disabled(fn (?Color $record) => self::isImported($record))
                            ->helperText(fn (?Color $record) => self::isImported($record)
                                ? 'Подредбата на внесените цветове следва цветовия спектър и се задава при импорт.'
                                : 'По-малкото число се показва първо.'),

                        Toggle::make('is_active')
                            ->label('Активен')
                            ->default(true)
                            ->helperText('Само активните цветове се виждат на сайта.'),
                    ]),
            ]);
    }
}
