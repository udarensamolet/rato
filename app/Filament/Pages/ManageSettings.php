<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\BusinessProfile;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Edits the public contact / SEO data stored in the settings key-value table.
 *
 * Deliberately a plain page rather than a package: the whole feature is one
 * form and a save action.
 */
class ManageSettings extends Page
{
    protected string $view = 'filament.pages.manage-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Настройки';

    protected static ?string $title = 'Настройки на сайта';

    protected static string|\UnitEnum|null $navigationGroup = 'Работа';

    protected static ?int $navigationSort = 90;

    /**
     * Every key managed here. Anything not listed is ignored on save.
     *
     * @var array<int, string>
     */
    public const KEYS = [
        'site_name',
        'tagline',
        'phone',
        'email',
        'address',
        'working_hours',
        'maps_url',
        'maps_embed_url',
        'instagram_url',
        'facebook_url',
        'tiktok_url',
        'whatsapp_url',
        'viber_url',
        'telegram_url',
        'default_order_message',
        'seo_title',
        'seo_description',
        // Address components. Google needs these separately; the single-line
        // `address` above is kept only as a legacy display fallback.
        'street_address',
        'address_locality',
        'postal_code',
        'address_region',
        'address_country',
        'latitude',
        'longitude',
        'area_served',
        'price_range',
        'google_place_id',
        'hours_note',
        'free_delivery_threshold',
        'index_color_pages',
        'alternate_names',
        'legal_name',
        'company_eik',
        'vat_number',
        'google_site_verification',
        'bing_site_verification',
    ];

    /**
     * Keys stored as JSON because they hold repeating structures.
     *
     * @var array<int, string>
     */
    public const JSON_KEYS = [
        BusinessProfile::HOURS_KEY,
        BusinessProfile::FAQ_KEY,
    ];

    /** @var array<string, mixed> */
    public array $data = [];

