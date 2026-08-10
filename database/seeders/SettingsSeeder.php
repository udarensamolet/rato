<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Support\BusinessProfile;
use Illuminate\Database\Seeder;

/**
 * Placeholder public data. Replace everything here from the admin panel
 * ("Настройки") before launch — these are not real PATO contact details.
 *
 * The address and coordinate fields are seeded EMPTY on purpose. Structured
 * data is gated on them, so a fresh install publishes no LocalBusiness at all
 * rather than telling Google the shop is at a made-up address — which is worse
 * than saying nothing.
 */
class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'site_name' => 'PATO',
            'tagline' => 'Строителни материали и тониране на бои на място',
            'phone' => '+359 88 000 0000',
            'email' => 'info@pato.bg',
            'address' => 'ул. Примерна 12, гр. София',

            // Left blank deliberately — see the class docblock.
            'street_address' => '',
            'address_locality' => '',
            'postal_code' => '',
            'address_region' => '',
            'address_country' => 'BG',
            'latitude' => '',
            'longitude' => '',
            'area_served' => '',
            'price_range' => '',
            'google_place_id' => '',

            'hours_note' => 'Празнични дни по договаряне.',
            'maps_url' => 'https://maps.google.com/?q=PATO',
            'maps_embed_url' => '',
            'instagram_url' => 'https://instagram.com/pato',
            'facebook_url' => 'https://facebook.com/pato',
            'tiktok_url' => 'https://tiktok.com/@pato',
            'whatsapp_url' => 'https://wa.me/359880000000',
            'viber_url' => 'viber://chat?number=%2B359880000000',
            'telegram_url' => 'https://t.me/pato',
            'default_order_message' => implode("\n", [
                'Здравейте PATO, искам да направя поръчка.',
                'Цвят:',
                'Количество:',
                'Град за доставка:',
                'Бележки:',
            ]),
            'seo_title' => 'PATO — строителни материали и тониране на бои',
            'seo_description' => 'PATO предлага бои, мазилки и строителни материали с тониране на място. Изберете цвят и ни пишете в удобен за вас канал.',
            'index_color_pages' => '0',

            BusinessProfile::HOURS_KEY => json_encode(self::openingHours(), JSON_UNESCAPED_UNICODE),
            BusinessProfile::FAQ_KEY => json_encode(self::faq(), JSON_UNESCAPED_UNICODE),
        ];

        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        // Superseded by the structured opening hours; kept out of the way.
        Setting::query()->where('key', 'working_hours')->delete();

        Setting::flushCache();
    }

    /**
     * @return array<string, array{open: ?string, close: ?string, closed: bool}>
     */
    private static function openingHours(): array
    {
        $weekday = ['open' => '08:30', 'close' => '18:00', 'closed' => false];

        return [
            'monday' => $weekday,
            'tuesday' => $weekday,
            'wednesday' => $weekday,
            'thursday' => $weekday,
            'friday' => $weekday,
            'saturday' => ['open' => '09:00', 'close' => '14:00', 'closed' => false],
            'sunday' => ['open' => null, 'close' => null, 'closed' => true],
        ];
    }

    /**
     * Questions a customer actually asks at the counter.
     *
     * Each answer is written to stand alone: an answer engine quotes one of
     * these without the surrounding page, so it must make sense in isolation
     * and name the business rather than saying "we".
     *
     * @return array<int, array{question: string, answer: string}>
     */
    private static function faq(): array
    {
        return [
            [
                'question' => 'Тонирате ли бои на място?',
                'answer' => 'Да. PATO тонира интериорни и фасадни бои в магазина по каталога Vitex '
                    .'Global Collection — над 1300 нюанса. Обикновено отнема до 15 минути и се прави, докато изчакате.',
            ],
            [
                'question' => 'Трябва ли да поръчам предварително?',
                'answer' => 'Не е задължително. Можете да дойдете директно в магазина. Ако количеството е '
                    .'голямо или нюансът е специален, е добре да пишете предварително, за да го подготвим.',
            ],
            [
                'question' => 'Как да поръчам от PATO?',
                'answer' => 'Изберете цвят или продукт от сайта и ни пишете във Viber, WhatsApp, Messenger, '
                    .'Instagram или Telegram, или се обадете по телефона. PATO не приема поръчки и плащания през сайта.',
            ],
            [
                'question' => 'Как да разбера точния код на цвят?',
                'answer' => 'Всеки нюанс в каталога на сайта има код, например „Vitex 0741“. Копирайте кода и '
                    .'ни го изпратете. Ако имате мостра или парче от боядисана стена, донесете го в магазина и ще подберем нюанса.',
            ],
            [
                'question' => 'Какво количество боя ми трябва?',
                'answer' => 'Зависи от повърхността и броя пластове. Кажете ни колко квадратни метра ще '
                    .'боядисвате и каква е основата, и PATO ще изчисли количеството вместо вас.',
            ],
            [
                'question' => 'Как се плаща?',
                'answer' => 'Плащането е в магазина или при получаване. Сайтът не приема онлайн плащания и не '
                    .'изисква регистрация.',
            ],
            [
                'question' => 'Може ли тонираната боя да се върне?',
                'answer' => 'Тонираната боя се смесва специално за вашата поръчка и не подлежи на връщане. '
                    .'Затова PATO препоръчва да сверите нюанса с ветрилото в магазина, преди да потвърдите.',
            ],
        ];
    }
}
