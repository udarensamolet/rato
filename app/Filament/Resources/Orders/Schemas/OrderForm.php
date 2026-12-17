<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderStatus;
use App\Enums\SourcePlatform;
use App\Models\Color;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Клиент')
                    ->description('Данните се въвеждат ръчно, след като клиентът се е свързал с РАТО.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('customer_name')
                            ->label('Име на клиента')
                            ->required()
                            ->maxLength(160),

                        TextInput::make('customer_contact')
                            ->label('Контакт')
                            ->required()
                            ->maxLength(160)
                            ->helperText('Телефон, имейл или потребителско име в социалната мрежа.'),

                        Select::make('source_platform')
                            ->label('Платформа на заявката')
                            ->options(SourcePlatform::class)
                            ->required()
                            ->native(false),

                        TextInput::make('order_number')
                            ->label('Номер на поръчка')
                            ->maxLength(40)
                            ->unique(ignoreRecord: true)
                            ->disabled()
                            ->dehydrated(false)
                            ->placeholder('Генерира се автоматично при запис')
                            ->helperText('Формат: RATO-{година}-{пореден номер}.')
                            ->visibleOn('edit'),
                    ]),

                Section::make('Поръчка')
                    ->columns(2)
                    ->schema([
                        Select::make('product_id')
                            ->label('Продукт / оферта')
                            ->relationship('product', 'name')
                            ->searchable()
                            ->preload()
                            ->native(false),

                        // No ->preload() here: with 1,300+ imported shades it
                        // would emit every option into the DOM and serialise
                        // them into every Livewire snapshot. Searching by code
                        // is also the real workflow — the customer sends a
                        // code and the admin types it.
                        Select::make('color_id')
                            ->label('Цвят')
                            ->searchable()
                            ->native(false)
                            ->optionsLimit(50)
                            ->getSearchResultsUsing(fn (string $search): array => Color::query()
                                ->where(fn ($q) => $q
                                    ->where('code', 'like', $search.'%')
                                    ->orWhere('name', 'like', '%'.$search.'%'))
                                ->orderBy('sort_order')
                                ->limit(50)
                                ->get()
                                ->mapWithKeys(fn (Color $color) => [$color->id => $color->displayLabel()])
                                ->all())
                            ->getOptionLabelUsing(fn ($value): ?string => Color::find($value)?->displayLabel()),

                        TextInput::make('quantity')
                            ->label('Количество')
                            ->numeric()
                            ->minValue(0),

                        TextInput::make('price')
                            ->label('Договорена цена')
                            ->numeric()
                            ->minValue(0)
                            ->step('0.01')
                            ->suffix('лв.'),
                    ]),

                Section::make('Изпълнение')
                    ->columns(2)
                    ->schema([
                        Select::make('status')
                            ->label('Статус')
                            ->options(OrderStatus::class)
                            ->default(OrderStatus::New->value)
                            ->required()
                            ->native(false),

                        DatePicker::make('deadline')
                            ->label('Краен срок')
                            ->native(false)
                            ->displayFormat('d.m.Y'),

                        TextInput::make('delivery_method')
                            ->label('Начин на получаване')
                            ->maxLength(160)
                            ->placeholder('напр. Взима от магазина / Доставка до адрес'),

                        Textarea::make('notes')
                            ->label('Бележки')
                            ->rows(4)
                            ->maxLength(2000)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