    public function mount(): void
    {
        $stored = Setting::all_();

        $scalars = collect(self::KEYS)
            ->mapWithKeys(fn (string $key) => [$key => $stored[$key] ?? null]);

        // Repeaters and the hours grid need arrays, not the stored JSON string.
        $this->form->fill($scalars->merge([
            BusinessProfile::FAQ_KEY => business()->faq()->all(),
            BusinessProfile::HOURS_KEY => business()->openingHours()->all(),
        ])->all());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Основна информация')
                    ->columns(2)
                    ->schema([
                        TextInput::make('site_name')
                            ->label('Име на сайта')
                            ->required()
                            ->maxLength(120),

                        TextInput::make('tagline')
                            ->label('Кратко описание (слоган)')
                            ->maxLength(200),

                        TextInput::make('alternate_names')
                            ->label('Други изписвания на името')
                            ->maxLength(200)
                            ->helperText('Разделени със запетая, напр. „RATO, ЕТ РАТО“. Казват на Google и на AI асистентите, че това е същият магазин — например името на латиница или както е записано в Google Карти.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Фирмени данни')
                    ->description('Показват се във футъра и в данните за търсачките. Попълнете ги точно както са в Търговския регистър; празните полета не се показват.')
                    ->columns(3)
                    ->schema([
                        TextInput::make('legal_name')
                            ->label('Фирма')
                            ->maxLength(160)
                            ->placeholder('напр. ЕТ РАТО'),

                        TextInput::make('company_eik')
                            ->label('ЕИК / БУЛСТАТ')
                            ->maxLength(20),

                        TextInput::make('vat_number')
                            ->label('ДДС номер')
                            ->maxLength(20)
                            ->placeholder('BG…'),
                    ]),

                Section::make('Контакти')
                    ->columns(2)
                    ->schema([
                        TextInput::make('phone')
                            ->label('Основен телефон')
                            ->tel()
                            ->maxLength(60),

                        TextInput::make('email')
                            ->label('Основен имейл')
                            ->email()
                            ->maxLength(160),

                        TextInput::make('maps_url')
                            ->label('Google Maps / Google Business Profile')
                            ->url()
                            ->maxLength(2048)
                            ->columnSpanFull(),

                        TextInput::make('maps_embed_url')
                            ->label('Адрес за вградена карта (embed)')
                            ->url()
                            ->maxLength(2048)
                            ->helperText('По желание. Ако е празно, картата не се показва.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Адрес')
                    ->description('Попълнете точно както е записано в Google Business Profile. Разликите между сайта и профила пречат на класирането в Google Карти.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('street_address')
                            ->label('Улица и номер')
                            ->maxLength(180)
                            ->required(fn (Get $get) => filled($get('address_locality')))
                            ->helperText('напр. ул. Иван Вазов 15'),

                        TextInput::make('address_locality')
                            ->label('Град')
                            ->maxLength(120)
                            ->required(fn (Get $get) => filled($get('street_address'))),

                        TextInput::make('postal_code')
                            ->label('Пощенски код')
                            ->maxLength(12),

                        TextInput::make('address_region')
                            ->label('Област')
                            ->maxLength(120),

                        TextInput::make('address_country')
                            ->label('Държава (код)')
                            ->maxLength(2)
                            ->default('BG')
                            ->helperText('Двубуквен код, напр. BG.'),

                        TextInput::make('area_served')
                            ->label('Обслужван район')
                            ->maxLength(180)
                            ->helperText('Показва се на търсачките като зона на обслужване. Ако е празно, се използва градът.'),

                        TextInput::make('latitude')
                            ->label('Географска ширина')
                            ->numeric()
                            ->minValue(-90)
                            ->maxValue(90)
                            ->helperText('От Google Карти: десен бутон върху точката → координатите.'),

                        TextInput::make('longitude')
                            ->label('Географска дължина')
                            ->numeric()
                            ->minValue(-180)
                            ->maxValue(180),

                        TextInput::make('price_range')
                            ->label('Ценови диапазон')
                            ->maxLength(40)
                            ->helperText('Кратко, напр. „10–120 лв.“ Показва се на търсачките, не на сайта.'),

                        TextInput::make('google_place_id')
                            ->label('Google Place ID')
                            ->maxLength(120)
                            ->helperText('По желание. Намира се чрез Google Place ID Finder.'),

                        TextInput::make('address')
                            ->label('Адрес (стар, свободен текст)')
                            ->maxLength(255)
                            ->helperText('Използва се само ако полетата по-горе са празни.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Работно време')
                    ->description('Един източник на истината: показва се на сайта и се подава на Google в машинно четим вид.')
                    ->schema([
                        Grid::make(['default' => 1])
                            ->schema(
                                collect(BusinessProfile::DAYS)
                                    ->map(fn (array $meta, string $day) => Grid::make(['default' => 1, 'sm' => 4])
                                        ->schema([
                                            Placeholder::make($day.'_label')
                                                ->label('')
                                                ->content($meta['label']),

                                            TimePicker::make(BusinessProfile::HOURS_KEY.'.'.$day.'.open')
                                                ->label('От')
                                                ->seconds(false)
                                                ->disabled(fn (Get $get) => (bool) $get(BusinessProfile::HOURS_KEY.'.'.$day.'.closed')),

                                            TimePicker::make(BusinessProfile::HOURS_KEY.'.'.$day.'.close')
                                                ->label('До')
                                                ->seconds(false)
                                                ->disabled(fn (Get $get) => (bool) $get(BusinessProfile::HOURS_KEY.'.'.$day.'.closed')),

                                            Toggle::make(BusinessProfile::HOURS_KEY.'.'.$day.'.closed')
                                                ->label('Почивен ден')
                                                ->live(),
                                        ]))
                                    ->values()
                                    ->all()
                            ),

                        TextInput::make('hours_note')
                            ->label('Бележка за работното време')
                            ->maxLength(200)
                            ->helperText('По желание, напр. „Празнични дни по договаряне“.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Доставка')
                    ->description('Показва се във футъра, на „Контакти“ и на „Поръчай“, и се подава на търсачките и на AI асистентите. Оставете празно, ако сайтът не трябва да обещава доставка.')
                    ->schema([
                        TextInput::make('free_delivery_threshold')
                            ->label('Безплатна доставка при поръчка над')
                            ->numeric()
                            ->minValue(0)
                            ->step('0.01')
                            ->suffix('€')
                            ->helperText('Сумата в евро. Празно или 0 премахва текста за доставка от целия сайт.'),
                    ]),

                Section::make('Често задавани въпроси')
                    ->description('Показват се на „Поръчай“ и „Контакти“ и се подават на търсачките и на AI асистентите. Пишете кратки, самостоятелни отговори — те се цитират без контекста на страницата.')
                    ->schema([
                        Repeater::make(BusinessProfile::FAQ_KEY)
                            ->label('')
                            ->addActionLabel('Добави въпрос')
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(fn (array $state) => $state['question'] ?? 'Нов въпрос')
                            ->schema([
                                TextInput::make('question')
                                    ->label('Въпрос')
                                    ->required()
                                    ->maxLength(200),

                                Textarea::make('answer')
                                    ->label('Отговор')
                                    ->required()
                                    ->rows(3)
                                    ->maxLength(800),
                            ]),
                    ]),

                Section::make('Социални мрежи')
                    ->description('Показват се във футъра и на страница „Контакти“. Бутоните за поръчка се управляват от „Начини за поръчка“.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('instagram_url')->label('Instagram')->url()->maxLength(2048),
                        TextInput::make('facebook_url')->label('Facebook')->url()->maxLength(2048),
                        TextInput::make('tiktok_url')->label('TikTok')->url()->maxLength(2048),
                        TextInput::make('whatsapp_url')->label('WhatsApp')->maxLength(2048),
                        TextInput::make('viber_url')->label('Viber')->maxLength(2048),
                        TextInput::make('telegram_url')->label('Telegram')->maxLength(2048),
                    ]),

                Section::make('Съобщение за поръчка')
                    ->description('Попълва се автоматично в чата при WhatsApp и в имейла при „Имейл“. Останалите приложения не позволяват готов текст, затова там клиентът пише сам.')
                    ->schema([
                        Textarea::make('default_order_message')
                            ->label('Съобщение по подразбиране')
                            ->rows(6)
                            ->maxLength(1000)
                            ->columnSpanFull(),
                    ]),

                Section::make('SEO')
                    ->schema([
                        TextInput::make('seo_title')
                            ->label('SEO заглавие')
                            ->maxLength(70)
                            ->helperText('До ~60 знака се показват в Google.'),

                        Textarea::make('seo_description')
                            ->label('SEO описание')
                            ->rows(3)
                            ->maxLength(180)
                            ->helperText('До ~160 знака се показват в Google.'),

                        TextInput::make('google_site_verification')
                            ->label('Google Search Console — код за потвърждение')
                            ->maxLength(300)
                            ->helperText('Search Console → Добавяне на собственост → HTML маркер. Може да поставите целия <meta> таг — сайтът взима само кода.'),

                        TextInput::make('bing_site_verification')
                            ->label('Bing Webmaster Tools — код за потвърждение')
                            ->maxLength(300)
                            ->helperText('Bing Webmaster Tools → HTML Meta Tag. Индексът на Bing захранва и ChatGPT search и Copilot.'),

                        Toggle::make('index_color_pages')
                            ->label('Индексирай отделните страници на цветовете в Google')
                            ->helperText('Изключено по подразбиране. Над 2000 сходни страници с данни от каталозите на Vitex могат да навредят на класирането на малък сайт. Включете само ако Search Console покаже реално търсене по кодове.'),
                    ]),
            ]);
    }

    /**
     * Filament v5 renders pages from a content schema rather than a Blade
     * form, so the form and its actions are composed here.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make($this->getFormActions())
                        ->sticky()
                        ->key('form-actions'),
                ]),
        ]);
    }

    /**
     * Strips Filament's repeater keys and drops empty rows before storing.
     *
     * @param  mixed  $value
     * @return array<mixed>
     */
    private function normaliseJsonSetting(string $key, $value): array
    {
        $value = is_array($value) ? $value : [];

        if ($key === BusinessProfile::FAQ_KEY) {
            // Repeaters key rows by a generated uuid; the order is what matters.
            return collect($value)
                ->map(fn ($row) => [
                    'question' => trim((string) ($row['question'] ?? '')),
                    'answer' => trim((string) ($row['answer'] ?? '')),
                ])
                ->filter(fn (array $row) => $row['question'] !== '' && $row['answer'] !== '')
                ->values()
                ->all();
        }

        // Opening hours: a fixed seven keys, times normalised to HH:MM.
        return collect(BusinessProfile::DAYS)
            ->map(function (array $meta, string $day) use ($value): array {
                $row = is_array($value[$day] ?? null) ? $value[$day] : [];
                $closed = (bool) ($row['closed'] ?? false);

                return [
                    'open' => $closed ? null : $this->clockTime($row['open'] ?? null),
                    'close' => $closed ? null : $this->clockTime($row['close'] ?? null),
                    'closed' => $closed,
                ];
            })
            ->all();
    }

    /** TimePicker may hand back "08:30" or "08:30:00"; store HH:MM. */
    private function clockTime(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^(\d{1,2}):(\d{2})/', trim($value), $m)) {
            return null;
        }

        return sprintf('%02d:%02d', (int) $m[1], (int) $m[2]);
    }

    /**
     * @return array<int, Action>
     */
    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Запази промените')
                ->submit('save'),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();

        foreach (self::KEYS as $key) {
            $value = $data[$key] ?? null;

            // Toggles arrive as booleans; store them as "1"/"0" so the
            // key/value column keeps a predictable string.
            Setting::put($key, is_bool($value) ? ($value ? '1' : '0') : $value);
        }

        // Repeating structures round-trip as JSON in a single setting.
        foreach (self::JSON_KEYS as $key) {
            Setting::put($key, json_encode(
                $this->normaliseJsonSetting($key, $data[$key] ?? []),
                JSON_UNESCAPED_UNICODE
            ));
        }

        Setting::flushCache();

        Notification::make()
            ->title('Настройките са запазени.')
            ->success()
            ->send();
    }
}
