<?php

namespace App\Filament\Resources\SocialLinks\Schemas;

use App\Enums\SourcePlatform;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SocialLinkForm
{
    /**
     * Icons rendered by the public <x-ui.platform-icon> component.
     */
    public const ICONS = [
        'viber' => 'Viber',
        'whatsapp' => 'WhatsApp',
        'facebook' => 'Facebook',
        'instagram' => 'Instagram',
        'telegram' => 'Telegram',
        'phone' => 'Телефон',
        'email' => 'Имейл',
        'chat' => 'Общ чат',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Начин за поръчка')
                    ->description('Тези записи изграждат бутоните на страница „Поръчай“.')
                    ->columns(2)
                    ->schema([
                        Select::make('platform')
                            ->label('Платформа')
                            ->options(SourcePlatform::class)
                            ->required()
                            ->native(false),

                        TextInput::make('label')
                            ->label('Надпис на бутона')
                            ->required()
                            ->maxLength(80),

                        TextInput::make('url')
                            ->label('Адрес (URL)')
                            ->required()
                            ->maxLength(2048)
                            // Not ->url(): tel:, mailto: and viber: are all valid here.
                            ->rules(['regex:/^(https?:\/\/|tel:|mailto:|viber:\/\/|whatsapp:\/\/|tg:\/\/)/i'])
                            ->validationMessages([
                                'regex' => 'Адресът трябва да започва с https://, tel:, mailto: или viber://',
                            ])
                            ->helperText('Напр. https://wa.me/359..., viber://chat?number=%2B359..., tel:+359..., mailto:info@pato.bg')
                            ->columnSpanFull(),

                        Select::make('icon')
                            ->label('Икона')
                            ->options(self::ICONS)
                            ->native(false)
                            ->helperText('Определя иконата в бутона на сайта.'),

                        TextInput::make('sort_order')
                            ->label('Подредба')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(),

                        Toggle::make('is_active')
                            ->label('Активен')
                            ->default(true)
                            ->helperText('Само активните начини се показват на сайта.'),
                    ]),

                Section::make('Съобщение')
                    ->description('Ако е празно, се използва общото съобщение от „Настройки“. Автоматично попълване е възможно само при WhatsApp и имейл — при останалите платформи клиентът копира текста.')
                    ->schema([
                        Textarea::make('prefilled_message')
                            ->label('Съобщение за този начин')
                            ->rows(5)
                            ->maxLength(1000)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
